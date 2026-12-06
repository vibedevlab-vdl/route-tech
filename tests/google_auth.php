<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Always isolated from the installed database and sessions.
$dir=sys_get_temp_dir().'/rt-google-'.bin2hex(random_bytes(6));mkdir($dir,0700);
putenv('ROUTETECH_DB_DRIVER=sqlite');putenv('ROUTETECH_DATA_DIR='.$dir);
require dirname(__DIR__).'/app/bootstrap.php';
ob_start();$checks=0;
function check(bool $ok,string $message):void {global $checks;if(!$ok)throw new RuntimeException($message);$checks++;echo "PASS $message\n";}
function rejected(callable $call,array $statuses,string $message):void {
    try{$call();}catch(RtHttpError $e){check(in_array($e->status,$statuses,true),$message.' ('.$e->status.')');return;}
    throw new RuntimeException($message.' — request was accepted');
}
function clean(string $dir):void {foreach(scandir($dir) as $name){if($name==='.'||$name==='..')continue;$p=$dir.'/'.$name;is_dir($p)?clean($p):unlink($p);}rmdir($dir);}
function token(array $claims,OpenSSLAsymmetricKey $private,array $header=['alg'=>'RS256','kid'=>'test-key']):string {
    $encode=fn($v)=>rtrim(strtr(base64_encode(json_encode($v,JSON_THROW_ON_ERROR)),'+/','-_'),'=');
    $message=$encode($header).'.'.$encode($claims);openssl_sign($message,$signature,$private,OPENSSL_ALGO_SHA256);
    return $message.'.'.rtrim(strtr(base64_encode($signature),'+/','-_'),'=');
}
try {
    rt_api_init();
    rejected(fn()=>rt_google_login(['email'=>'owner@gmail.com','name'=>'Unverified visitor']),[401,422,503],'email alone never authenticates a Google account');
    check((int)rt_db()->query('SELECT COUNT(*) FROM users')->fetchColumn()===0,'rejected Google login creates no account');
    check(function_exists('rt_google_challenge'),'session-bound Google challenge is implemented');
    rejected(fn()=>rt_google_challenge(),[503],'Google is unavailable until a client ID is configured');
    $client='123456789-test.apps.googleusercontent.com';
    rt_db()->prepare('INSERT INTO settings (`key`,value) VALUES (?,?)')->execute(['google_client_id',$client]);
    $private=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
    $public=openssl_pkey_get_details($private)['key'];$certs=['test-key'=>$public];
    file_put_contents($dir.'/google-certs.json',json_encode(['certs'=>$certs,'fetchedAt'=>time(),'expiresAt'=>time()+3600]));
    $challenge=rt_google_challenge();
    $claims=['iss'=>'https://accounts.google.com','aud'=>$client,'sub'=>'109876543210001','email'=>'owner@gmail.com','email_verified'=>true,'name'=>'Google Owner','iat'=>time()-5,'exp'=>time()+3600,'nonce'=>$challenge['nonce']];
    $valid=rt_verify_google_token(token($claims,$private),$client,$certs);
    check($valid['sub']===$claims['sub'],'independently signed RS256 token validates');
    foreach([
        'wrong audience'=>['aud'=>'foreign.apps.googleusercontent.com'],
        'wrong issuer'=>['iss'=>'https://attacker.test'],
        'wrong authorized party'=>['azp'=>'foreign.apps.googleusercontent.com'],
        'expired token'=>['exp'=>time()-1],
        'future issued time'=>['iat'=>time()+600],
        'unverified email'=>['email_verified'=>false],
        'string verified flag'=>['email_verified'=>'true'],
        'missing subject'=>['sub'=>''],
        'missing nonce'=>['nonce'=>''],
        'invalid email'=>['email'=>'invalid'],
    ] as $label=>$change)rejected(fn()=>rt_verify_google_token(token(array_replace($claims,$change),$private),$client,$certs),[401],$label.' rejected');
    $withoutExp=$claims;unset($withoutExp['exp']);
    rejected(fn()=>rt_verify_google_token(token($withoutExp,$private),$client,$certs),[401],'missing expiry rejected');
    rejected(fn()=>rt_verify_google_token(token($claims,$private,['alg'=>'none','kid'=>'test-key']),$client,$certs),[401],'unsigned algorithm rejected');
    $wrongKey=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
    rejected(fn()=>rt_verify_google_token(token($claims,$wrongKey),$client,$certs),[401],'forged signature rejected');
    rejected(fn()=>rt_google_login(['credential'=>token(array_replace($claims,['nonce'=>str_repeat('x',64)]),$private)]),[401],'nonce from another session rejected');
    $session=session_id();$login=rt_google_login(['credential'=>token($claims,$private)]);
    check($login['user']['role']==='admin'&&$login['user']['googleConnected'],'first Google signup creates a verified admin using serialized allocation');
    check(session_id()!==$session,'Google login rotates session ID');
    $id=$login['user']['id'];rt_logout();
    rejected(fn()=>rt_google_login(['credential'=>token($claims,$private)]),[401],'used token nonce cannot be replayed');
    $claims['nonce']=rt_google_challenge()['nonce'];$claims['email']='renamed@gmail.com';
    check(rt_google_login(['credential'=>token($claims,$private)])['user']['id']===$id,'stable Google subject retains user identity if provider email changes');
    rt_logout();
    $local=rt_register(['name'=>'Local owner','email'=>'local@example.test','password'=>'local-password-729']);
    $localId=$local['user']['id'];$localRole=$local['user']['role'];rt_logout();
    $other=array_replace($claims,['sub'=>'109876543210002','email'=>'local@example.test','nonce'=>rt_google_challenge()['nonce']]);
    rejected(fn()=>rt_google_login(['credential'=>token($other,$private)]),[409],'existing email requires password confirmation before linking');
    check(rt_current_user()===null,'pending link does not authenticate');
    rejected(fn()=>rt_google_link(['password'=>'incorrect']),[401],'wrong local password cannot link');
    $attempt=rt_db()->prepare('SELECT attempts FROM login_attempts WHERE bucket=?');$attempt->execute([hash('sha256','email|local@example.test')]);
    check((int)$attempt->fetchColumn()===1,'failed link password contributes to the existing rate limit');
    $linked=rt_google_link(['password'=>'local-password-729']);
    check($linked['user']['id']===$localId&&$linked['user']['role']===$localRole,'link preserves existing account ID and role');
    check($linked['user']['googleConnected'],'password-confirmed link records verified identity');rt_logout();
    rejected(fn()=>rt_google_link(['password'=>'local-password-729']),[401],'consumed pending link cannot be replayed');
    $other['nonce']=rt_google_challenge()['nonce'];
    check(rt_google_login(['credential'=>token($other,$private)])['user']['id']===$localId,'returning Google account uses linked identity');rt_logout();
    $conflict=array_replace($other,['sub'=>'109876543210003','nonce'=>rt_google_challenge()['nonce']]);
    rejected(fn()=>rt_google_login(['credential'=>token($conflict,$private)]),[409],'another Google subject cannot replace an existing verified link');
    // Legacy email-only sandbox identities must never become trusted provider bindings.
    rt_register(['name'=>'Legacy owner','email'=>'legacy@example.test','password'=>'legacy-password-729']);
    rt_db()->exec("UPDATE users SET google_id='legacy-google-sub' WHERE email='legacy@example.test'");rt_logout();
    $legacy=array_replace($claims,['sub'=>'legacy-google-sub','email'=>'legacy@example.test','nonce'=>rt_google_challenge()['nonce']]);
    rejected(fn()=>rt_google_login(['credential'=>token($legacy,$private)]),[409],'legacy unverified Google ID still requires password confirmation');
    $_SESSION['google_link']['expiresAt']=time()-1;
    rejected(fn()=>rt_google_link(['password'=>'legacy-password-729']),[401],'expired pending link rejected');
    rejected(fn()=>rt_google_certificates('unknown-key'),[401],'unknown key cannot use a fresh certificate cache');
    file_put_contents($dir.'/google-certs.json',json_encode(['certs'=>$certs,'expiresAt'=>time()-1,'retryAfter'=>time()+30]));
    rejected(fn()=>rt_google_certificates('test-key'),[503],'expired certificates are not used during a provider outage');
    echo "$checks Google authentication checks passed.\n";
}catch(Throwable $e){fwrite(STDERR,"FAIL: {$e->getMessage()}\n");$failed=true;}
finally{if(session_status()===PHP_SESSION_ACTIVE)session_write_close();clean($dir);ob_end_flush();}
exit(isset($failed)?1:0);
