<?php
declare(strict_types=1);
foreach (['domain','seeds','exports'] as $module) {
    if (!is_file(__DIR__.'/../app/'.$module.'.php')) { fwrite(STDERR,"FAIL: $module implementation is missing\n"); exit(1); }
    require_once __DIR__.'/../app/'.$module.'.php';
}
$checks=0; $failures=[];
function check(bool $ok,string $message):void {global $checks,$failures;$checks++;if(!$ok)$failures[]=$message;}
function capture(string $format,string $type,array $project,array $catalog):string {ob_start();rt_export($format,$type,$project,$catalog);return ob_get_clean();}
$catalog=rt_seed_catalog();$graph=rt_seed_templates()[0]['graph'];
$project=['id'=>'project-test','name'=>'=HYPERLINK("evil") <script>alert(1)</script>','description'=>'Report & test','category'=>'Streaming','ownerId'=>'private-owner','revision'=>2,'createdAt'=>'2026-10-27T00:00:00Z','updatedAt'=>'2026-10-27T00:00:00Z','graph'=>$graph];
$project['graph']['devices'][0]['label']='=HYPERLINK("evil") <script>alert(1)</script>';
$json=capture('json','bom',$project,$catalog);$package=json_decode($json,true,512,JSON_THROW_ON_ERROR);
check($package['format']==='routetech'&&$package['version']===1,'JSON package identifies schema/version');
check($package['project']['graph']===$project['graph'],'JSON preserves complete editable graph');
$used=array_unique(array_column($graph['devices'],'definitionId'));
check(count($package['definitions'])===count($used),'JSON includes exactly referenced definitions for portable import');
$csv=capture('csv','connections',$project,$catalog);
check(str_contains($csv,"'=HYPERLINK"),'CSV neutralizes formula-prefixed labels');
check(str_contains($csv,'source_port')&&str_contains($csv,'target_port'),'Connection CSV includes exact port mapping');
$svg=capture('svg','bom',$project,$catalog);$doc=new DOMDocument();
check($doc->loadXML($svg),'SVG is valid XML');
check($doc->getElementsByTagName('script')->length===0,'SVG escapes device and project labels');
check(str_contains($svg,'&lt;script&gt;'),'SVG preserves literal unsafe text without execution');
$pdf=capture('pdf','bom',$project,$catalog);
check(str_starts_with($pdf,'%PDF-1.4')&&str_ends_with($pdf,"%%EOF\n"),'PDF has proper file markers');
preg_match('/startxref\n(\d+)\n/', $pdf,$match);
check(isset($match[1])&&substr($pdf,(int)$match[1],4)==='xref','PDF xref points to actual byte offset');
check(str_contains($pdf,'Equipment list')&&str_contains($pdf,'Cable schedule')&&str_contains($pdf,'Port mapping'),'PDF contains actual equipment, cable and port report');
$unicodeProject=$project;$unicodeProject['name']='Studio Café – 中文 🎥';
$unicodeProject['graph']['devices'][0]['label']='Café 中文 🎥';
$unicodePdf=capture('pdf','bom',$unicodeProject,$catalog);
check(str_starts_with($unicodePdf,'%PDF-1.4'),'Unsupported PDF glyphs never corrupt download with PHP diagnostics');
check(str_contains($unicodePdf,"Caf\xe9"),'PDF preserves supported accented Latin characters alongside unsupported glyphs');
check(str_contains(capture('json','bom',$unicodeProject,$catalog),'中文 🎥'),'JSON preserves Unicode project data');
check(str_contains(capture('csv','connections',$unicodeProject,$catalog),'Café 中文 🎥'),'CSV preserves Unicode labels');
$xlsx=capture('xlsx','bom',$project,$catalog);$file=tempnam(sys_get_temp_dir(),'routetech-test-');file_put_contents($file,$xlsx);$zip=new ZipArchive();
check($zip->open($file)===true,'XLSX is a readable ZIP');
check($zip->locateName('[Content_Types].xml')!==false&&$zip->locateName('xl/workbook.xml')!==false,'XLSX package has workbook metadata');
$xml=$zip->getFromName('xl/worksheets/sheet1.xml');
check($doc->loadXML($xml),'XLSX worksheet is valid XML');
check($doc->getElementsByTagName('f')->length===0,'XLSX uses literal cells without executable formulas');
$zip->close();unlink($file);
$dxf=capture('dxf','bom',$project,$catalog);
check(str_contains($dxf,'$ACADVER')&&str_contains($dxf,'AV_EQUIPMENT')&&str_ends_with($dxf,"EOF\n"),'DXF exports valid CAD layers and structure');
try {capture('html','bom',$project,$catalog);check(false,'Unknown format rejected');} catch(InvalidArgumentException $e) {ob_end_clean();check(true,'Unknown format rejected');}
if($failures){fwrite(STDERR,implode("\n",array_map(fn($s)=>'FAIL: '.$s,$failures))."\n");exit(1);}echo "PASS: $checks export checks\n";
