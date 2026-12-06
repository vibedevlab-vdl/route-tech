<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Real HTTP integration checks: temporary data, real sessions, no application mocks.
$root = dirname(__DIR__);
$dir = sys_get_temp_dir() . '/routetech-test-' . bin2hex(random_bytes(6));
mkdir($dir, 0700, true);
$serverEnv=array_merge(getenv(),['ROUTETECH_DATA_DIR'=>$dir,'ROUTETECH_DB_DRIVER'=>'sqlite']);
$mysqlAdmin=null;$mysqlName=null;
if(getenv('ROUTETECH_TEST_MYSQL')==='1') {
    $config=require $root.'/app/config.php';$my=$config['mysql'];
    $dsn=!empty($my['socket'])?"mysql:unix_socket={$my['socket']};charset=utf8mb4":"mysql:host={$my['host']};port={$my['port']};charset=utf8mb4";
    $mysqlAdmin=new PDO($dsn,$my['username'],$my['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $mysqlName='rt_http_test_'.bin2hex(random_bytes(6));
    $mysqlAdmin->exec("CREATE DATABASE `$mysqlName` CHARACTER SET utf8mb4");
    $serverEnv['ROUTETECH_DB_DRIVER']='mysql';$serverEnv['ROUTETECH_DB_NAME']=$mysqlName;
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$base = "http://127.0.0.1:$port/api/index.php?route=";
$process = proc_open([PHP_BINARY, '-n', '-d', 'upload_max_filesize=20M', '-d', 'post_max_size=22M', '-S', "127.0.0.1:$port", '-t', $root], [['pipe','r'], ['file', "$dir/server.log", 'a'], ['file', "$dir/server.log", 'a']], $pipes, $root, $serverEnv);
$checks = 0;
function check(bool $ok, string $message): void { global $checks; if (!$ok) throw new RuntimeException($message); $checks++; echo "PASS $message\n"; }
function req(string $who, string $method, string $route, mixed $data=null, ?string $csrf=null): array {
    global $base, $dir;
    $curl = curl_init($base . $route);
    $headers = ['Accept: application/json'];
    if ($csrf !== null) $headers[] = "X-CSRF-Token: $csrf";
    if ($data !== null && !is_string($data)) { $data=json_encode($data, JSON_THROW_ON_ERROR); $headers[]='Content-Type: application/json'; }
    $responseHeaders=[];
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_HTTPHEADER=>$headers, CURLOPT_COOKIEFILE=>"$dir/$who.cookies", CURLOPT_COOKIEJAR=>"$dir/$who.cookies", CURLOPT_TIMEOUT=>10, CURLOPT_HEADERFUNCTION=>function($curl,$line)use(&$responseHeaders){$responseHeaders[]=$line;return strlen($line);}]);
    if ($data !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
    $body = curl_exec($curl); $status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE); $type=(string)curl_getinfo($curl,CURLINFO_CONTENT_TYPE); curl_close($curl);
    return ['status'=>$status,'body'=>(string)$body,'json'=>json_decode((string)$body,true),'type'=>$type,'headers'=>implode('',$responseHeaders)];
}
function expectStatus(array $r, int $code, string $label): array { check($r['status']===$code, $label . ($r['status']===$code?'':" (expected $code, got {$r['status']}; " . substr($r['body'],0,160) . ')')); return $r['json']??[]; }
function upload(string $who,string $path,?string $csrf,string $name='sample.png'): array {
    global $base,$dir;$curl=curl_init($base.'uploads');
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>['file'=>new CURLFile($path,'application/octet-stream',$name)],CURLOPT_HTTPHEADER=>$csrf?["X-CSRF-Token: $csrf"]:[],CURLOPT_COOKIEFILE=>"$dir/$who.cookies",CURLOPT_COOKIEJAR=>"$dir/$who.cookies",CURLOPT_TIMEOUT=>10]);
    $body=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);return ['status'=>$status,'body'=>(string)$body,'json'=>json_decode((string)$body,true)];
}
function glb(string $json): string { $json.=str_repeat(' ',(4-strlen($json)%4)%4);return 'glTF'.pack('VV',2,20+strlen($json)).pack('VV',strlen($json),0x4E4F534A).$json; }
function glbBinary(array $json,string $binary): string { $text=json_encode($json,JSON_THROW_ON_ERROR);$text.=str_repeat(' ',(4-strlen($text)%4)%4);$binary.=str_repeat("\0",(4-strlen($binary)%4)%4);return 'glTF'.pack('VV',2,28+strlen($text)+strlen($binary)).pack('VV',strlen($text),0x4E4F534A).$text.pack('VV',strlen($binary),0x004E4942).$binary; }
function cleanup(string $path): void { foreach (scandir($path) as $file) if ($file!=='.' && $file!=='..') { $p="$path/$file"; is_dir($p)?cleanup($p):unlink($p); } rmdir($path); }
try {
    for ($i=0;$i<60;$i++) { $fp=@fsockopen('127.0.0.1',$port); if ($fp) {fclose($fp);break;} usleep(50000); }
    $response=req('public','GET','bootstrap');$public=expectStatus($response,200,'bootstrap works without an account');
    check(str_contains(strtolower($response['headers']),'httponly')&&str_contains(strtolower($response['headers']),'samesite=lax'),'session cookie has HttpOnly and SameSite protection');
    check($public['user']===null && strlen($public['csrf'])>=32 && $public['adminAvailable']===true,'first admin availability and anonymous CSRF');
    expectStatus(req('a','POST','auth/register',['name'=>'Alice','email'=>'alice@example.test','password'=>'secret-test-123']),403,'registration requires CSRF');
    $boot=expectStatus(req('a','GET','bootstrap'),200,'Alice session starts'); $token=$boot['csrf'];
    expectStatus(req('a','POST','auth/register',['name'=>'Alice','email'=>'alice@example.test','password'=>'short'],$token),422,'short password rejected');
    $a=expectStatus(req('a','POST','auth/register',['name'=>'Alice','email'=>'alice@example.test','password'=>'secret-test-123'],$token),201,'register first account');
    $ta=$a['csrf']; check($a['user']['role']==='admin' && $ta!==$token,'first admin and CSRF rotation');
    $graph=['schemaVersion'=>1,'devices'=>[],'cables'=>[],'room'=>['width'=>8,'depth'=>6,'height'=>3],'notes'=>'Test'];
    expectStatus(req('a','POST','projects',['name'=>'Private'],$token),403,'old CSRF token invalidated');
    $p=expectStatus(req('a','POST','projects',['name'=>'Private','graph'=>$graph],$ta),201,'create persisted private project')['project'];
    $id=$p['id']; check($p['revision']===1 && $p['ownerId']===$a['user']['id'],'server controls owner and initial revision');
    $btoken=expectStatus(req('b','GET','bootstrap'),200,'Bob session starts')['csrf'];
    $b=expectStatus(req('b','POST','auth/register',['name'=>'Bob','email'=>'bob@example.test','password'=>'secret-test-456'],$btoken),201,'register second account'); $tb=$b['csrf'];
    check($b['user']['role']==='user','subsequent account has no admin role');
    expectStatus(req('b','GET',"projects/$id"),404,'cross-user read denied');
    expectStatus(req('b','PUT',"projects/$id",['name'=>'stolen','graph'=>$graph,'revision'=>1],$tb),404,'cross-user write denied');
    expectStatus(req('b','DELETE',"projects/$id",null,$tb),404,'cross-user delete denied');
    expectStatus(req('b','POST',"projects/$id/duplicate",[],$tb),404,'cross-user duplication denied');
    expectStatus(req('b','GET',"export&project=$id&format=json"),404,'cross-user export denied');
    expectStatus(req('b','GET','admin'),403,'admin data is role protected');
    check(expectStatus(req('b','GET','projects'),200,'list Bob projects')['projects']===[],'private projects omitted from another user list');
    $saved=expectStatus(req('a','PUT',"projects/$id",['name'=>'Saved name','description'=>'Durable','category'=>'Studio','graph'=>$graph,'revision'=>1],$ta),200,'save revision')['project'];
    check($saved['revision']===2,'revision increments');
    expectStatus(req('a','PUT',"projects/$id",['name'=>'Lost update','graph'=>$graph,'revision'=>1],$ta),409,'stale revision cannot overwrite current project');
    $bad=$graph; $bad['devices'][]=['id'=>'fake','definitionId'=>'not-in-catalog','label'=>'Broken','position'=>['x'=>0,'y'=>0],'transform'=>['x'=>0,'y'=>0,'z'=>0,'rotation'=>0]];
    expectStatus(req('a','POST','projects',['name'=>'Invalid references','graph'=>$bad],$ta),422,'unknown definition cannot be persisted');
    $bad=$graph; $bad['cables'][]=['id'=>'bad','label'=>'Bad','type'=>'HDMI','sourceDeviceId'=>'missing','sourcePortId'=>'x','targetDeviceId'=>'missing','targetPortId'=>'y','length'=>null,'color'=>'#fff','notes'=>''];
    expectStatus(req('a','POST','projects',['name'=>'Invalid graph','graph'=>$bad],$ta),422,'dangling cable cannot be persisted');
    $copy=expectStatus(req('a','POST',"projects/$id/duplicate",[],$ta),201,'duplicate own project')['project'];
    check($copy['id']!==$id && $copy['revision']===1,'duplicate creates independent identity');
    $def=['name'=>'Custom HDMI source','brand'=>'Generic','model'=>'User example','category'=>'Camera','kind'=>'camera','description'=>'Not manufacturer verified','image'=>'','verification'=>'user','dimensions'=>['width'=>0.2,'depth'=>0.1,'height'=>0.1],'ports'=>[['id'=>'out','label'=>'HDMI OUT','direction'=>'out','connector'=>'HDMI','signal'=>'video','verified'=>false]],'specs'=>[]];
    $custom=expectStatus(req('b','POST','catalog',$def,$tb),201,'user creates private definition')['device'];
    check($custom['ownerId']===$b['user']['id'],'private definition owned by creator');
    $publicIds=array_column(expectStatus(req('public','GET','catalog'),200,'public catalog')['catalog'],'id');
    check(!in_array($custom['id'],$publicIds,true),'private definition hidden from public catalog');
    expectStatus(req('a','PUT','catalog/'.$custom['id'],$def,$ta),404,'admin cannot modify another user private definition');
    $customGraph=$graph; $customGraph['devices'][]=['id'=>'source-1','definitionId'=>$custom['id'],'label'=>'Source','position'=>['x'=>12,'y'=>14],'transform'=>['x'=>1,'y'=>0.7,'z'=>2,'rotation'=>0]];
    $bp=expectStatus(req('b','POST','projects',['name'=>'Custom project','graph'=>$customGraph],$tb),201,'owner may reference custom definition')['project'];
    $sinkDef=$def;$sinkDef['ports'][0]['direction']='in';$sinkDef['ports'][0]['id']='in';
    $sink=expectStatus(req('b','POST','catalog',$sinkDef,$tb),201,'create sink definition')['device'];
    $connectedGraph=$customGraph;$connectedGraph['devices'][]=['id'=>'sink-1','definitionId'=>$sink['id'],'label'=>'Sink','position'=>['x'=>20,'y'=>30],'transform'=>['x'=>2,'y'=>1,'z'=>1,'rotation'=>0]];
    $connectedGraph['cables'][]=['id'=>'link-1','label'=>'Source to sink','type'=>'HDMI','sourceDeviceId'=>'source-1','sourcePortId'=>'out','targetDeviceId'=>'sink-1','targetPortId'=>'in','length'=>2,'color'=>'#aabbcc','notes'=>''];
    expectStatus(req('b','POST','projects',['name'=>'Connected','graph'=>$connectedGraph],$tb),201,'persist valid port references');
    $noPorts=$def;$noPorts['ports']=[];expectStatus(req('b','PUT','catalog/'.$custom['id'],$noPorts,$tb),409,'cannot remove port used by a saved cable');
    expectStatus(req('a','POST','projects',['name'=>'Private definition theft','graph'=>$customGraph],$ta),422,'another user cannot reference private definitions');
    expectStatus(req('b','DELETE','catalog/'.$custom['id'],null,$tb),409,'referenced definition is preserved');
    $global=expectStatus(req('a','POST','catalog',$def,$ta),201,'admin creates global definition')['device'];
    check($global['ownerId']===null,'admin new catalog entries are global');
    expectStatus(req('b','PUT','catalog/'.$global['id'],$def,$tb),403,'user cannot edit global definition');
    expectStatus(req('b','DELETE','catalog/'.$global['id'],null,$tb),403,'user cannot delete global definition');
    $package=expectStatus(req('b','GET','export&project='.$bp['id'].'&format=json'),200,'export project package');
    check($package['format']==='routetech' && $package['version']===1 && count($package['definitions'])===1,'JSON export includes used definitions');
    $package['definitions'][0]['id']=$global['id']; $package['project']['graph']['devices'][0]['definitionId']=$global['id'];
    $package['definitions'][0]['name']='Imported isolated source';
    $package['project']['graph']['budget']=['currency'=>'IDR','unitPrices'=>['device:'.$global['id']=>1250000],'labor'=>0,'taxRate'=>0];
    $package['project']['graph']['packing']=['device:'.$global['id']=>['packed'=>true,'case'=>'Case A','weight'=>1.5,'notes'=>'Handle with care']];
    $package['project']['graph']['rack']=['capacity'=>4,'assignments'=>[['deviceId'=>'source-1','startU'=>1,'units'=>2]]];
    $import=expectStatus(req('b','POST','import',['project'=>$package],$tb),201,'import creates new project')['project'];
    $importId=$import['graph']['devices'][0]['definitionId'];
    check($importId!==$global['id'] && $import['id']!==$bp['id'],'import remaps conflicting catalog and project IDs');
    check(($import['graph']['budget']['unitPrices']['device:'.$importId]??null)===1250000,'import preserves prices under the new definition ID');
    check(($import['graph']['packing']['device:'.$importId]['case']??null)==='Case A','import preserves packing under the new definition ID');
    check($import['graph']['rack']['assignments'][0]['deviceId']==='source-1','import preserves rack instance references');
    $catalog=expectStatus(req('b','GET','catalog'),200,'catalog after import')['catalog'];
    $globalAfter=array_values(array_filter($catalog,fn($d)=>$d['id']===$global['id']))[0];
    check($globalAfter['name']===$def['name'],'import cannot overwrite global catalog');
    $image=imagecreatetruecolor(2,2);imagepng($image,"$dir/image.png");imagedestroy($image);
    expectStatus(upload('b',"$dir/image.png",null),403,'upload requires CSRF');
    $asset=expectStatus(upload('b',"$dir/image.png",$tb),201,'raster image upload');
    check(req('b','GET','media/'.$asset['assetId'])['type']==='image/png','owner can retrieve normalized image');
    expectStatus(req('a','GET','media/'.$asset['assetId']),404,'admin cannot access another user private image');
    expectStatus(req('public','GET','media/'.$asset['assetId']),404,'private image is not public');
    $badAsset=$def;$badAsset['image']=$asset['url'];expectStatus(req('a','POST','catalog',$badAsset,$ta),422,'cannot publish another user private image');
    $customWithImage=$def;$customWithImage['image']=$asset['url'];expectStatus(req('b','PUT','catalog/'.$custom['id'],$customWithImage,$tb),200,'owner can attach uploaded image');
    file_put_contents("$dir/unsafe.svg",'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    expectStatus(upload('b',"$dir/unsafe.svg",$tb,'picture.svg'),422,'active SVG upload is rejected');
    file_put_contents("$dir/fake.png",'<?php echo "unsafe";');expectStatus(upload('b',"$dir/fake.png",$tb,'fake.png'),422,'extension spoofing cannot upload PHP');
    file_put_contents("$dir/model.glb",glb('{"asset":{"version":"2.0"},"scenes":[{}],"scene":0}'));
    $model=expectStatus(upload('b',"$dir/model.glb",$tb,'model.glb'),201,'self-contained GLB upload');
    $modelDefinition=$def;$modelDefinition['modelUrl']=$model['url'];
    check(expectStatus(req('b','PUT','catalog/'.$custom['id'],$modelDefinition,$tb),200,'attach GLB model')['device']['modelUrl']===$model['url'],'model URL is persisted');
    file_put_contents("$dir/remote.glb",glb('{"asset":{"version":"2.0"},"buffers":[{"byteLength":4,"uri":"https://example.test/secret"}]}'));
    expectStatus(upload('b',"$dir/remote.glb",$tb,'remote.glb'),422,'GLB external resources rejected');
    file_put_contents("$dir/truncated.glb",'glTF'.pack('VV',2,128));expectStatus(upload('b',"$dir/truncated.glb",$tb,'broken.glb'),422,'truncated GLB rejected');
    file_put_contents("$dir/malformed.glb",glb('{"asset":{"version":"2.0"},"images":"invalid"}'));
    expectStatus(upload('b',"$dir/malformed.glb",$tb,'malformed.glb'),422,'malformed GLB resource collections rejected');
    $svg='<svg xmlns="http://www.w3.org/2000/svg"><image href="https://example.test/tracker"/></svg>';
    file_put_contents("$dir/embedded.glb",glbBinary(['asset'=>['version'=>'2.0'],'buffers'=>[['byteLength'=>strlen($svg)]],'bufferViews'=>[['buffer'=>0,'byteOffset'=>0,'byteLength'=>strlen($svg)]],'images'=>[['bufferView'=>0,'mimeType'=>'image/png']]],$svg));
    expectStatus(upload('b',"$dir/embedded.glb",$tb,'embedded.glb'),422,'GLB embedded SVG disguised as PNG rejected');
    $png=file_get_contents("$dir/image.png");
    file_put_contents("$dir/textured.glb",glbBinary(['asset'=>['version'=>'2.0'],'buffers'=>[['byteLength'=>strlen($png)]],'bufferViews'=>[['buffer'=>0,'byteOffset'=>0,'byteLength'=>strlen($png)]],'images'=>[['bufferView'=>0,'mimeType'=>'image/png']]],$png));
    expectStatus(upload('b',"$dir/textured.glb",$tb,'textured.glb'),201,'GLB with valid embedded raster remains supported');
    foreach (['csv','svg','pdf','xlsx','dxf'] as $format) { $r=req('b','GET','export&project='.$bp['id'].'&format='.$format.'&type=bom'); check($r['status']===200 && strlen($r['body'])>30,"$format export contains document data"); }
    $admin=expectStatus(req('a','GET','admin'),200,'admin overview'); check($admin['stats']['users']===2,'admin statistics read persisted users');
    expectStatus(req('a','PUT','admin/users/'.$a['user']['id'],['role'=>'user'],$ta),409,'self demotion is prevented');
    expectStatus(req('a','POST','admin/settings',['brand'=>'Studio Routes'],$ta),200,'brand setting is saved');
    check(expectStatus(req('public','GET','bootstrap'),200,'public reads brand')['settings']['brand']==='Studio Routes','brand setting propagates');
    expectStatus(req('b','POST','auth/profile',['name'=>'Bob Updated','preferences'=>['units'=>'m']],$tb),200,'profile is saved');
    expectStatus(req('c','POST','auth/google',['email'=>'google.charlie@example.test','name'=>'Charlie']),403,'Google login requires CSRF');
    $cboot=expectStatus(req('c','GET','bootstrap'),200,'Charlie bootstrap');$ctoken=$cboot['csrf'];
    check($cboot['settings']['googleEnabled']===false,'Google is disabled without a Client ID');
    expectStatus(req('c','POST','auth/google',['email'=>'bob@example.test','name'=>'Bob'],$ctoken),422,'email-only Google login is rejected');
    expectStatus(req('c','POST','auth/google',['credential'=>'not-a-jwt'],$ctoken),503,'unconfigured Google login fails closed');
    expectStatus(req('b','POST','admin/settings',['google_client_id'=>'123-test.apps.googleusercontent.com'],$tb),403,'only admin may configure Google');
    expectStatus(req('a','POST','admin/settings',['google_client_id'=>'invalid'],$ta),422,'malformed Google Client ID rejected');
    expectStatus(req('a','POST','admin/settings',['google_client_id'=>['bad']],$ta),422,'non-string Google Client ID rejected');
    $clientId='123456789-http-test.apps.googleusercontent.com';
    expectStatus(req('a','POST','admin/settings',['google_client_id'=>$clientId],$ta),200,'admin configures Google Client ID');
    check(expectStatus(req('c','GET','bootstrap'),200,'Google configuration bootstrap')['settings']['googleEnabled']===true,'configured Google is available');
    expectStatus(req('c','POST','auth/google/challenge',[]),403,'Google challenge requires CSRF');
    $challenge=expectStatus(req('c','POST','auth/google/challenge',[],$ctoken),200,'issue session Google nonce');
    expectStatus(req('c','POST','auth/google',['credential'=>'not-a-jwt'],$ctoken),401,'invalid Google token rejected');
    $encode=fn($v)=>rtrim(strtr(base64_encode(json_encode($v,JSON_THROW_ON_ERROR)),'+/','-_'),'=');
    $private=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
    $publicKey=openssl_pkey_get_details($private)['key'];
    file_put_contents($dir.'/google-certs.json',json_encode(['certs'=>['http-key'=>$publicKey],'fetchedAt'=>time(),'expiresAt'=>time()+3600]));
    $sign=function(array $payload)use($encode,$private):string{
        $message=$encode(['alg'=>'RS256','kid'=>'http-key']).'.'.$encode($payload);openssl_sign($message,$signature,$private,OPENSSL_ALGO_SHA256);
        return $message.'.'.rtrim(strtr(base64_encode($signature),'+/','-_'),'=');
    };
    $claims=['iss'=>'https://accounts.google.com','aud'=>$clientId,'sub'=>'109283746501928374','email'=>'charlie.google@example.test','email_verified'=>true,'name'=>'Charlie Google','iat'=>time()-5,'exp'=>time()+3600,'nonce'=>$challenge['nonce']];
    $forged=$encode(['alg'=>'RS256','kid'=>'http-key']).'.'.$encode($claims).'.simulated-sig';
    expectStatus(req('c','POST','auth/google',['credential'=>$forged],$ctoken),401,'forged Google signature cannot authenticate');
    $gUser=expectStatus(req('c','POST','auth/google',['credential'=>$sign($claims)],$ctoken),200,'signed Google JWT creates a real session');
    check($gUser['user']['email']==='charlie.google@example.test'&&$gUser['user']['role']==='user'&&$gUser['user']['googleConnected'],'Google identity is verified with the correct role');
    $ctoken=expectStatus(req('c','POST','auth/logout',[],$gUser['csrf']),200,'Google user can log out')['csrf'];
    expectStatus(req('c','POST','auth/google',['credential'=>$sign($claims)],$ctoken),401,'Google nonce cannot be reused after logout');
    $claims['nonce']=expectStatus(req('c','POST','auth/google/challenge',[],$ctoken),200,'new Google nonce')['nonce'];
    $claims['sub']='109283746501928375';$claims['email']='bob@example.test';
    $link=expectStatus(req('c','POST','auth/google',['credential'=>$sign($claims)],$ctoken),409,'existing local email requires confirmation');
    check($link['details']['code']==='google_link_required','UI receives an explicit linking state');
    expectStatus(req('c','GET','projects'),401,'pending Google link grants no project access');
    expectStatus(req('c','POST','auth/google/link',['password'=>'secret-test-456']),403,'account linking requires CSRF');
    expectStatus(req('c','POST','auth/google/link',['password'=>'wrong'],$ctoken),401,'wrong password cannot link an existing account');
    $gLink=expectStatus(req('c','POST','auth/google/link',['password'=>'secret-test-456'],$ctoken),200,'correct password links the verified Google identity');
    check($gLink['user']['id']===$b['user']['id'],'Google linking retains existing account identity');
    check(expectStatus(req('c','GET','projects/'.$bp['id']),200,'linked Google session can open existing project')['project']['id']===$bp['id'],'linking preserves project ownership');
    expectStatus(req('b','POST','auth/logout',[],$tb),200,'logout clears authentication');
    expectStatus(req('b','GET','projects'),401,'logged-out session cannot read projects');
    $loginToken=expectStatus(req('b','GET','bootstrap'),200,'login bootstrap')['csrf'];
    expectStatus(req('b','POST','auth/login',['email'=>'bob@example.test','password'=>'wrong-password'],$loginToken),401,'incorrect password rejected');
    $login=expectStatus(req('b','POST','auth/login',['email'=>'bob@example.test','password'=>'secret-test-456'],$loginToken),200,'login works after logout');
    check($login['user']['name']==='Bob Updated','profile persists through login');
    check(expectStatus(req('b','GET','projects/'.$bp['id']),200,'load durable project')['project']['graph']===$customGraph,'graph persists unchanged through login');
    proc_terminate($process);proc_close($process);
    $process=proc_open([PHP_BINARY,'-n','-S',"127.0.0.1:$port",'-t',$root],[['pipe','r'],['file',"$dir/server.log",'a'],['file',"$dir/server.log",'a']],$pipes,$root,$serverEnv);
    for($i=0;$i<60;$i++){ $fp=@fsockopen('127.0.0.1',$port);if($fp){fclose($fp);break;}usleep(50000); }
    check(expectStatus(req('b','GET','projects/'.$bp['id']),200,'load after server restart')['project']['name']==='Custom project','database and session persist across process restart');
    expectStatus(req('a','DELETE',"projects/{$copy['id']}",null,$ta),200,'delete own project');
    expectStatus(req('a','GET',"projects/{$copy['id']}"),404,'deleted project no longer accessible');
    expectStatus(req('a','POST','projects','{bad-json',$ta),400,'malformed JSON has clear client error');
    expectStatus(req('a','POST','projects',['name'=>'bad','graph'=>['schemaVersion'=>42]],$ta),422,'unsupported graph schema rejected');
    for($i=0;$i<8;$i++)expectStatus(req('public','POST','auth/login',['email'=>'missing@example.test','password'=>'bad-password'],$public['csrf']),401,'failed login attempt '.($i+1));
    expectStatus(req('public','POST','auth/login',['email'=>'missing@example.test','password'=>'bad-password'],$public['csrf']),429,'repeated incorrect logins are throttled');
    echo "\n$checks integration checks passed ({$serverEnv['ROUTETECH_DB_DRIVER']}).\n";
} catch (Throwable $e) { fwrite(STDERR,"FAIL: {$e->getMessage()}\nServer log: ".file_get_contents("$dir/server.log")."\n"); $failed=true;
} finally { if (is_resource($process)) {proc_terminate($process);proc_close($process);} if($mysqlAdmin&&$mysqlName)$mysqlAdmin->exec("DROP DATABASE `$mysqlName`"); cleanup($dir); }
exit(isset($failed)?1:0);
