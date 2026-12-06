<?php
declare(strict_types=1);

function rt_catalog_map(array $catalog): array
{
    $map=[];
    foreach($catalog as $definition) if(is_array($definition)&&isset($definition['id'])) $map[$definition['id']]=$definition;
    return $map;
}

/** Structural validation is separate from advisory technical compatibility. */
function rt_validate_graph(array $graph, array $catalog): array
{
    $errors=[];
    $isNumber=static fn($value):bool=>(is_int($value)||is_float($value))&&is_finite((float)$value);
    $validId=static fn($value):bool=>is_string($value)&&preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.:-]{0,127}$/D',$value)===1;
    $boundedText=static fn($value,int $max):bool=>is_string($value)&&strlen($value)<=$max;
    if(($graph['schemaVersion']??null)!==1)$errors[]='Unsupported graph schemaVersion; version 1 is required.';
    if(!isset($graph['devices'])||!is_array($graph['devices'])||!array_is_list($graph['devices']))$errors[]='Devices must be a list.';
    if(!isset($graph['cables'])||!is_array($graph['cables'])||!array_is_list($graph['cables']))$errors[]='Cables must be a list.';
    if(!$boundedText($graph['notes']??null,20000))$errors[]='Graph notes must be text, at most 20,000 bytes.';
    $room=$graph['room']??null;
    foreach(['width','depth','height'] as $axis)if(!is_array($room)||!$isNumber($room[$axis]??null)||$room[$axis]<=0||$room[$axis]>1000)$errors[]='Room '.$axis.' must be greater than 0 and at most 1,000 meters.';
    if($errors)return $errors;
    if(count($graph['devices'])>500)$errors[]='A project supports at most 500 device instances.';
    if(count($graph['cables'])>1500)$errors[]='A project supports at most 1,500 cables.';
    if($errors)return $errors;
    $definitions=rt_catalog_map($catalog);$instances=[];$seen=[];
    foreach($graph['devices'] as $index=>$device){
        $context='Device '.($index+1);
        if(!is_array($device)){$errors[]=$context.' must be an object.';continue;}
        $id=$device['id']??null;
        if(!$validId($id)){$errors[]=$context.' has an invalid ID.';continue;}
        if(isset($seen[$id]))$errors[]='Duplicate object ID: '.$id;
        $seen[$id]=true;$instances[$id]=$device;
        if(!is_string($device['definitionId']??null)||!isset($definitions[$device['definitionId']]))$errors[]=$context.' references a missing equipment definition.';
        if(!$boundedText($device['label']??null,200))$errors[]=$context.' label must be text, at most 200 bytes.';
        if(isset($device['notes'])&&!$boundedText($device['notes'],10000))$errors[]=$context.' notes must be text, at most 10,000 bytes.';
        foreach(['locked','hidden'] as $flag)if(isset($device[$flag])&&!is_bool($device[$flag]))$errors[]=$context.' '.$flag.' must be true or false.';
        foreach(['position'=>['x','y'],'transform'=>['x','y','z','rotation']] as $property=>$axes){
            foreach($axes as $axis)if(!is_array($device[$property]??null)||!$isNumber($device[$property][$axis]??null)||abs($device[$property][$axis])>100000)$errors[]=$context.' '.$property.'.'.$axis.' must be a finite coordinate within ±100,000.';
        }
    }
    foreach($graph['cables'] as $index=>$cable){
        $context='Cable '.($index+1);
        if(!is_array($cable)){$errors[]=$context.' must be an object.';continue;}
        $id=$cable['id']??null;
        if(!$validId($id)){$errors[]=$context.' has an invalid ID.';continue;}
        if(isset($seen[$id]))$errors[]='Duplicate object ID: '.$id;
        $seen[$id]=true;
        if(!$boundedText($cable['label']??null,200))$errors[]=$context.' label must be text, at most 200 bytes.';
        if(!$boundedText($cable['notes']??null,10000))$errors[]=$context.' notes must be text, at most 10,000 bytes.';
        if(!in_array($cable['type']??null,['HDMI','USB','XLR','Ethernet','TRS','Power','Custom'],true))$errors[]=$context.' has an unsupported cable type.';
        if(!array_key_exists('length',$cable)||($cable['length']!==null&&(!$isNumber($cable['length'])||$cable['length']<=0||$cable['length']>100000)))$errors[]=$context.' nominal length must be null or between 0 and 100,000 meters (exclusive of zero).';
        if(!is_string($cable['color']??null)||preg_match('/^#[0-9a-fA-F]{6}$/D',$cable['color'])!==1)$errors[]=$context.' color must use #RRGGBB notation.';
        foreach(['source','target'] as $end){
            $deviceId=$cable[$end.'DeviceId']??null;$portId=$cable[$end.'PortId']??null;
            if(!$validId($deviceId)||!isset($instances[$deviceId])){$errors[]=$context.' '.$end.' device does not exist.';continue;}
            $definitionId=$instances[$deviceId]['definitionId']??null;
            $definition=is_string($definitionId)?($definitions[$definitionId]??null):null;
            $ports=$definition['ports']??[];
            if(!$validId($portId)||!in_array($portId,array_column($ports,'id'),true))$errors[]=$context.' '.$end.' port does not exist on its device.';
        }
        if(($cable['sourceDeviceId']??null)===($cable['targetDeviceId']??null)&&($cable['sourcePortId']??null)===($cable['targetPortId']??null))$errors[]=$context.' cannot connect a port to itself.';
        if(isset($cable['waypoints'])){
            if(!is_array($cable['waypoints'])||!array_is_list($cable['waypoints'])||count($cable['waypoints'])>100)$errors[]=$context.' waypoints must be a list of at most 100 coordinates.';
            else foreach($cable['waypoints'] as $point)foreach(['x','y','z'] as $axis)if(!is_array($point)||!$isNumber($point[$axis]??null)||abs($point[$axis])>100000)$errors[]=$context.' has an invalid waypoint coordinate.';
        }
    }
    return array_values(array_unique(array_merge($errors, rt_validate_planning($graph, $instances))));
}

