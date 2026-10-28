<?php
declare(strict_types=1);

function rt_export_rows(string $type, array $project, array $catalog): array
{
    $graph=$project['graph'];
    if($type==='bom')return array_map(static function(array $row):array{
        return ['id'=>$row['id'],'item'=>$row['name'],'brand'=>$row['brand'],'model'=>$row['model'],'category'=>$row['category'],
            'quantity'=>$row['quantity'],'unit'=>$row['unit'],'specification'=>$row['specification'],'location'=>$row['location'],
            'verification'=>$row['verification'],'instance_ids'=>implode(', ',$row['instances']),'notes'=>$row['notes']];
    },rt_bom($graph,$catalog));
    $rows=[];
    foreach($graph['cables'] as $cable){
        $source=rt_connection_end($cable,'source',$graph,$catalog);$target=rt_connection_end($cable,'target',$graph,$catalog);
        $validation=rt_validate_connection($cable,$graph,$catalog);
        $rows[]=['cable_id'=>$cable['id'],'label'=>$cable['label'],'cable_type'=>$cable['type'],'length_m'=>$cable['length']??'',
            'source_device'=>$source['device']['label']??$cable['sourceDeviceId'],'source_device_id'=>$cable['sourceDeviceId'],
            'source_port'=>$source['port']['label']??$cable['sourcePortId'],'source_port_id'=>$cable['sourcePortId'],
            'target_device'=>$target['device']['label']??$cable['targetDeviceId'],'target_device_id'=>$cable['targetDeviceId'],
            'target_port'=>$target['port']['label']??$cable['targetPortId'],'target_port_id'=>$cable['targetPortId'],
            'signal'=>$source['port']['signal']??'unknown','protocol'=>$source['port']['protocol']??'unknown',
            'status'=>$validation['status'],'reasons'=>implode('; ',$validation['reasons']),'notes'=>$cable['notes']??''];
    }
    return $rows;
}

function rt_export_columns(string $type): array
{
    return $type==='bom'?['id','item','brand','model','category','quantity','unit','specification','location','verification','instance_ids','notes']:
        ['cable_id','label','cable_type','length_m','source_device','source_device_id','source_port','source_port_id','target_device','target_device_id','target_port','target_port_id','signal','protocol','status','reasons','notes'];
}

function rt_export_xml(string $value): string
{
    // XML 1.0 forbids these control characters even inside escaped strings.
    $value=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',$value)??'';
    return htmlspecialchars($value,ENT_QUOTES|ENT_XML1|ENT_SUBSTITUTE,'UTF-8');
}

function rt_export_csv(array $rows, array $columns): string
{
    $stream=fopen('php://temp','w+');
    fwrite($stream,"\xEF\xBB\xBF");
    fputcsv($stream,$columns,',','"','');
    foreach($rows as $row){
        $cells=[];
        foreach($columns as $key){
            $value=(string)($row[$key]??'');
            if(preg_match('/^[\s\x{FEFF}]*[=+\-@]|^[\t\r\n]/u',$value))$value="'".$value;
            $cells[]=$value;
        }
        fputcsv($stream,$cells,',','"','');
    }
    rewind($stream);$csv=stream_get_contents($stream);fclose($stream);return $csv;
}

