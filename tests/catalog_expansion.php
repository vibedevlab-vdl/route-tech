<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/app/bootstrap.php';
$checks = 0;
function expansionCheck(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++; echo "PASS $label\n";
}
$expected = [
    'pc-mini'=>12,'pc-office'=>14,'pc-creator'=>22,'pc-streaming'=>26,'pc-multidisplay'=>24,'pc-rack'=>28,
    'switch-24'=>27,'switch-48'=>51,'usb-hub-16'=>18,'dock-20'=>20,'mixer-16'=>25,'stage-box-32'=>51,
    'hdmi-matrix-8'=>19,'sdi-router-16'=>34,'capture-multi'=>10,'hdmi-distributor-8'=>10,'rack-pdu-12'=>14,'audio-interface-8'=>22,
];
$added = rt_seed_catalog_expansion(); $catalog = rt_seed_catalog();
expansionCheck(count($added) === 18 && count($catalog) === 86, '86 seed definitions include exactly 18 new profiles');
foreach ($added as $d) {
    expansionCheck(count($d['ports']) === $expected[substr($d['id'],9)], $d['id'] . ' has its declared connector count');
    $normalized = rt_definition($d, ['id'=>'test','role'=>'admin'], $d['id'], null);
    expansionCheck(count($normalized['ports']) === count($d['ports']), $d['id'] . ' satisfies the catalog editing contract');
    expansionCheck($d['brand']==='Generic' && $d['verification']==='unknown' && $d['ownerId']===null && count(array_filter($d['ports'],fn($p)=>$p['verified']!==false||$p['protocol']!==null))===0, $d['id'].' retains unknown capabilities');
    $image = getimagesize(dirname(__DIR__).'/'.$d['image']);
    expansionCheck($image && $image[0]>0 && $image[1]>0, $d['id'].' has a decodable local image');
}
// Exercise distant/high-numbered ports, source/sink direction and USB topology.
$devices = array_map(fn($d)=>['id'=>$d['id'],'definitionId'=>$d['id'],'label'=>$d['name']], $added);
$graph=['devices'=>$devices,'cables'=>[]];
$links=[
    ['pc-rack','usb-a-12','usb-hub-16','usb-b-upstream','USB'],
    ['pc-streaming','hdmi-out-02','hdmi-matrix-8','hdmi-in-08','HDMI'],
    ['pc-rack','lan-04','switch-48','lan-48','Ethernet'],
    ['rack-pdu-12','ac-out-12','pc-rack','power-in','Power'],
    ['stage-box-32','xlr-out-16','mixer-16','xlr-in-16','XLR'],
    ['sdi-router-16','sdi-out-16','capture-multi','sdi-in-04','Custom'],
];
foreach($links as [$a,$ap,$b,$bp,$type]) {
    $c=['id'=>'test','sourceDeviceId'=>'planning-'.$a,'sourcePortId'=>$ap,'targetDeviceId'=>'planning-'.$b,'targetPortId'=>$bp,'type'=>$type,'length'=>null];
    $result=rt_validate_connection($c,$graph,$catalog);
    expansionCheck($result['status']===($type==='Power'?'warning':'unknown'), "$a:$ap → $b:$bp keeps the appropriate unverified $type status");
}
$c=['id'=>'invalid','sourceDeviceId'=>'planning-pc-rack','sourcePortId'=>'usb-a-12','targetDeviceId'=>'planning-pc-office','targetPortId'=>'usb-a-01','type'=>'USB'];
expansionCheck(rt_validate_connection($c,$graph,$catalog)['status']==='incompatible','PC USB host-to-host connections remain rejected');

