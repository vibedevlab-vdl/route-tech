<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/app/bootstrap.php';
try {
    $db=rt_db();
    $driver=$db->getAttribute(PDO::ATTR_DRIVER_NAME);
    echo "RouteTech database ready: ".$driver.($driver==='mysql'?' / '.rt_config()['mysql']['database']:' / '.rt_data_dir().'/routetech.sqlite')."\n";
    echo "Catalog: ".$db->query('SELECT COUNT(*) FROM catalog')->fetchColumn()." devices; templates: ".$db->query('SELECT COUNT(*) FROM templates')->fetchColumn().".\n";
    echo "No credentials are created. The first account registered in the browser becomes administrator.\n";
    echo "PHP/Apache must have write permission to the data directory, its SQLite files, sessions, and uploads.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