function rt_export_xlsx(array $rows, array $columns, string $sheetName): string
{
    if(!class_exists('ZipArchive'))throw new RuntimeException('XLSX export requires the PHP ZipArchive extension.');
    $path=tempnam(sys_get_temp_dir(),'routetech-xlsx-');
    if($path===false)throw new RuntimeException('Unable to create an export temporary file.');
    $zip=new ZipArchive();
    try{
        if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Unable to create the XLSX workbook.');
        $xmlHeader='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml',$xmlHeader.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels',$xmlHeader.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml',$xmlHeader.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.rt_export_xml($sheetName).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels',$xmlHeader.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $sheet=$xmlHeader.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols><col min="1" max="'.count($columns).'" width="28" customWidth="1"/></cols><sheetData>';
        $allRows=[$columns];foreach($rows as $row)$allRows[]=array_map(static fn($column)=>$row[$column]??'',$columns);
        foreach($allRows as $rowIndex=>$row){
            $sheet.='<row r="'.($rowIndex+1).'">';
            foreach($row as $columnIndex=>$value){
                $number=$columnIndex+1;$letters='';while($number>0){$number--;$letters=chr(65+$number%26).$letters;$number=intdiv($number,26);}
                $reference=$letters.($rowIndex+1);
                if(is_int($value)||is_float($value))$sheet.='<c r="'.$reference.'"><v>'.$value.'</v></c>';
                else $sheet.='<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.rt_export_xml((string)$value).'</t></is></c>';
            }
            $sheet.='</row>';
        }
        $sheet.='</sheetData></worksheet>';$zip->addFromString('xl/worksheets/sheet1.xml',$sheet);$zip->close();
        $body=file_get_contents($path);if($body===false)throw new RuntimeException('Unable to read the XLSX workbook.');return $body;
    }finally{if(is_file($path))unlink($path);}
}

function rt_export_diagram_geometry(array $graph,array $catalog): array
{
    $definitions=rt_catalog_map($catalog);$nodes=[];$minX=0;$minY=0;$maxX=700;$maxY=400;
    foreach($graph['devices'] as $device){
        $definition=$definitions[$device['definitionId']]??[];$height=78+count($definition['ports']??[])*20;
        $node=['x'=>(float)$device['position']['x'],'y'=>(float)$device['position']['y'],'width'=>260,'height'=>$height,'device'=>$device,'definition'=>$definition];
        $nodes[$device['id']]=$node;$minX=min($minX,$node['x']);$minY=min($minY,$node['y']);$maxX=max($maxX,$node['x']+260);$maxY=max($maxY,$node['y']+$height);
    }
    return ['nodes'=>$nodes,'minX'=>$minX-35,'minY'=>$minY-100,'width'=>$maxX-$minX+70,'height'=>$maxY-$minY+145];
}

function rt_export_svg(array $project,array $catalog): string
{
    $graph=$project['graph'];$layout=rt_export_diagram_geometry($graph,$catalog);$nodes=$layout['nodes'];$x=rt_export_xml(...);
    $out='<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $out.='<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.$layout['minX'].' '.$layout['minY'].' '.$layout['width'].' '.$layout['height'].'" width="'.min(2400,$layout['width']).'" role="img"><title>'.$x($project['name']).' — routing diagram</title><desc>Actual project devices and port connections. Generic geometry; no physical compatibility certification.</desc>';
    $out.='<rect x="'.$layout['minX'].'" y="'.$layout['minY'].'" width="'.$layout['width'].'" height="'.$layout['height'].'" fill="#081426"/>';
    $out.='<g font-family="Arial, sans-serif"><text x="'.($layout['minX']+25).'" y="'.($layout['minY']+38).'" fill="#f8fafc" font-size="23" font-weight="bold">'.$x($project['name']).'</text>';
    $out.='<text x="'.($layout['minX']+25).'" y="'.($layout['minY']+65).'" fill="#a8b5ca" font-size="12">RouteTech · '.count($graph['devices']).' devices · '.count($graph['cables']).' cables · '.gmdate('Y-m-d H:i').' UTC · planning data, verify on site</text>';
    foreach($graph['cables'] as $cable){
        $a=$nodes[$cable['sourceDeviceId']]??null;$b=$nodes[$cable['targetDeviceId']]??null;if(!$a||!$b)continue;
        $sourceIndex=array_search($cable['sourcePortId'],array_column($a['definition']['ports']??[],'id'),true);
        $targetIndex=array_search($cable['targetPortId'],array_column($b['definition']['ports']??[],'id'),true);
        $ax=$a['x']+260;$ay=$a['y']+74+(int)$sourceIndex*20;$bx=$b['x'];$by=$b['y']+74+(int)$targetIndex*20;$curve=max(60,abs($bx-$ax)/2);
        $color=preg_match('/^#[a-fA-F0-9]{6}$/D',$cable['color']??'')?$cable['color']:'#22d3ee';
        $out.='<path d="M '.$ax.' '.$ay.' C '.($ax+$curve).' '.$ay.' '.($bx-$curve).' '.$by.' '.$bx.' '.$by.'" fill="none" stroke="'.$color.'" stroke-width="2.5"><title>'.$x($cable['id'].' · '.$cable['label']).'</title></path>';
        $out.='<text x="'.(($ax+$bx)/2).'" y="'.(($ay+$by)/2-8).'" text-anchor="middle" fill="'.$color.'" font-size="11">'.$x($cable['label'].($cable['length']!==null?' · '.$cable['length'].' m':'')).'</text>';
    }
    foreach($nodes as $node){
        $out.='<g transform="translate('.$node['x'].' '.$node['y'].')"><rect width="260" height="'.$node['height'].'" rx="10" fill="#182840" stroke="#3b5271"/>';
        $out.='<text x="14" y="26" fill="#f8fafc" font-size="14" font-weight="bold">'.$x(mb_substr($node['device']['label'],0,35)).'</text><text x="14" y="46" fill="#a8b5ca" font-size="11">'.$x(mb_substr($node['definition']['name']??'Unknown definition',0,38)).'</text>';
        foreach($node['definition']['ports']??[] as $index=>$port){
            $py=74+$index*20;$out.='<text x="14" y="'.($py+4).'" fill="#cbd5e1" font-size="11">'.$x($port['label'].' · '.$port['connector']).'</text>';
            $out.='<circle cx="0" cy="'.$py.'" r="3.5" fill="#22d3ee"/><circle cx="260" cy="'.$py.'" r="3.5" fill="#22d3ee"/>';
        }
        $out.='</g>';
    }
    if(!$nodes)$out.='<text x="40" y="150" fill="#a8b5ca" font-size="18">This project contains no devices yet.</text>';
    return $out.'</g></svg>';
}

