<?php
declare(strict_types=1);
// Run: /Applications/XAMPP/xamppfiles/bin/php -n tests/domain.php
$failures = []; $checks = 0;
function check(bool $condition, string $message): void {
    global $checks, $failures; $checks++; if (!$condition) $failures[] = $message;
}
foreach (['domain', 'seeds'] as $module) {
    if (!is_file(__DIR__ . '/../app/' . $module . '.php')) { fwrite(STDERR, "FAIL: $module implementation is missing\n"); exit(1); }
    require_once __DIR__ . '/../app/' . $module . '.php';
}
$catalog = rt_seed_catalog(); $templates = rt_seed_templates();
check(count($catalog) >= 30, 'Catalog covers equipment and micro accessories');
check(count($templates) === 5, 'Five requested demos available');
check(count(array_unique(array_column($catalog, 'id'))) === count($catalog), 'Definition IDs are unique');
foreach ($catalog as $definition) {
    check($definition['verification'] === 'unknown', 'Generic seed never pretends to be verified: ' . $definition['id']);
    check(str_contains(strtolower($definition['description']), 'generic'), 'Generic geometry/specification disclosure: ' . $definition['id']);
}
foreach ($templates as $template) {
    check(rt_validate_graph($template['graph'], $catalog) === [], 'Template resolves all devices and ports: ' . $template['id']);
    check(count($template['graph']['cables']) > 0, 'Template has editable real connections');
    foreach ($template['graph']['cables'] as $cable) check(rt_validate_connection($cable, $template['graph'], $catalog)['status'] !== 'incompatible', 'Template has coherent declared topology: ' . $cable['id']);
}
$graph = $templates[0]['graph'];
$bad = $graph; $bad['devices'][0]['definitionId'] = 'does-not-exist';
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Missing definition is rejected');
$bad = $graph; $bad['devices'][0]['definitionId'] = [];
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Malformed definition reference returns validation errors without crashing');
$bad = $graph; $bad['devices'][] = $bad['devices'][0];
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Duplicate device ID is rejected');
$bad = $graph; $bad['cables'][0]['sourcePortId'] = 'missing';
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Missing port is rejected');
$bad = $graph; $bad['cables'][0]['targetDeviceId'] = 'missing';
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Dangling cable is rejected');
$bad = $graph; $bad['devices'][0]['transform']['x'] = INF;
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Non-finite coordinates are rejected');
$bad = $graph; $bad['room']['width'] = -1;
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Negative room size is rejected');
$bad = $graph; $bad['cables'][0]['length'] = -3;
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Negative cable length is rejected');
$bad = $graph; $bad['devices'] = array_fill(0, 501, $graph['devices'][0]);
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Device resource limit enforced');
$bad = $graph; $bad['cables'][0]['color'] = 'url(javascript:alert(1))';
check(count(rt_validate_graph($bad, $catalog)) > 0, 'Cable color cannot inject SVG/CSS');
check(rt_validate_connection($graph['cables'][0], $graph, $catalog)['status'] === 'unknown', 'Plausible generic link remains unverified');