$work=sys_get_temp_dir().'/rt-catalog-test-'.bin2hex(random_bytes(6));mkdir($work,0700);
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
function exerciseExpansion(PDO $db,string $driver,string $dsn,string $username,string $password,string $work): void {
    global $added,$catalog,$options;
    $count=fn()=>(int)$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn();
    $marker=fn()=>$db->query("SELECT value FROM settings WHERE `key`='".RT_CATALOG_EXPANSION_VERSION."'")->fetchColumn();
    $snapshot=fn()=>$db->query('SELECT * FROM catalog ORDER BY id')->fetchAll();
    rt_migrate_catalog_expansion($db);
    expansionCheck($count()===86&&$marker()!==false,"$driver fresh seed migration keeps 86 items");
    // Recreate an older catalog with an admin edit, a deletion and a colliding new ID.
    $clear=function()use($db,$added){foreach($added as $d)$db->prepare('DELETE FROM catalog WHERE id=?')->execute([$d['id']]);$db->prepare('DELETE FROM settings WHERE `key`=?')->execute([RT_CATALOG_EXPANSION_VERSION]);};
    $clear();
    $edited=$catalog[0];$edited['name']='Administrator custom name';
    $db->prepare('UPDATE catalog SET definition=? WHERE id=?')->execute([rt_json_encode($edited),$edited['id']]);
    $db->prepare('DELETE FROM catalog WHERE id=?')->execute([$catalog[1]['id']]);
    $collision=$added[0];$collision['name']='Existing custom PC';
    $db->prepare('INSERT INTO catalog (id,owner_id,definition,created_at,updated_at) VALUES (?,NULL,?,?,?)')->execute([$collision['id'],rt_json_encode($collision),'old','old']);
    $before=$snapshot();rt_migrate_catalog_expansion($db);$after=array_column($snapshot(),null,'id');
    expansionCheck($count()===85&&$marker()!==false,"$driver legacy installation gets only missing new profiles");
    expansionCheck(array_reduce($before,fn($ok,$row)=>$ok&&$row===$after[$row['id']],true),"$driver preserves all preexisting catalog rows byte for byte");
    expansionCheck(!isset($after[$catalog[1]['id']]),"$driver preserves an earlier seed deletion");
    $db->prepare('DELETE FROM catalog WHERE id=?')->execute([$added[1]['id']]);$before=$snapshot();
    rt_migrate_catalog_expansion($db);expansionCheck($snapshot()===$before,"$driver repeat migration preserves later deletion and admin edit");
    // A failed last insert must not leave partial data or a completed marker.
    $clear();$before=$snapshot();$last=$added[count($added)-1]['id'];
    if($driver==='mysql')$db->exec("CREATE TRIGGER reject_expansion BEFORE INSERT ON catalog FOR EACH ROW BEGIN IF NEW.id='$last' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Injected migration failure'; END IF; END");
    else $db->exec("CREATE TRIGGER reject_expansion BEFORE INSERT ON catalog WHEN NEW.id='$last' BEGIN SELECT RAISE(ABORT,'Injected migration failure'); END");
    $failed=false;try{rt_migrate_catalog_expansion($db);}catch(PDOException $e){$failed=str_contains($e->getMessage(),'Injected migration failure');}
    expansionCheck($failed&&$snapshot()===$before&&$marker()===false,"$driver failure rolls back all inserts and the marker");
    $db->exec('DROP TRIGGER reject_expansion');rt_migrate_catalog_expansion($db);
    expansionCheck($count()===85&&$marker()!==false,"$driver failed batch can be retried successfully");
    // Four separate PHP processes contend for the same migration.
    $clear();$workers=[];
    for($i=0;$i<4;$i++){
        $code='require '.var_export(dirname(__DIR__).'/app/bootstrap.php',true).'; $db=new PDO('.var_export($dsn,true).','.var_export($username,true).','.var_export($password,true).','.var_export($options,true).'); '.($driver==='sqlite'?"\$db->exec('PRAGMA busy_timeout=5000'); ":'').'rt_migrate_catalog_expansion($db);';
        $process=proc_open([PHP_BINARY,'-n','-r',$code],[['pipe','r'],['file',"$work/$driver-$i.log",'w'],['file',"$work/$driver-$i.log",'a']],$pipes);fclose($pipes[0]);$workers[]=$process;
    }
    foreach($workers as $worker)expansionCheck(proc_close($worker)===0,"$driver concurrent migration worker succeeds");
    expansionCheck($count()===85&&$marker()!==false,"$driver concurrent requests add each definition once");
}
$mysql=null;$dbName=null;
try {
    $dsn='sqlite:'.$work.'/catalog.sqlite';$sqlite=new PDO($dsn,null,null,$options);
    $sqlite->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; CREATE TABLE catalog (id TEXT PRIMARY KEY,owner_id TEXT,definition TEXT NOT NULL,created_at TEXT NOT NULL,updated_at TEXT NOT NULL); CREATE TABLE settings (`key` TEXT PRIMARY KEY,value TEXT NOT NULL)');
    $insert=$sqlite->prepare('INSERT INTO catalog VALUES (?,NULL,?,?,?)');foreach($catalog as $d)$insert->execute([$d['id'],rt_json_encode($d),'old','old']);
    exerciseExpansion($sqlite,'sqlite',$dsn,'','',$work);$sqlite=null;
    $my=rt_config()['mysql'];$serverDsn=!empty($my['socket'])?"mysql:unix_socket={$my['socket']};charset=utf8mb4":"mysql:host={$my['host']};port={$my['port']};charset=utf8mb4";
    $mysql=new PDO($serverDsn,$my['username'],$my['password'],$options);$dbName='rt_test_catalog_'.bin2hex(random_bytes(6));
    $mysql->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4");$mysql->exec("USE `$dbName`");rt_init_mysql($mysql);
    exerciseExpansion($mysql,'mysql',$serverDsn.';dbname='.$dbName,$my['username'],$my['password'],$work);
}finally{
    if($mysql&&$dbName)$mysql->exec("DROP DATABASE `$dbName`");
    foreach(glob($work.'/*') as $file)unlink($file);rmdir($work);
}
echo "$checks catalog expansion checks passed.\n";