function rt_pdf_text(string $value): string
{
    $value=str_replace(["\r","\n","\t"],' ',$value);
    // Core PDF Helvetica uses WinAnsi. Convert unsupported glyphs to a visible
    // replacement without emitting iconv diagnostics into the binary response.
    $value=strtr($value,['→'=>' -> ','×'=>'x','−'=>'-','✓'=>'yes']);
    $encoded=mb_convert_encoding($value,'Windows-1252','UTF-8');
    return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$encoded);
}

function rt_export_pdf(array $project,array $catalog): string
{
    $graph=$project['graph'];$lines=[];
    $add=static function(string $line='')use(&$lines):void{
        foreach(explode("\n",wordwrap(str_replace(["\r","\t"],' ',$line),96,"\n",true)) as $part)$lines[]=$part;
    };
    $add('RouteTech / Project documentation');$add($project['name']);$add($project['description']??'');$add();
    $add('Generated: '.gmdate('Y-m-d H:i:s').' UTC');$add('Project: '.$project['id'].' | Revision: '.($project['revision']??1));
    $add('Category: '.($project['category']??'General'));$add('Devices: '.count($graph['devices']).' | Cables: '.count($graph['cables']));
    $add('Room: '.$graph['room']['width'].' x '.$graph['room']['depth'].' x '.$graph['room']['height'].' m (width x depth x height)');
    $add('Dimensions and port anchors may be generic estimates. Connection checks use declared data;');$add('they are not equipment tests or electrical safety certification. Unknown values require review.');$add();
    $add('PDF text uses Latin characters; unsupported glyphs display as ?. JSON, SVG and spreadsheets preserve Unicode.');$add();
    $add('Equipment list');$add(str_repeat('-',80));
    foreach(rt_bom($graph,$catalog) as $row){
        if($row['type']!=='device')continue;
        $add($row['quantity'].' x '.$row['name'].' | '.$row['brand'].' '.$row['model'].' | '.$row['verification']);
        $add('  Definition: '.$row['id'].' | Instances: '.implode(', ',$row['instances']));
        $add('  '.$row['specification']);
    }
    if(!$graph['devices'])$add('No equipment instances.');
    $add();$add('Cable schedule');$add(str_repeat('-',80));
    foreach($graph['cables'] as $cable)$add($cable['id'].' | '.$cable['label'].' | '.$cable['type'].' | '.($cable['length']===null?'Length unknown':$cable['length'].' m nominal'));
    if(!$graph['cables'])$add('No cable instances.');
    $add();$add('Port mapping / Connection matrix');$add(str_repeat('-',80));
    foreach(rt_export_rows('connections',$project,$catalog) as $row){
        $add($row['cable_id'].': '.$row['source_device'].' / '.$row['source_port'].' -> '.$row['target_device'].' / '.$row['target_port']);
        $add('  Status: '.$row['status'].' | '.$row['reasons']);
        if($row['notes'])$add('  Notes: '.$row['notes']);
    }
    $add();$add('Physical placement / estimated dimensions');$add(str_repeat('-',80));
    $definitions=rt_catalog_map($catalog);
    foreach($graph['devices'] as $device){$p=$device['transform'];$d=$definitions[$device['definitionId']]['dimensions']??[];
        $add($device['label'].': x='.$p['x'].' m, y='.$p['y'].' m, z='.$p['z'].' m; rotation='.$p['rotation'].' rad');
        if($d)$add('  Estimated size: '.$d['width'].' x '.$d['depth'].' x '.$d['height'].' m');
        if(!empty($device['notes']))$add('  Notes: '.$device['notes']);
    }
    $add();$add('Project / installation notes');$add(str_repeat('-',80));$add($graph['notes']?:'No project notes supplied.');
    $chunks=array_chunk($lines,47);$streams=[];$pageCount=count($chunks)+1;
    foreach($chunks as $pageIndex=>$chunk){
        $stream="0.04 0.08 0.15 rg\n0 0 595 842 re f\n0.92 0.95 0.98 rg\n";
        $stream.='BT /F1 10 Tf 1 0 0 1 40 795 Tm ('.rt_pdf_text($project['name']).") Tj ET\n";
        foreach($chunk as $index=>$line)$stream.='BT /F1 9 Tf 1 0 0 1 40 '.(770-$index*15).' Tm ('.rt_pdf_text($line).") Tj ET\n";
        $stream.='BT /F1 8 Tf 1 0 0 1 40 32 Tm (RouteTech | '.($pageIndex+1).' / '.$pageCount.") Tj ET\n";$streams[]=$stream;
    }
    // A vector diagram appendix uses the exact same node positions as the SVG export.
    $layout=rt_export_diagram_geometry($graph,$catalog);$nodes=$layout['nodes'];$scale=min(515/$layout['width'],660/$layout['height']);
    $px=static fn(float $x):float=>40+($x-$layout['minX'])*$scale;
    $py=static fn(float $y):float=>750-($y-$layout['minY'])*$scale;
    $stream="0.04 0.08 0.15 rg\n0 0 595 842 re f\n0.92 0.95 0.98 rg\nBT /F1 16 Tf 1 0 0 1 40 795 Tm (Routing diagram) Tj ET\n";
    $stream.="BT /F1 8 Tf 1 0 0 1 40 775 Tm (Schematic positions; export SVG for zoomable full-detail labels.) Tj ET\n";
    foreach($graph['cables'] as $cable){$a=$nodes[$cable['sourceDeviceId']]??null;$b=$nodes[$cable['targetDeviceId']]??null;if(!$a||!$b)continue;
        $stream.='0.13 0.83 0.93 RG 1 w '.$px($a['x']+260).' '.$py($a['y']+$a['height']/2).' m '.$px($b['x']).' '.$py($b['y']+$b['height']/2)." l S\n";
    }
    foreach($nodes as $node){
        $stream.='0.1 0.16 0.25 rg 0.3 0.4 0.6 RG '.$px($node['x']).' '.$py($node['y']+$node['height']).' '.(260*$scale).' '.($node['height']*$scale)." re B\n0.95 0.97 1 rg\n";
        $stream.='BT /F1 '.max(3,min(10,12*$scale)).' Tf 1 0 0 1 '.($px($node['x'])+4).' '.($py($node['y'])-14*$scale).' Tm ('.rt_pdf_text(mb_substr($node['device']['label'],0,32)).") Tj ET\n";
    }
    $stream.='BT /F1 8 Tf 1 0 0 1 40 32 Tm (RouteTech | '.$pageCount.' / '.$pageCount.") Tj ET\n";$streams[]=$stream;
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];$kids=[];
    foreach($streams as $index=>$content){$pageId=4+$index*2;$streamId=$pageId+1;$kids[]=$pageId.' 0 R';
        $objects[$pageId]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$streamId.' 0 R >>';
        $objects[$streamId]='<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
    }
    $objects[2]='<< /Type /Pages /Count '.count($streams).' /Kids [ '.implode(' ',$kids).' ] >>';ksort($objects);
    $pdf="%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";$offsets=[0=>0];
    foreach($objects as $id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}
    $xref=strlen($pdf);$pdf.='xref'."\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    foreach($objects as $id=>$object)$pdf.=sprintf('%010d 00000 n ',$offsets[$id])."\n";
    return $pdf.'trailer'."\n<< /Size ".(count($objects)+1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
}

