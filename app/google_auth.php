<?php
declare(strict_types=1);

// Vendored upstream PHP-JWT; only RS256 keys are supplied to the decoder.
spl_autoload_register(static function(string $class):void {
    $prefix='Firebase\\JWT\\';
    if(str_starts_with($class,$prefix)){
        $name=substr($class,strlen($prefix));
        if(preg_match('/\A[A-Za-z]+\z/',$name)){
            $file=__DIR__.'/vendor/php-jwt/src/'.$name.'.php';
            if(is_file($file))require_once $file;
        }
    }
});

function rt_google_valid_client_id(string $value):bool {
    return strlen($value)<=255 && (bool)preg_match('/\A[0-9]+-[A-Za-z0-9_-]+\.apps\.googleusercontent\.com\z/',$value);
}
function rt_google_client_id():string {
    $env=getenv('ROUTETECH_GOOGLE_CLIENT_ID');
    if($env===false||$env==='')$env=getenv('GOOGLE_CLIENT_ID');
    $value=$env!==false&&$env!==''?$env:rt_db()->query("SELECT value FROM settings WHERE `key`='google_client_id'")->fetchColumn();
    $value=is_string($value)?trim($value):'';
    return rt_google_valid_client_id($value)?$value:'';
}
function rt_google_ready():bool {return rt_google_client_id()!==''&&extension_loaded('openssl')&&extension_loaded('curl');}
function rt_google_require_config():string {
    $client=rt_google_client_id();
    if($client==='')rt_fail(503,'Google sign-in is not configured yet. Please use email and password.');
    if(!extension_loaded('openssl')||!extension_loaded('curl'))rt_fail(503,'Google sign-in is temporarily unavailable. Please use email and password.');
    return $client;
}
function rt_google_challenge():array {
    $client=rt_google_require_config();
    if(rt_current_user())rt_fail(409,'You are already signed in.');
    $nonces=array_filter($_SESSION['google_nonces']??[],fn($expiry)=>is_int($expiry)&&$expiry>time());
    // A small collection allows independent sign-in dialogs in different tabs.
    $nonces=array_slice($nonces,-4,null,true);
    $nonce=bin2hex(random_bytes(32));$nonces[$nonce]=time()+600;
    $_SESSION['google_nonces']=$nonces;
    return ['clientId'=>$client,'nonce'=>$nonce,'expiresAt'=>$nonces[$nonce]];
}
function rt_google_header(string $token):array {
    if(strlen($token)>16384||!preg_match('/\A[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\z/',$token))rt_fail(401,'Invalid Google authentication token.');
    try{$header=json_decode(Firebase\JWT\JWT::urlsafeB64Decode(explode('.',$token)[0]),true,8,JSON_THROW_ON_ERROR);}
    catch(Throwable){rt_fail(401,'Invalid Google authentication token.');}
    if(!is_array($header)||($header['alg']??null)!=='RS256'||!is_string($header['kid']??null)||!preg_match('/\A[A-Za-z0-9_.-]{1,128}\z/',$header['kid']))rt_fail(401,'Invalid Google authentication token.');
    // This untrusted header selects a key only; it never establishes identity.
    return $header;
}
function rt_google_fetch_certificates():array {
    $body='';$maxAge=300;
    $curl=curl_init('https://www.googleapis.com/oauth2/v1/certs');
    curl_setopt_array($curl,[CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>['Accept: application/json'],
        CURLOPT_WRITEFUNCTION=>static function($curl,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>131072)return 0;$body.=$chunk;return strlen($chunk);},
        CURLOPT_HEADERFUNCTION=>static function($curl,string $line)use(&$maxAge):int{if(preg_match('/^cache-control:.*?max-age=(\d+)/i',$line,$m))$maxAge=min(86400,(int)$m[1]);return strlen($line);}
    ]);
    $ok=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if($ok===false||$status!==200)rt_fail(503,'Google verification is temporarily unavailable. Try again or use email and password.');
    try{$certs=json_decode($body,true,8,JSON_THROW_ON_ERROR);}catch(Throwable){$certs=null;}
    if(!is_array($certs)||!$certs||count($certs)>20)rt_fail(503,'Google verification is temporarily unavailable.');
    foreach($certs as $kid=>$cert){if(!is_string($kid)||!is_string($cert)||!openssl_pkey_get_public($cert))rt_fail(503,'Google verification is temporarily unavailable.');}
    return ['certs'=>$certs,'fetchedAt'=>time(),'expiresAt'=>time()+$maxAge];
}
function rt_google_certificates(string $kid):array {
    $file=rt_data_dir().'/google-certs.json';$lock=fopen(rt_data_dir().'/google-certs.lock','c');
    if(!$lock||!flock($lock,LOCK_EX))rt_fail(503,'Google verification cache is unavailable.');
    try{
        $cache=is_file($file)?json_decode((string)file_get_contents($file),true,8):null;
        $now=time();$certs=is_array($cache['certs']??null)?$cache['certs']:[];
        if(($cache['expiresAt']??0)>$now&&isset($certs[$kid]))return $certs;
        if(($cache['retryAfter']??0)>$now)rt_fail(503,'Google verification is temporarily unavailable. Try again shortly.');
        // Unknown key IDs cannot force an unbounded stream of network requests.
        if(($cache['expiresAt']??0)>$now&&($cache['fetchedAt']??0)>$now-60)rt_fail(401,'Unknown Google signing key. Please try signing in again.');
        try{$cache=rt_google_fetch_certificates();}
        catch(RtHttpError $e){file_put_contents($file,rt_json_encode(['certs'=>$certs,'expiresAt'=>0,'retryAfter'=>$now+30]),LOCK_EX);@chmod($file,0660);throw $e;}
        if(file_put_contents($file,rt_json_encode($cache),LOCK_EX)===false)rt_fail(503,'Google verification cache is unavailable.');
        @chmod($file,0660);
        if(!isset($cache['certs'][$kid]))rt_fail(401,'Unknown Google signing key. Please try signing in again.');
        return $cache['certs'];
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function rt_verify_google_token(string $idToken,string $clientId,array $certificates):array {
    $header=rt_google_header($idToken);
    if(!rt_google_valid_client_id($clientId)||!is_string($certificates[$header['kid']]??null))rt_fail(401,'Invalid Google authentication token.');
    try{$claims=(array)Firebase\JWT\JWT::decode($idToken,new Firebase\JWT\Key($certificates[$header['kid']],'RS256'));}
    catch(Throwable){rt_fail(401,'Invalid or expired Google authentication token.');}
    $now=time();
    if(!in_array($claims['iss']??null,['accounts.google.com','https://accounts.google.com'],true)
        ||($claims['aud']??null)!==$clientId
        ||(isset($claims['azp'])&&$claims['azp']!==$clientId)
        ||!is_int($claims['exp']??null)||$claims['exp']<=$now
        ||!is_int($claims['iat']??null)||$claims['iat']>$now+60||$claims['iat']>=$claims['exp']
        ||($claims['email_verified']??null)!==true
        ||!is_string($claims['sub']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/',$claims['sub'])
        ||!is_string($claims['nonce']??null)||!preg_match('/\A[a-f0-9]{64}\z/',$claims['nonce'])
        ||!is_string($claims['email']??null)||strlen($claims['email'])>254||!filter_var($claims['email'],FILTER_VALIDATE_EMAIL))rt_fail(401,'Invalid Google account claims. Please sign in again.');
    $claims['email']=strtolower($claims['email']);
    $name=is_string($claims['name']??null)?trim($claims['name']):'';
    $claims['name']=$name!==''&&strlen($name)<=120&&!str_contains($name,"\0")?$name:'Google user';
    return $claims;
}
function rt_google_lock_accounts(PDO $db):void {
    // Same lock as password signup, so first-admin allocation is shared.
    if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$db->query("SELECT value FROM settings WHERE `key`='brand' FOR UPDATE")->fetchColumn();
}
function rt_google_identity(PDO $db,string $subject):array|false {
    $q=$db->prepare('SELECT u.* FROM users u JOIN google_identities g ON g.user_id=u.id WHERE g.subject=?');$q->execute([$subject]);return $q->fetch();
}
function rt_google_has_identity(string $userId):bool {
    $q=rt_db()->prepare('SELECT 1 FROM google_identities WHERE user_id=?');$q->execute([$userId]);return $q->fetchColumn()!==false;
}
function rt_google_login(array $body):array {
    $credential=$body['credential']??null;
    if(!is_string($credential)||$credential==='')rt_fail(422,'A verified Google credential is required.');
    $client=rt_google_require_config();
    if(rt_current_user())rt_fail(409,'You are already signed in.');
    $bucket='google|'.($_SERVER['REMOTE_ADDR']??'local');
    rt_auth_check_limit($bucket);
    try{
        $header=rt_google_header($credential);
        $claims=rt_verify_google_token($credential,$client,rt_google_certificates($header['kid']));
        $nonce=$claims['nonce'];$expiry=$_SESSION['google_nonces'][$nonce]??0;
        if(!is_int($expiry)||$expiry<=time())rt_fail(401,'Google sign-in expired. Please try again.');
        unset($_SESSION['google_nonces'][$nonce],$_SESSION['google_link']);
    }catch(RtHttpError $e){if($e->status===401)rt_auth_failed($bucket);throw $e;}
    $result=rt_transaction(function(PDO $db)use($claims):array {
        rt_google_lock_accounts($db);
        $row=rt_google_identity($db,$claims['sub']);
        if($row)return ['user'=>$row];
        $q=$db->prepare('SELECT * FROM users WHERE email=?');$q->execute([$claims['email']]);$existing=$q->fetch();
        if($existing){
            if(rt_google_has_identity($existing['id']))rt_fail(409,'This email is linked to another Google account. Use the original account or your RouteTech password.');
            return ['link'=>$existing];
        }
        $row=['id'=>rt_id('user'),'name'=>$claims['name'],'email'=>$claims['email'],
            'password_hash'=>password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),
            'role'=>(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===0?'admin':'user','preferences'=>'{}','created_at'=>rt_now()];
        $db->prepare('INSERT INTO users(id,name,email,password_hash,role,preferences,created_at) VALUES (:id,:name,:email,:password_hash,:role,:preferences,:created_at)')->execute($row);
        $db->prepare('INSERT INTO google_identities(subject,user_id,created_at) VALUES (?,?,?)')->execute([$claims['sub'],$row['id'],rt_now()]);
        return ['user'=>$row];
    });
    if(isset($result['link'])){
        $_SESSION['google_link']=['subject'=>$claims['sub'],'userId'=>$result['link']['id'],'email'=>$claims['email'],'clientId'=>$client,'expiresAt'=>min($claims['exp'],time()+300)];
        rt_fail(409,'An account already uses this email. Confirm its RouteTech password to connect Google.', ['code'=>'google_link_required','email'=>$claims['email']]);
    }
    $response=rt_authenticate($result['user']);rt_audit('auth.google',$result['user']['id']);return $response;
}
function rt_google_link(array $body):array {
    $pending=$_SESSION['google_link']??null;
    if(!is_array($pending)||($pending['expiresAt']??0)<=time()||($pending['clientId']??'')!==rt_google_require_config()||rt_current_user()){
        unset($_SESSION['google_link']);rt_fail(401,'Google account confirmation expired. Start Google sign-in again.');
    }
    $password=$body['password']??null;
    if(!is_string($password)||strlen($password)>72||str_contains($password,"\0"))rt_fail(422,'Enter your RouteTech password.');
    rt_auth_check_limit($pending['email']);
    try{$row=rt_transaction(function(PDO $db)use($pending,$password):array {
        rt_google_lock_accounts($db);
        $q=$db->prepare('SELECT * FROM users WHERE id=? AND email=?');$q->execute([$pending['userId'],$pending['email']]);$row=$q->fetch();
        if(!$row||!password_verify($password,$row['password_hash']))rt_fail(401,'Your RouteTech password is incorrect.');
        if(rt_google_identity($db,$pending['subject'])||rt_google_has_identity($row['id']))rt_fail(409,'This account is already linked. Start Google sign-in again.');
        $db->prepare('INSERT INTO google_identities(subject,user_id,created_at) VALUES (?,?,?)')->execute([$pending['subject'],$row['id'],rt_now()]);return $row;
    });}catch(RtHttpError $e){if($e->status===401)rt_auth_failed($pending['email']);throw $e;}
    $response=rt_authenticate($row);rt_audit('auth.google.link',$row['id']);return $response;
}
