<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$checks=0;
function test(bool $condition,string $name):void{global $checks;if(!$condition)throw new RuntimeException($name);$checks++;}
$catalog=rt_seed_catalog();$graph=rt_seed_templates()[0]['graph'];
$graph['budget']=['currency'=>'IDR','unitPrices'=>['device:generic-camera'=>1000000,'cable:HDMI:unknown'=>null],'labor'=>0,'taxRate'=>0];
$graph['packing']=['device:generic-camera'=>['packed'=>true,'case'=>'Case 01','weight'=>1.5,'notes'=>'User measured']];
$graph['rack']=['capacity'=>21,'assignments'=>[['deviceId'=>$graph['devices'][0]['id'],'startU'=>1,'units'=>2]]];
test(rt_validate_graph($graph,$catalog)===[],'Budget, packing and rack can be saved together');
foreach ([-1,'120',INF] as $invalid) {$bad=$graph;$bad['budget']['unitPrices']['device:generic-camera']=$invalid;test(count(rt_validate_graph($bad,$catalog))>0,'Invalid amount is rejected');}
$bad=$graph;$bad['budget']['taxRate']=101;test(count(rt_validate_graph($bad,$catalog))>0,'Excessive tax is rejected');
$bad=$graph;$bad['budget']['currency']='XXX';test(count(rt_validate_graph($bad,$catalog))>0,'Unknown currency is rejected');
$bad=$graph;$bad['rack']['assignments'][]=['deviceId'=>$graph['devices'][1]['id'],'startU'=>2,'units'=>1];test(count(rt_validate_graph($bad,$catalog))>0,'Rack overlap is rejected');
$bad=$graph;$bad['rack']['assignments'][0]['startU']=21;test(count(rt_validate_graph($bad,$catalog))>0,'Rack overflow is rejected');
$bad=$graph;$bad['rack']['assignments'][0]['deviceId']='missing';test(count(rt_validate_graph($bad,$catalog))>0,'Rack device must exist');
$bad=$graph;$bad['packing']['device:generic-camera']['weight']=-2;test(count(rt_validate_graph($bad,$catalog))>0,'Negative packing weight is rejected');
$bad=$graph;$bad['packing']['device:generic-camera']['packed']='yes';test(count(rt_validate_graph($bad,$catalog))>0,'Packing state must be boolean');
$body=$catalog[0];$body['image']='';$body['verification']='verified';foreach($body['ports'] as &$port)$port['verified']=true;unset($port);
$definition=rt_definition($body,['id'=>'test','role'=>'user'],'custom-test','test');
test($definition['verification']==='user','Ordinary user cannot certify a definition');
test(!in_array(true,array_column($definition['ports'],'verified'),true),'Ordinary user cannot certify port specifications');
$definition=rt_definition($body,['id'=>'test','role'=>'admin'],'custom-test',null);
test(!in_array(false,array_column($definition['ports'],'verified'),true),'Admin port verification is preserved');
test(!isset($catalog[0]['specs']['Unit Price USD']),'New catalog does not seed invented purchase prices');
echo "$checks planning validation checks passed.\n";