function rt_export_dxf(array $project, array $catalog): string
{
    $graph=$project['graph'];
    $layout=rt_export_diagram_geometry($graph,$catalog);
    $nodes=$layout['nodes'];

    $dxf = "0\nSECTION\n2\nHEADER\n9\n\$ACADVER\n1\nAC1009\n0\nENDSEC\n";
    $dxf .= "0\nSECTION\n2\nTABLES\n0\nTABLE\n2\nLAYER\n70\n7\n";
    $layers = [
        'AV_EQUIPMENT' => 7,
        'AV_PORTS' => 1,
        'AV_CABLES_VIDEO' => 4,
        'AV_CABLES_AUDIO' => 3,
        'AV_CABLES_DATA' => 5,
        'AV_CABLES_POWER' => 2,
        'AV_TEXT' => 7,
    ];
    foreach($layers as $name => $color) {
        $dxf .= "0\nLAYER\n2\n$name\n70\n0\n62\n$color\n6\nCONTINUOUS\n";
    }
    $dxf .= "0\nENDTAB\n0\nENDSEC\n";
    $dxf .= "0\nSECTION\n2\nENTITIES\n";

    $line = static fn(string $layer, float $x1, float $y1, float $x2, float $y2): string =>
        "0\nLINE\n8\n$layer\n10\n$x1\n20\n$y1\n30\n0.0\n11\n$x2\n21\n$y2\n31\n0.0\n";
    $text = static function(string $layer, float $x, float $y, float $h, string $str): string {
        $clean = preg_replace('~[^a-zA-Z0-9 _.:,()/-]~', ' ', $str) ?? 'item';
        return "0\nTEXT\n8\n$layer\n10\n$x\n20\n$y\n30\n0.0\n40\n$h\n1\n$clean\n";
    };

    foreach($nodes as $node) {
        $x = (float)$node['x'];
        $y = -(float)$node['y'];
        $w = 260.0;
        $h = (float)$node['height'];
        $dxf .= $line('AV_EQUIPMENT', $x, $y, $x + $w, $y);
        $dxf .= $line('AV_EQUIPMENT', $x + $w, $y, $x + $w, $y - $h);
        $dxf .= $line('AV_EQUIPMENT', $x + $w, $y - $h, $x, $y - $h);
        $dxf .= $line('AV_EQUIPMENT', $x, $y - $h, $x, $y);

        $dxf .= $text('AV_TEXT', $x + 10, $y - 25, 12.0, (string)$node['device']['label']);
        $dxf .= $text('AV_TEXT', $x + 10, $y - 45, 9.0, (string)($node['definition']['name'] ?? ''));

        foreach($node['definition']['ports'] ?? [] as $index => $port) {
            $py = $y - 74 - ($index * 20);
            $dxf .= "0\nCIRCLE\n8\nAV_PORTS\n10\n$x\n20\n$py\n30\n0.0\n40\n3.0\n";
            $dxf .= "0\nCIRCLE\n8\nAV_PORTS\n10\n" . ($x + $w) . "\n20\n$py\n30\n0.0\n40\n3.0\n";
            $dxf .= $text('AV_TEXT', $x + 15, $py - 3, 7.5, (string)$port['label']);
        }
    }

    foreach($graph['cables'] as $cable) {
        $a = $nodes[$cable['sourceDeviceId']] ?? null;
        $b = $nodes[$cable['targetDeviceId']] ?? null;
        if(!$a || !$b) continue;
        $sourceIndex = array_search($cable['sourcePortId'], array_column($a['definition']['ports'] ?? [], 'id'), true);
        $targetIndex = array_search($cable['targetPortId'], array_column($b['definition']['ports'] ?? [], 'id'), true);
        $ax = $a['x'] + 260.0;
        $ay = -($a['y'] + 74 + (int)$sourceIndex * 20);
        $bx = (float)$b['x'];
        $by = -($b['y'] + 74 + (int)$targetIndex * 20);

        $signal = 'video';
        foreach($a['definition']['ports'] ?? [] as $p) {
            if(($p['id'] ?? '') === $cable['sourcePortId']) { $signal = $p['signal'] ?? 'video'; break; }
        }
        $layer = match($signal) {
            'audio' => 'AV_CABLES_AUDIO',
            'data' => 'AV_CABLES_DATA',
            'power' => 'AV_CABLES_POWER',
            default => 'AV_CABLES_VIDEO',
        };

        $dxf .= $line($layer, $ax, $ay, $bx, $by);
        $midX = ($ax + $bx) / 2;
        $midY = ($ay + $by) / 2 + 5;
        $dxf .= $text($layer, $midX, $midY, 8.0, (string)($cable['label'] . ($cable['length'] !== null ? ' (' . $cable['length'] . 'm)' : '')));
    }

    $dxf .= "0\nENDSEC\n0\nEOF\n";
    return $dxf;
}

