<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/app/bootstrap.php';
$checks = 0;
function verify(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
    echo "PASS $label\n";
}
// Never run a destructive or fixed-database schema against any connection.
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
verify(!preg_match('/^\s*(DROP\s|USE\s|CREATE DATABASE)/mi', $schema), 'schema is non-destructive and respects the selected database');
$my = rt_config()['mysql'];
$dsn = !empty($my['socket']) ? "mysql:unix_socket={$my['socket']};charset=utf8mb4" : "mysql:host={$my['host']};port={$my['port']};charset=utf8mb4";
$db = new PDO($dsn, $my['username'], $my['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name = 'rt_test_' . bin2hex(random_bytes(6));
$db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
$workerDir=sys_get_temp_dir().'/rt-mysql-workers-'.bin2hex(random_bytes(6));mkdir($workerDir,0700);
try {
    $db->exec("USE `$name`");
    rt_init_mysql($db);
    $count = (int)$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn();
    verify($count === count(rt_seed_catalog()), 'new isolated database receives catalog seeds');
    $definition = rt_seed_catalog()[0];
    $definition['name'] = 'Administrator edit that must persist';
    $db->prepare('UPDATE catalog SET definition=? WHERE id=?')->execute([rt_json_encode($definition), $definition['id']]);
    $db->exec("UPDATE settings SET value='Custom studio' WHERE `key`='brand'");
    rt_init_mysql($db);
    $saved = $db->prepare('SELECT definition FROM catalog WHERE id=?');
    $saved->execute([$definition['id']]);
    verify(json_decode($saved->fetchColumn(), true)['name'] === $definition['name'], 'repeated initialization preserves administrator catalog changes');
    verify($db->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn() === 'Custom studio', 'brand survives initialization');
    $db->prepare('DELETE FROM catalog WHERE id=?')->execute([$definition['id']]);
    rt_init_mysql($db);
    verify((int)$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn() === $count-1, 'removed seed is not silently recreated');
    $db->exec($schema);
    verify((int)$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn() === $count-1, 'schema rerun preserves catalog rows');
    verify($db->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn() === 'Custom studio', 'schema rerun preserves brand');
    // Reproduce an older installation without any Google schema. Only this
    // random, isolated database is changed; populated project data stays intact.
    $db->exec('DROP TABLE google_identities');
    $db->exec('ALTER TABLE users DROP COLUMN google_id');
    rt_init_mysql($db);
    verify((int)$db->query('SELECT COUNT(*) FROM google_identities')->fetchColumn()===0,'legacy MySQL installation receives the verified identity table');
    verify((int)$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn()===$count-1&&$db->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn()==='Custom studio','Google schema upgrade preserves existing catalog and settings');
    $workers=[];
    for($i=0;$i<4;$i++) {
        $code='require '.var_export(dirname(__DIR__).'/app/bootstrap.php',true).'; rt_db(); rt_session_start(); '
            .'$result=rt_register(["name"=>"Concurrent worker","email"=>"worker'.$i.'@example.test","password"=>"concurrent-password-123"]); '
            .'rt_auth_failed("concurrent@example.test"); rt_auth_failed("concurrent@example.test"); echo $result["user"]["role"];';
        $worker=proc_open([PHP_BINARY,'-n','-r',$code],[['pipe','r'],['file',"$workerDir/worker-$i.log",'a'],['file',"$workerDir/worker-$i.log",'a']],$pipes,null,array_merge(getenv(),['ROUTETECH_DB_DRIVER'=>'mysql','ROUTETECH_DB_NAME'=>$name,'ROUTETECH_DATA_DIR'=>$workerDir]));
        fclose($pipes[0]);$workers[]=$worker;
    }
    foreach($workers as $worker)verify(proc_close($worker)===0,'concurrent registration and throttle worker completes');
    verify((int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()===1,'concurrent first registrations allocate exactly one administrator');
    $attempts=$db->prepare('SELECT attempts FROM login_attempts WHERE bucket=?');$attempts->execute([hash('sha256','email|concurrent@example.test')]);
    verify((int)$attempts->fetchColumn()===8,'concurrent failed logins do not lose rate-limit increments');
} finally {
    $db->exec("DROP DATABASE `$name`"); // Only this test's randomly named database.
    $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($workerDir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($files as $file)$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());rmdir($workerDir);
}
$dir = sys_get_temp_dir() . '/rt-db-offline-' . bin2hex(random_bytes(6));
$code = 'require ' . var_export(dirname(__DIR__) . '/app/bootstrap.php', true) . '; try { rt_db(); exit(2); } catch (RuntimeException $e) { exit(0); }';
$process = proc_open([PHP_BINARY, '-n', '-r', $code], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, null, array_merge(getenv(), [
    'ROUTETECH_DB_DRIVER'=>'mysql','ROUTETECH_DB_HOST'=>'127.0.0.1','ROUTETECH_DB_PORT'=>'1','ROUTETECH_DB_SOCKET'=>'/nonexistent/route-tech.sock','ROUTETECH_DATA_DIR'=>$dir,
]));
foreach ($pipes as $pipe) fclose($pipe);
verify(proc_close($process) === 0, 'offline MySQL fails closed');
verify(!file_exists($dir . '/routetech.sqlite'), 'offline MySQL never switches to an unrelated SQLite database');
echo "$checks MySQL persistence checks passed.\n";
