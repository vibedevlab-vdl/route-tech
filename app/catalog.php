<?php
declare(strict_types=1);

function rt_catalog(?array $user = null): array {
    $q=rt_db()->prepare('SELECT definition FROM catalog WHERE owner_id IS NULL OR owner_id=? ORDER BY id');$q->execute([$user['id']??null]);
    return array_map(function($row) {
        $definition=json_decode($row['definition'],true,64,JSON_THROW_ON_ERROR);
        // Old seeds claimed manufacturer verification in free text, contradicting
        // their explicit Unknown status. Keep stored user data, but never present
        // that legacy claim as a completed verification.
        if(($definition['verification']??'unknown')!=='verified'&&($definition['specs']['Data status']??'')==='Verified against manufacturer specifications') {
            $definition['specs']['Data status']='Unverified planning data; check the manufacturer documentation';
        }
        return $definition;
    },$q->fetchAll());
}
function rt_categories(array $catalog): array { $categories=array_values(array_unique(array_column($catalog,'category')));sort($categories,SORT_NATURAL|SORT_FLAG_CASE);return $categories; }
function rt_asset_url(string $id): string { return 'api/index.php?route=media/'.$id; }
function rt_asset_accessible(string $id,?array $user): bool {
    $q=rt_db()->prepare('SELECT owner_id FROM assets WHERE id=?');$q->execute([$id]);$owner=$q->fetchColumn();if (!$owner)return false;
    if ($user && $owner===$user['id'])return true;
    foreach(rt_catalog(null) as $definition) if (($definition['image']??'')===rt_asset_url($id) || ($definition['modelUrl']??'')===rt_asset_url($id)) return true;
    return false;
}
function rt_validate_asset_url(mixed $value,array $user,string $kind='image'): string {
    $value=rt_text($value,$kind==='image'?'Image URL':'Model URL',512);
    if ($value==='')return '';
    if ($kind==='image' && preg_match('~\Aassets/(?:images|art|equipment|generated)/[A-Za-z0-9_./-]+\.(?:png|jpe?g|webp|avif)\z~i',$value) && !str_contains($value,'..'))return $value;
    if (!preg_match('~\Aapi/index\.php\?route=media/(asset_[a-f0-9]{24})\z~',$value,$m) || !rt_asset_accessible($m[1],$user))rt_fail(422,'Use a local image or an asset uploaded to your account.');
    $q=rt_db()->prepare('SELECT mime FROM assets WHERE id=?');$q->execute([$m[1]]);$mime=$q->fetchColumn();
    if ($kind==='image' && !in_array($mime,['image/png','image/jpeg','image/webp'],true))rt_fail(422,'Thumbnails must be PNG, JPEG, or WebP.');
    if ($kind==='model' && $mime!=='model/gltf-binary')rt_fail(422,'3D models must be binary GLB files.');
    return $value;
}
function rt_definition(array $body,array $user,string $id,?string $owner): array {
    $definition=['id'=>$id,'name'=>rt_text($body['name']??null,'Device name',180,true),'brand'=>rt_text($body['brand']??'','Brand',100),'model'=>rt_text($body['model']??'','Model',120),'category'=>rt_text($body['category']??null,'Category',100,true),'kind'=>rt_text($body['kind']??null,'Kind',32,true),'description'=>rt_text($body['description']??'','Description',10000),'image'=>rt_validate_asset_url($body['image']??'',$user),'verification'=>$body['verification']??'unknown','dimensions'=>[],'ports'=>[],'specs'=>[],'ownerId'=>$owner];
    $kinds=['camera','switcher','capture','hub','microphone','mixer','computer','monitor','speaker','light','table','chair','rack','router','network','adapter','splitter','power','headphones','tripod','cable'];
    if (!in_array($definition['kind'],$kinds,true))rt_fail(422,'Unsupported device kind.');
    if (!in_array($definition['verification'],['unknown','user','verified'],true))rt_fail(422,'Invalid verification status.');
    if ($user['role']!=='admin' && $definition['verification']==='verified')$definition['verification']='user';
    if (!is_array($body['dimensions']??null))rt_fail(422,'Provide approximate width, depth, and height in meters.');
    foreach(['width','depth','height'] as $axis) { $value=$body['dimensions'][$axis]??null;if ((!is_int($value)&&!is_float($value)) || !is_finite((float)$value) || $value<=0 || $value>100)rt_fail(422,'Device dimensions must be positive numbers up to 100 meters.');$definition['dimensions'][$axis]=$value; }
    $ports=$body['ports']??[];
    if (!is_array($ports) || !array_is_list($ports) || count($ports)>128)rt_fail(422,'A device may have at most 128 ports.');
    $ids=[];
    foreach($ports as $port) {
        if(!is_array($port))rt_fail(422,'Each port must be an object.');
        $pid=rt_text($port['id']??null,'Port ID',100,true);
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/',$pid)||isset($ids[$pid]))rt_fail(422,'Port IDs must be unique and contain letters, numbers, underscores or hyphens.');$ids[$pid]=true;
        $direction=$port['direction']??null;$signal=$port['signal']??null;$role=$port['role']??null;
        if (!in_array($direction,['in','out','bidirectional'],true)||!in_array($signal,['video','audio','data','power','control'],true)||!in_array($role,[null,'host','device','source','sink'],true))rt_fail(422,'Port direction, signal, or role is invalid.');
        if(isset($port['verified'])&&!is_bool($port['verified']))rt_fail(422,'Port verification must be true or false.');
        $definition['ports'][]=['id'=>$pid,'label'=>rt_text($port['label']??null,'Port label',120,true),'direction'=>$direction,'connector'=>rt_text($port['connector']??null,'Connector',100,true),'signal'=>$signal,'protocol'=>isset($port['protocol'])?rt_text($port['protocol'],'Protocol',120):null,'role'=>$role,'verified'=>$user['role']==='admin'&&($port['verified']??false)];
    }
    $specs=$body['specs']??[];
    if(!is_array($specs)||count($specs)>100)rt_fail(422,'Specs must be an object of up to 100 text fields.');
    foreach($specs as $key=>$value) { if(!is_string($key))rt_fail(422,'Specification names must be text.');$key=rt_text($key,'Specification name',100,true);$definition['specs'][$key]=rt_text($value,'Specification value',2000); }
    if(isset($body['modelUrl']))$definition['modelUrl']=rt_validate_asset_url($body['modelUrl'],$user,'model');
    return $definition;
}
function rt_store_definition(array $definition): void {
    rt_db()->prepare('INSERT INTO catalog(id,owner_id,definition,created_at,updated_at) VALUES (?,?,?,?,?)')->execute([$definition['id'],$definition['ownerId'],rt_json_encode($definition),rt_now(),rt_now()]);
}
function rt_catalog_editable(string $id,array $user): array {
    $q=rt_db()->prepare('SELECT * FROM catalog WHERE id=?');$q->execute([$id]);$row=$q->fetch();
    if(!$row || ($row['owner_id']!==null && $row['owner_id']!==$user['id']))rt_fail(404,'Device definition not found.');
    if($row['owner_id']===null && $user['role']!=='admin')rt_fail(403,'Only an administrator may edit the global catalog.');
    return $row;
}
function rt_create_definition(array $body): array {
    $user=rt_require_user();return rt_transaction(function() use($body,$user) { $definition=rt_definition($body,$user,rt_id('device'),$user['role']==='admin'?null:$user['id']);rt_store_definition($definition);rt_audit('catalog.create',$definition['id']);return $definition; });
}
function rt_definition_used_by_template(string $id): bool { foreach(rt_templates() as $template)foreach($template['graph']['devices'] as $device)if($device['definitionId']===$id)return true;return false; }
function rt_guard_port_removal(string $id,array $definition): void {
    $q=rt_db()->prepare('SELECT p.graph FROM projects p JOIN project_definitions pd ON pd.project_id=p.id WHERE pd.definition_id=?');$q->execute([$id]);
    $graphs=array_map(fn($row)=>json_decode($row['graph'],true,64,JSON_THROW_ON_ERROR),$q->fetchAll());
    foreach(rt_templates() as $template)$graphs[]=$template['graph'];
    $ports=array_column($definition['ports'],'id');
    foreach($graphs as $graph) {
        $instances=[];foreach($graph['devices'] as $device)if($device['definitionId']===$id)$instances[$device['id']]=true;
        foreach($graph['cables'] as $cable)foreach(['source','target'] as $end)if(isset($instances[$cable[$end.'DeviceId']])&&!in_array($cable[$end.'PortId'],$ports,true))rt_fail(409,'This port is used by a saved project or template. Keep it, or create a new device definition.');
    }
}
function rt_update_definition(string $id,array $body): array {
    $user=rt_require_user();return rt_transaction(function() use($id,$body,$user) { $row=rt_catalog_editable($id,$user);$definition=rt_definition($body,$user,$id,$row['owner_id']);rt_guard_port_removal($id,$definition);rt_db()->prepare('UPDATE catalog SET definition=?,updated_at=? WHERE id=?')->execute([rt_json_encode($definition),rt_now(),$id]);rt_audit('catalog.update',$id);return $definition; });
}
function rt_delete_definition(string $id): array {
    $user=rt_require_user();return rt_transaction(function() use($id,$user) { rt_catalog_editable($id,$user);$q=rt_db()->prepare('SELECT COUNT(*) FROM project_definitions WHERE definition_id=?');$q->execute([$id]);if((int)$q->fetchColumn()>0||rt_definition_used_by_template($id))rt_fail(409,'This definition is used by a saved project or template and cannot be deleted.');rt_db()->prepare('DELETE FROM catalog WHERE id=?')->execute([$id]);rt_audit('catalog.delete',$id);return ['ok'=>true]; });
}