/** Native downloads; returns after writing so the route may exit and tests may capture. */
function rt_export(string $format,string $type,array $project,array $catalog): void
{
    if(!in_array($format,['json','csv','svg','pdf','xlsx','dxf'],true))throw new InvalidArgumentException('Unsupported export format.');
    if(!in_array($type,['bom','cables','connections'],true))throw new InvalidArgumentException('Unsupported document type.');
    $mime=['json'=>'application/json; charset=utf-8','csv'=>'text/csv; charset=utf-8','svg'=>'image/svg+xml; charset=utf-8','pdf'=>'application/pdf','xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','dxf'=>'application/dxf'];
    if($format==='json'){
        $used=array_unique(array_column($project['graph']['devices'],'definitionId'));
        $definitions=array_values(array_filter($catalog,static fn(array $definition):bool=>in_array($definition['id'],$used,true)));
        $body=json_encode(['format'=>'routetech','version'=>1,'exportedAt'=>gmdate('c'),'project'=>$project,'definitions'=>$definitions],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }elseif($format==='svg')$body=rt_export_svg($project,$catalog);
    elseif($format==='pdf')$body=rt_export_pdf($project,$catalog);
    elseif($format==='dxf')$body=rt_export_dxf($project,$catalog);
    else{$rows=rt_export_rows($type,$project,$catalog);$columns=rt_export_columns($type);$body=$format==='csv'?rt_export_csv($rows,$columns):rt_export_xlsx($rows,$columns,ucfirst($type));}
    $name=preg_replace('/[^a-zA-Z0-9_-]+/','-',(string)$project['name']);$name=trim(substr($name??'project',0,70),'-')?:'project';
    if(!headers_sent()){
        header('Content-Type: '.$mime[$format]);header('Content-Disposition: attachment; filename="'.$name.'-'.$type.'.'.$format.'"');
        header('Content-Length: '.strlen($body));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');
    }
    echo $body;
}