function rt_validate_planning(array $graph, array $instances): array
{
    $errors=[];
    $amount=static fn($v,$max=1000000000000)=>$v===null||((is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0&&$v<=$max);
    if(array_key_exists('budget',$graph)) {
        $b=$graph['budget'];
        if(!is_array($b)) $errors[]='Budget must be an object.';
        else {
            if(!in_array($b['currency']??null,['IDR','USD','EUR','SGD'],true))$errors[]='Unsupported budget currency.';
            if(!$amount($b['labor']??null)||!$amount($b['taxRate']??null,100))$errors[]='Budget labor and tax must be nonnegative numbers or null; tax cannot exceed 100%.';
            $prices=$b['unitPrices']??[];
            if(!is_array($prices)||count($prices)>2000)$errors[]='Budget supports at most 2,000 unit prices.';
            else foreach($prices as $key=>$value)if(!is_string($key)||strlen($key)>300||!$amount($value))$errors[]='Unit prices must be numeric amounts or null with valid item keys.';
        }
    }
    if(array_key_exists('packing',$graph)) {
        $packing=$graph['packing'];
        if(!is_array($packing)||count($packing)>2000)$errors[]='Packing must contain at most 2,000 entries.';
        else foreach($packing as $key=>$entry) {
            if(!is_string($key)||strlen($key)>300||!is_array($entry)){$errors[]='Invalid packing entry.';continue;}
            if(!is_bool($entry['packed']??null)||!$amount($entry['weight']??null,100000))$errors[]='Packing state must be boolean and weight must be a nonnegative number or null.';
            foreach(['case'=>180,'notes'=>1000] as $field=>$limit)if(!is_string($entry[$field]??null)||strlen($entry[$field])>$limit)$errors[]='Packing '.$field.' is invalid or too long.';
        }
    }
    if(array_key_exists('rack',$graph)) {
        $rack=$graph['rack'];
        if(!is_array($rack)||!is_int($rack['capacity']??null)||$rack['capacity']<1||$rack['capacity']>60)$errors[]='Rack capacity must be an integer from 1 to 60 U.';
        elseif(!is_array($rack['assignments']??null)||!array_is_list($rack['assignments'])||count($rack['assignments'])>500)$errors[]='Rack assignments must be a list of at most 500 devices.';
        else {
            $occupied=[];$assigned=[];
            foreach($rack['assignments'] as $item) {
                if(!is_array($item)||!is_string($item['deviceId']??null)||!isset($instances[$item['deviceId']])){$errors[]='Rack references a missing device.';continue;}
                if(isset($assigned[$item['deviceId']]))$errors[]='A device can only be installed in the rack once.';
                $assigned[$item['deviceId']]=true;
                if(!is_int($item['startU']??null)||!is_int($item['units']??null)||$item['startU']<1||$item['units']<1||$item['startU']+$item['units']-1>$rack['capacity']){$errors[]='Rack device height and position must fit inside the rack.';continue;}
                for($u=$item['startU'];$u<$item['startU']+$item['units'];$u++){
                    if(isset($occupied[$u]))$errors[]='Rack devices overlap at U'.$u.'.';
                    $occupied[$u]=true;
                }
            }
        }
    }
    return $errors;
}

function rt_connection_end(array $cable, string $end, array $graph, array $catalog): ?array
{
    $device=null;foreach($graph['devices']??[] as $candidate)if(($candidate['id']??null)===($cable[$end.'DeviceId']??null)){$device=$candidate;break;}
    if(!$device)return null;
    $definition=rt_catalog_map($catalog)[$device['definitionId']??'']??null;
    if(!$definition)return null;
    foreach($definition['ports']??[] as $port)if(($port['id']??null)===($cable[$end.'PortId']??null))return ['device'=>$device,'definition'=>$definition,'port'=>$port];
    return null;
}

function rt_validate_connection(array $cable, array $graph, array $catalog): array
{
    $source=rt_connection_end($cable,'source',$graph,$catalog);$target=rt_connection_end($cable,'target',$graph,$catalog);
    if(!$source||!$target)return ['status'=>'incompatible','reasons'=>['A referenced device or port is missing.']];
    $a=$source['port'];$b=$target['port'];$bad=[];$warnings=[];$unknown=[];
    $type=$cable['type']??'Custom';
    if(($cable['sourceDeviceId']??'')===($cable['targetDeviceId']??'')&&($cable['sourcePortId']??'')===($cable['targetPortId']??''))$bad[]='A port cannot connect to itself.';
    if(($a['direction']??'')==='in')$bad[]='The source port is input-only; choose an output or bidirectional source.';
    if(($b['direction']??'')==='out')$bad[]='The target port is output-only; choose an input or bidirectional target.';
    if(!empty($a['signal'])&&!empty($b['signal'])&&$a['signal']!==$b['signal'])$bad[]='The declared signals differ ('.$a['signal'].' → '.$b['signal'].'); an appropriate converter is required.';
    if(empty($a['signal'])||empty($b['signal']))$unknown[]='Signal support is not specified at both ends.';
    $ca=strtoupper(trim($a['connector']??''));$cb=strtoupper(trim($b['connector']??''));
    $family=static function(string $connector):string {
        if(str_starts_with($connector,'USB'))return 'USB';
        if(str_contains($connector,'HDMI'))return 'HDMI';
        if(str_starts_with($connector,'XLR'))return 'XLR';
        if(in_array($connector,['RJ45','8P8C','ETHERCON'],true))return 'Ethernet';
        if(str_starts_with($connector,'TRS')||str_starts_with($connector,'TS '))return 'TRS';
        return $connector;
    };
    $fa=$family($ca);$fb=$family($cb);
    if($ca===''||$cb===''||str_contains($ca,'UNKNOWN')||str_contains($cb,'UNKNOWN')||str_contains($ca,'UNSPECIFIED')||str_contains($cb,'UNSPECIFIED'))$unknown[]='Exact connector mating is unknown; inspect both cable ends.';
    elseif($fa!==$fb)$bad[]='Connector families do not match ('.$a['connector'].' → '.$b['connector'].'); add a suitable adapter/converter.';
    elseif($fa!=='USB'&&$fa!=='HDMI'&&$fa!=='Ethernet'&&$ca!==$cb)$bad[]='Connector sizes or pin counts differ; a suitable adapter is required.';
    if($type!=='Custom'&&$type!=='Power'&&($fa!==$type||$fb!==$type))$bad[]='The '.$type.' cable type does not match both declared port connectors.';
    if($type==='Power'&&(($a['signal']??'')!=='power'||($b['signal']??'')!=='power'))$bad[]='A power cable must connect declared power ports.';
    if($type==='Custom')$unknown[]='Custom cable capabilities are not specified.';
    if($fa==='USB'&&$fb==='USB'){
        $ra=$a['role']??null;$rb=$b['role']??null;
        if(in_array($ra,['host','device'],true)&&$ra===$rb)$bad[]='USB '.$ra.'-to-'.$rb.' topology is not a normal peripheral connection; a specific supported bridge/mode is required.';
        elseif(!in_array($ra,['host','device'],true)||!in_array($rb,['host','device'],true))$unknown[]='USB host/device roles are unknown at one or both ends.';
        if(($a['signal']??'')==='video'||($b['signal']??'')==='video')$unknown[]='USB-C connector shape does not establish video Alternate Mode support.';
    }
    $pa=trim((string)($a['protocol']??''));$pb=trim((string)($b['protocol']??''));
    if($pa===''||$pb==='')$unknown[]='Protocol, format and bandwidth support are not fully specified.';
    elseif(strcasecmp($pa,$pb)!==0)$warnings[]='Declared protocols differ ('.$pa.' / '.$pb.'); verify compatible negotiation or conversion.';
    // Optional catalog capability keys are explicit, user-entered values. Never
    // derive limits from marketing names such as "4K" or connector shape.
    $sourceSpecs=$source['definition']['specs']??[];$targetSpecs=$target['definition']['specs']??[];
    foreach([['outputRefreshHz','maxInputRefreshHz','refresh rate','Hz'],['outputBandwidthGbps','maxInputBandwidthGbps','bandwidth','Gbps']] as [$outputKey,$inputKey,$label,$unit]){
        if(!isset($sourceSpecs[$outputKey])&&!isset($targetSpecs[$inputKey]))continue;
        if(isset($sourceSpecs[$outputKey],$targetSpecs[$inputKey])&&is_numeric($sourceSpecs[$outputKey])&&is_numeric($targetSpecs[$inputKey])){
            if((float)$sourceSpecs[$outputKey]>(float)$targetSpecs[$inputKey])$bad[]='Declared output '.$label.' ('.$sourceSpecs[$outputKey].' '.$unit.') exceeds the input limit ('.$targetSpecs[$inputKey].' '.$unit.').';
        }else $unknown[]='Output '.$label.' and maximum input '.$label.' are not both numeric and specified.';
    }
    if(isset($sourceSpecs['outputResolution'])||isset($targetSpecs['maxInputResolution'])){
        if(preg_match('/^(\d+)\s*[x×]\s*(\d+)$/u',trim($sourceSpecs['outputResolution']??''),$outSize)&&preg_match('/^(\d+)\s*[x×]\s*(\d+)$/u',trim($targetSpecs['maxInputResolution']??''),$inSize)){
            if((int)$outSize[1]>(int)$inSize[1]||(int)$outSize[2]>(int)$inSize[2])$bad[]='Declared output resolution exceeds the maximum input resolution; adjust the format or add compatible conversion.';
        }else $unknown[]='Resolution comparison requires explicit outputResolution and maxInputResolution as width x height pixels.';
    }
    foreach([$source,$target] as $endpoint){
        if(($endpoint['definition']['verification']??'unknown')!=='verified'&&($endpoint['port']['verified']??false)!==true)$unknown[]=$endpoint['device']['label'].': port capabilities are user-supplied or unverified.';
        $specs=$endpoint['definition']['specs']??[];
        if(isset($specs['maxCableLength'])&&is_numeric($specs['maxCableLength'])&&is_numeric($cable['length']??null)&&(float)$cable['length']>(float)$specs['maxCableLength'])$warnings[]='Nominal cable length exceeds '.$endpoint['device']['label'].' declared maximum of '.$specs['maxCableLength'].' m.';
        if(isset($specs['PoE'])&&stripos((string)$specs['PoE'],'unknown')!==false)$unknown[]='PoE compatibility, sourcing and power budget are unknown; Ethernet mating does not verify power support.';
        if(in_array(strtolower(trim((string)($specs['powerRequired']??''))),['yes','true','required'],true)){
            $powerPorts=array_column(array_filter($endpoint['definition']['ports']??[],static fn($port)=>($port['signal']??'')==='power'&&($port['direction']??'')!=='out'),'id');
            $assigned=false;
            foreach(array_merge($graph['cables']??[],[$cable]) as $link)foreach(['source','target'] as $end)if(($link[$end.'DeviceId']??null)===$endpoint['device']['id']&&in_array($link[$end.'PortId']??null,$powerPorts,true))$assigned=true;
            if(!$assigned)$warnings[]=$endpoint['device']['label'].': external power is declared required, but no power input has an assigned cable.';
        }
    }
    if(($cable['length']??null)===null)$unknown[]='Nominal cable length is not specified; distance-dependent capability cannot be checked.';
    if(($a['signal']??'')==='power'||($b['signal']??'')==='power'){
        $sa=$source['definition']['specs']??[];$sb=$target['definition']['specs']??[];
        if(isset($sa['voltage'],$sb['voltage'])&&is_numeric($sa['voltage'])&&is_numeric($sb['voltage'])){
            if((float)$sa['voltage']!==(float)$sb['voltage'])$bad[]='Declared supply voltage ('.$sa['voltage'].' V) differs from the input requirement ('.$sb['voltage'].' V).';
        }else $unknown[]='Supply voltage and input voltage are not both specified.';
        if(isset($sa['currentMax'],$sb['currentRequired'])&&is_numeric($sa['currentMax'])&&is_numeric($sb['currentRequired'])){
            if((float)$sa['currentMax']<(float)$sb['currentRequired'])$bad[]='Declared supply current capacity is below the device requirement.';
        }else $unknown[]='Supply current capacity and device current requirement are not both specified.';
        if(!empty($sa['polarity'])&&!empty($sb['polarity'])){
            if(strcasecmp(trim($sa['polarity']),trim($sb['polarity']))!==0)$bad[]='Declared DC polarities differ.';
        }else $unknown[]='Polarity and connector dimensions require verification.';
        $warnings[]='Power planning requires electrical review; this tool does not certify installation safety.';
    }
    foreach($graph['cables']??[] as $other){
        if(($other['id']??'')===($cable['id']??''))continue;
        foreach(['source','target'] as $end)foreach(['source','target'] as $otherEnd){
            if(($cable[$end.'DeviceId']??null)===($other[$otherEnd.'DeviceId']??null)&&($cable[$end.'PortId']??null)===($other[$otherEnd.'PortId']??null))$warnings[]='A port is already assigned to another cable; add an explicit splitter/hub if needed.';
        }
    }
    $reasons=array_values(array_unique(array_merge($bad,$warnings,$unknown)));
    return ['status'=>$bad?'incompatible':($warnings?'warning':($unknown?'unknown':'valid')),
        'reasons'=>$reasons?:['Declared connector, signal, direction and protocol are consistent. This is a planning check, not a physical equipment test.']];
}

/** Quantities derive only from actual graph instances, never a template estimate. */
function rt_bom(array $graph, array $catalog): array
{
    $definitions=rt_catalog_map($catalog);$rows=[];
    foreach($graph['devices']??[] as $device){
        $definition=$definitions[$device['definitionId']]??null;$id=$device['definitionId'];
        if(!isset($rows['device:'.$id])){
            $specs=[];foreach($definition['specs']??[] as $key=>$value)$specs[]=$key.': '.$value;
            $rows['device:'.$id]=['id'=>$id,'type'=>'device','name'=>$definition['name']??'Missing definition','brand'=>$definition['brand']??'',
                'model'=>$definition['model']??'','category'=>$definition['category']??'Unknown','quantity'=>0,'qty'=>0,'unit'=>'pcs',
                'specification'=>implode('; ',$specs),'verification'=>$definition['verification']??'unknown','notes'=>'','instances'=>[],'length'=>null,'location'=>''];
        }
        $row=&$rows['device:'.$id];$row['quantity']++;$row['qty']++;$row['instances'][]=$device['id'];
        if(!empty($device['notes'])&&!str_contains($row['notes'],$device['notes']))$row['notes'].=($row['notes']?'; ':'').$device['notes'];
        $row['location'].=($row['location']?'; ':'').($device['label']??$device['id']);unset($row);
    }
    foreach($graph['cables']??[] as $cable){
        $length=$cable['length']??null;$type=$cable['type']??'Custom';$id='cable:'.$type.':'.($length===null?'unknown':(string)(float)$length);
        if(!isset($rows[$id]))$rows[$id]=['id'=>$id,'type'=>'cable','name'=>$type.' Cable'.($length!==null?' · '.$length.' m':''),'brand'=>'','model'=>'','category'=>'Cables & Connectors','quantity'=>0,'qty'=>0,'unit'=>'pcs',
            'specification'=>$length===null?'Nominal length unknown':'Nominal length: '.$length.' m','verification'=>'unknown','notes'=>'','instances'=>[],'length'=>$length,'location'=>''];
        $rows[$id]['quantity']++;$rows[$id]['qty']++;$rows[$id]['instances'][]=$cable['id'];
        if(!empty($cable['notes'])&&!str_contains($rows[$id]['notes'],$cable['notes']))$rows[$id]['notes'].=($rows[$id]['notes']?'; ':'').$cable['notes'];
    }
    return array_values($rows);
}