function rt_validate_glb(string $path,int $size): void {
    $bytes=file_get_contents($path);if($bytes===false||strlen($bytes)<20)rt_fail(422,'GLB file is truncated.');
    $head=unpack('a4magic/Vversion/Vlength',substr($bytes,0,12));
    if($head['magic']!=='glTF'||$head['version']!==2||$head['length']!==$size)rt_fail(422,'Only valid GLB version 2 containers are supported.');
    $offset=12;$chunks=[];
    while($offset<$size) { if($size-$offset<8)rt_fail(422,'Invalid GLB chunk.');$chunk=unpack('Vlength/Vtype',substr($bytes,$offset,8));$offset+=8;if($chunk['length']%4!==0||$chunk['length']>$size-$offset)rt_fail(422,'Invalid GLB chunk length.');$chunks[]=['type'=>$chunk['type'],'data'=>substr($bytes,$offset,$chunk['length'])];$offset+=$chunk['length'];if(count($chunks)>2)rt_fail(422,'Only self-contained JSON/BIN GLB files are supported.'); }
    if(!$chunks||$chunks[0]['type']!==0x4E4F534A||(isset($chunks[1])&&$chunks[1]['type']!==0x004E4942))rt_fail(422,'GLB requires a JSON chunk followed by an optional binary chunk.');
    try {$json=json_decode(rtrim($chunks[0]['data']," \0\r\n\t"),true,64,JSON_THROW_ON_ERROR);}catch(JsonException){rt_fail(422,'GLB JSON is invalid.');}
    if(!is_array($json)||($json['asset']['version']??null)!=='2.0')rt_fail(422,'GLB asset must declare glTF 2.0.');
    $walk=function(array $node)use(&$walk):void{foreach($node as $key=>$value){if(strtolower((string)$key)==='uri')rt_fail(422,'GLB must embed all resources; external and data URIs are not accepted.');if(is_array($value))$walk($value);}};$walk($json);
    foreach(['buffers','bufferViews','images'] as $collection)if(isset($json[$collection])&&(!is_array($json[$collection])||!array_is_list($json[$collection])))rt_fail(422,'GLB resources must be lists.');
    $buffers=$json['buffers']??[];$views=$json['bufferViews']??[];$binary=$chunks[1]['data']??'';
    if(count($buffers)>1)rt_fail(422,'A self-contained GLB supports one binary buffer.');
    foreach($buffers as $buffer)if(!is_array($buffer)||!is_int($buffer['byteLength']??null)||$buffer['byteLength']<0||$buffer['byteLength']>strlen($binary))rt_fail(422,'GLB buffer length does not match its binary data.');
    foreach($views as $view) {
        if(!is_array($view)||($view['buffer']??null)!==0||!isset($buffers[0])||!is_int($view['byteOffset']??0)||($view['byteOffset']??0)<0||!is_int($view['byteLength']??null)||$view['byteLength']<1||($view['byteOffset']??0)+$view['byteLength']>$buffers[0]['byteLength'])rt_fail(422,'GLB buffer view is outside its embedded buffer.');
    }
    foreach(($json['images']??[]) as $image) {
        if(!is_array($image)||!in_array($image['mimeType']??null,['image/png','image/jpeg','image/webp'],true)||!is_int($image['bufferView']??null)||!isset($views[$image['bufferView']]))rt_fail(422,'Embedded GLB images must be raster PNG, JPEG or WebP buffer views.');
        $view=$views[$image['bufferView']];
        if($view['byteLength']>10*1024*1024)rt_fail(422,'An embedded GLB image exceeds the 10 MB image limit.');
        $raster=substr($binary,$view['byteOffset']??0,$view['byteLength']);$dimensions=@getimagesizefromstring($raster);
        if(!$dimensions||($dimensions['mime']??null)!==$image['mimeType']||$dimensions[0]>12000||$dimensions[1]>12000||$dimensions[0]*$dimensions[1]>24000000)rt_fail(422,'Embedded GLB images must contain valid bounded raster data matching their declared MIME type.');
    }
}
function rt_upload(): array {
    $user=rt_require_user();$file=$_FILES['file']??null;
    if(!is_array($file)||!isset($file['error'])||is_array($file['error']))rt_fail(422,'Choose a PNG, JPEG, WebP, or GLB file.');
    if($file['error']!==UPLOAD_ERR_OK)rt_fail(in_array($file['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?413:422,'Upload failed or exceeded the PHP upload size limit.');
    if(!is_uploaded_file($file['tmp_name'])||$file['size']<1||$file['size']>20*1024*1024)rt_fail(413,'Upload limit is 20 MB (10 MB for images).');
    $id=rt_id('asset');$path=rt_data_dir().'/uploads/';$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$image=null;
    $magic=file_get_contents($file['tmp_name'],false,null,0,4);
    if($magic==='glTF') { rt_validate_glb($file['tmp_name'],(int)$file['size']);$mime='model/gltf-binary';$extension='glb'; }
    elseif(in_array($mime,['image/png','image/jpeg','image/webp'],true)) {
        if($file['size']>10*1024*1024)rt_fail(413,'Images must be smaller than 10 MB.');
        $size=@getimagesize($file['tmp_name']);if(!$size||$size[0]>12000||$size[1]>12000||$size[0]*$size[1]>24000000)rt_fail(422,'Image dimensions exceed the 24 megapixel limit.');
        $image=@imagecreatefromstring(file_get_contents($file['tmp_name']));if(!$image)rt_fail(422,'Image cannot be decoded.');
        $extension=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$mime];
    }else rt_fail(422,'Unsupported upload. Only raster PNG/JPEG/WebP and binary GLB are accepted.');
    $filename=$id.'.'.$extension;$target=$path.$filename;
    try {
        if($image) { imagealphablending($image,false);imagesavealpha($image,true);$ok=match($mime){'image/png'=>imagepng($image,$target,6),'image/jpeg'=>imagejpeg($image,$target,90),'image/webp'=>imagewebp($image,$target,90)};imagedestroy($image);if(!$ok)throw new RuntimeException('Could not encode image.'); }
        elseif(!move_uploaded_file($file['tmp_name'],$target))throw new RuntimeException('Could not store uploaded file.');
        chmod($target,0660);
        rt_db()->prepare('INSERT INTO assets(id,owner_id,mime,filename,original_name,bytes,created_at) VALUES (?,?,?,?,?,?,?)')->execute([$id,$user['id'],$mime,$filename,mb_strcut(basename((string)$file['name']),0,180,'UTF-8'),filesize($target),rt_now()]);rt_audit('asset.upload',$id);
    }catch(Throwable $e){if(is_file($target))unlink($target);throw $e;}
    return ['url'=>rt_asset_url($id),'assetId'=>$id];
}
function rt_media(string $id): never {
    $user=rt_current_user();if(!rt_asset_accessible($id,$user))rt_fail(404,'Asset not found.');
    $q=rt_db()->prepare('SELECT * FROM assets WHERE id=?');$q->execute([$id]);$asset=$q->fetch();$path=rt_data_dir().'/uploads/'.$asset['filename'];if(!is_file($path))rt_fail(404,'Asset not found.');
    header('Content-Type: '.$asset['mime']);header('Content-Length: '.filesize($path));header('Content-Disposition: inline; filename="'.$asset['filename'].'"');header("Content-Security-Policy: default-src 'none'; sandbox");session_write_close();readfile($path);exit;
}
function rt_admin(): array {
    rt_require_admin();$db=rt_db();$stats=[];foreach(['users'=>'users','projects'=>'projects','devices'=>'catalog','assets'=>'assets'] as $key=>$table)$stats[$key]=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    $stats['unverified']=0;foreach(rt_catalog(null) as $d)if($d['verification']!=='verified')$stats['unverified']++;
    return ['stats'=>$stats,'users'=>array_map('rt_user_public',$db->query('SELECT * FROM users ORDER BY created_at')->fetchAll()),'audit'=>$db->query('SELECT id,actor_id AS actorId,action,target,created_at AS createdAt FROM audit ORDER BY id DESC LIMIT 100')->fetchAll()];
}
function rt_admin_role(string $id,array $body): array {
    $admin=rt_require_admin();$role=$body['role']??null;if(!in_array($role,['admin','user'],true))rt_fail(422,'Role must be admin or user.');
    return rt_transaction(function(PDO $db)use($id,$role,$admin){$q=$db->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);$row=$q->fetch();if(!$row)rt_fail(404,'User not found.');if($role==='user'&&($id===$admin['id']||($row['role']==='admin'&&(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<=1)))rt_fail(409,'You cannot demote yourself or the last administrator.');$db->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]);$row['role']=$role;rt_audit('admin.role.'.$role,$id);return ['user'=>rt_user_public($row)];});
}
function rt_admin_settings(array $body): array {
    rt_require_admin();
    $brand=array_key_exists('brand',$body)?rt_text($body['brand'],'Brand name',60,true):null;
    $google=null;
    if(array_key_exists('google_client_id',$body)){
        $google=rt_text($body['google_client_id'],'Google Client ID',255);
        if($google!==''&&!rt_google_valid_client_id($google))rt_fail(422,'Enter a Web application Client ID ending in .apps.googleusercontent.com, or leave it empty to disable Google sign-in.');
        if(getenv('ROUTETECH_GOOGLE_CLIENT_ID')||getenv('GOOGLE_CLIENT_ID'))rt_fail(409,'Google Client ID is managed by the server environment. Update it there.');
    }
    rt_transaction(function(PDO $db)use($brand,$google):void {
        if($brand!==null)$db->prepare("UPDATE settings SET value=? WHERE `key`='brand'")->execute([$brand]);
        if($google!==null){
            $sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'
                ? "INSERT INTO settings (`key`,value) VALUES ('google_client_id',?) ON CONFLICT(`key`) DO UPDATE SET value=excluded.value"
                : "INSERT INTO settings (`key`,value) VALUES ('google_client_id',?) ON DUPLICATE KEY UPDATE value=VALUES(value)";
            $db->prepare($sql)->execute([$google]);
        }
    });
    rt_audit('admin.settings');
    return ['settings'=>['brand'=>rt_db()->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn(),'googleClientId'=>rt_google_client_id(),'googleEnabled'=>rt_google_ready()]];
}