$fixtureCatalog = [
 ['id'=>'source','name'=>'Source','brand'=>'','model'=>'','category'=>'Video','verification'=>'verified','ports'=>[['id'=>'out','label'=>'OUT','connector'=>'HDMI','direction'=>'out','signal'=>'video','protocol'=>'HDMI','verified'=>true]],'specs'=>[]],
 ['id'=>'sink','name'=>'Sink','brand'=>'','model'=>'','category'=>'Video','verification'=>'verified','ports'=>[['id'=>'in','label'=>'IN','connector'=>'HDMI','direction'=>'in','signal'=>'video','protocol'=>'HDMI','verified'=>true]],'specs'=>[]],
];
$fixture = ['devices'=>[['id'=>'a','definitionId'=>'source','label'=>'A'],['id'=>'b','definitionId'=>'sink','label'=>'B']], 'cables'=>[]];
$link = ['id'=>'c','label'=>'Test','sourceDeviceId'=>'a','sourcePortId'=>'out','targetDeviceId'=>'b','targetPortId'=>'in','type'=>'HDMI','length'=>2,'notes'=>'','color'=>'#22d3ee'];
check(rt_validate_connection($link, $fixture, $fixtureCatalog)['status'] === 'valid', 'Verified declared HDMI I/O validates');
$limited=$fixtureCatalog;$limited[0]['specs']=['outputResolution'=>'3840x2160','outputRefreshHz'=>'60','outputBandwidthGbps'=>'12'];
$limited[1]['specs']=['maxInputResolution'=>'1920x1080','maxInputRefreshHz'=>'30','maxInputBandwidthGbps'=>'6'];
$capacity=rt_validate_connection($link,$fixture,$limited);
check($capacity['status']==='incompatible'&&count($capacity['reasons'])>=3,'Declared resolution, refresh and bandwidth limits are enforced when supplied');
$powerMissing=$fixtureCatalog;$powerMissing[0]['specs']['powerRequired']='yes';$powerMissing[0]['ports'][]=['id'=>'power','label'=>'DC IN','connector'=>'DC barrel','direction'=>'in','signal'=>'power'];
check(rt_validate_connection($link,$fixture,$powerMissing)['status']==='warning','Known external power requirement without assigned supply is reported');
$wrong = $fixtureCatalog; $wrong[1]['ports'][0]['direction'] = 'out';
check(rt_validate_connection($link, $fixture, $wrong)['status'] === 'incompatible', 'Output-to-output rejected');
$wrong = $fixtureCatalog; $wrong[1]['ports'][0]['connector'] = 'USB-C';
check(rt_validate_connection($link, $fixture, $wrong)['status'] === 'incompatible', 'HDMI cannot directly terminate in USB-C');
$usb = $fixtureCatalog; foreach ($usb as &$definition) { $definition['ports'][0] = ['id'=>$definition['id']==='source'?'out':'in','label'=>'USB','connector'=>'USB-C','direction'=>'bidirectional','signal'=>'data','protocol'=>'USB','role'=>'host','verified'=>true]; } unset($definition);
$usbLink = $link; $usbLink['type']='USB';
check(rt_validate_connection($usbLink, $fixture, $usb)['status'] === 'incompatible', 'USB host-to-host rejected');
$usb[1]['ports'][0]['role']='device';
check(rt_validate_connection($usbLink, $fixture, $usb)['status'] === 'valid', 'USB host-device topology allowed');
$power = $usb; foreach ($power as &$definition) { $definition['ports'][0]['connector']='DC barrel'; $definition['ports'][0]['signal']='power'; $definition['ports'][0]['protocol']='DC'; } unset($definition);
$power[0]['ports'][0]['direction']='out'; $power[1]['ports'][0]['direction']='in';
$power[0]['specs']['voltage']='12'; $power[1]['specs']['voltage']='5';
$powerLink=$link; $powerLink['type']='Power';
check(rt_validate_connection($powerLink, $fixture, $power)['status']==='incompatible', 'Declared conflicting DC voltage rejected');
$power[0]['specs']=['voltage'=>'5','currentMax'=>'1','polarity'=>'center-positive'];
$power[1]['specs']=['voltage'=>'5','currentRequired'=>'2','polarity'=>'center-negative'];
$electrical=rt_validate_connection($powerLink,$fixture,$power);
check($electrical['status']==='incompatible'&&count($electrical['reasons'])>=2,'Declared current and polarity conflicts are rejected');

$fixture['devices'][]=['id'=>'a2','definitionId'=>'source','label'=>'A2'];
$fixture['cables']=[$link, array_merge($link,['id'=>'c2'])];
$bom=rt_bom($fixture,$fixtureCatalog);
check(count($bom)===3,'BOM aggregates duplicate definitions and identical nominal cable lengths');
$sourceRows=array_values(array_filter($bom,fn($row)=>$row['id']==='source'));
check($sourceRows[0]['quantity']===2,'BOM counts actual repeated instances');
$cableRows=array_values(array_filter($bom,fn($row)=>$row['type']==='cable'));
check($cableRows[0]['quantity']===2,'BOM counts actual cables');
$fixture['cables']=[];
check(count(rt_bom($fixture,$fixtureCatalog))===2,'Deleting cables removes them from BOM');
if ($failures) { fwrite(STDERR, implode("\n", array_map(fn($s)=>'FAIL: '.$s,$failures))."\n"); exit(1); }
echo "PASS: $checks domain checks\n";
