<?php
declare(strict_types=1);

function rt_project_row(array $row): array {
    return ['id'=>$row['id'],'name'=>$row['name'],'description'=>$row['description'],'category'=>$row['category'],'ownerId'=>$row['owner_id'],'graph'=>json_decode($row['graph'],true,64,JSON_THROW_ON_ERROR),'revision'=>(int)$row['revision'],'createdAt'=>$row['created_at'],'updatedAt'=>$row['updated_at']];
}
function rt_project(string $id, ?array $user = null): array {
    $user ??= rt_require_user(); $q=rt_db()->prepare('SELECT * FROM projects WHERE id=? AND owner_id=?');$q->execute([$id,$user['id']]);$row=$q->fetch();
    if (!$row) rt_fail(404,'Project not found.'); return rt_project_row($row);
}
function rt_projects(): array { $user=rt_require_user();$q=rt_db()->prepare('SELECT * FROM projects WHERE owner_id=? ORDER BY updated_at DESC,id DESC');$q->execute([$user['id']]);return array_map('rt_project_row',$q->fetchAll()); }
function rt_graph(mixed $graph, array $catalog): array {
    if (!is_array($graph) || ($graph['schemaVersion']??null)!==1 || !isset($graph['devices'],$graph['cables'],$graph['room']) || !is_array($graph['devices']) || !array_is_list($graph['devices']) || !is_array($graph['cables']) || !array_is_list($graph['cables']) || !is_array($graph['room'])) rt_fail(422,'Invalid graph schema. Expected schemaVersion 1, devices, cables, and room.');
    if (count($graph['devices'])>500 || count($graph['cables'])>1500) rt_fail(422,'Project limit: 500 devices and 1,500 cables.');
    $errors=rt_validate_graph($graph,$catalog);
    if ($errors) rt_fail(422,'Project graph contains invalid data.',$errors);
    if (strlen(rt_json_encode($graph))>4*1024*1024) rt_fail(422,'Project graph exceeds 4 MB.');
    return $graph;
}
function rt_empty_graph(): array { return ['schemaVersion'=>1,'devices'=>[],'cables'=>[],'room'=>['width'=>8,'depth'=>6,'height'=>3],'notes'=>'']; }
function rt_project_refs(string $id,array $graph): void {
    $db=rt_db();$db->prepare('DELETE FROM project_definitions WHERE project_id=?')->execute([$id]);
    $insert=$db->prepare('INSERT INTO project_definitions(project_id,definition_id) VALUES (?,?)');
    foreach(array_unique(array_column($graph['devices'],'definitionId')) as $definitionId) $insert->execute([$id,$definitionId]);
}
function rt_project_insert(array $body,array $user,array $graph): array {
    $name=rt_text($body['name']??null,'Project name',180,true);$description=rt_text($body['description']??'','Description',10000);$category=rt_text($body['category']??'General','Category',100);
    $id=rt_id('project');$now=rt_now();
    rt_db()->prepare('INSERT INTO projects(id,owner_id,name,description,category,graph,revision,created_at,updated_at) VALUES (?,?,?,?,?,?,1,?,?)')->execute([$id,$user['id'],$name,$description,$category,rt_json_encode($graph),$now,$now]);
    rt_project_refs($id,$graph);rt_audit('project.create',$id);return rt_project($id,$user);
}
function rt_create_project(array $body): array {
    $user=rt_require_user();
    return rt_transaction(function() use($body,$user) {
        $graph=$body['graph']??null;
        if ($graph===null && isset($body['templateId']) && $body['templateId']!=='') {
            if (!is_string($body['templateId'])) rt_fail(422,'Invalid template ID.');
            $q=rt_db()->prepare('SELECT document FROM templates WHERE id=?');$q->execute([$body['templateId']]);$document=$q->fetchColumn();
            if (!$document) rt_fail(422,'Template not found.');$template=json_decode($document,true,64,JSON_THROW_ON_ERROR);$graph=$template['graph'];
        }
        $graph=rt_graph($graph??rt_empty_graph(),rt_catalog($user));
        return rt_project_insert($body,$user,$graph);
    });
}
function rt_update_project(string $id,array $body): array {
    $user=rt_require_user();
    return rt_transaction(function() use($id,$body,$user) {
        $old=rt_project($id,$user);
        if (!isset($body['revision']) || !is_int($body['revision'])) rt_fail(422,'The current integer revision is required to save.');
        if ($old['revision']!==$body['revision']) rt_fail(409,'This project changed in another tab. Reload it before saving.',['revision'=>$old['revision']]);
        $graph=rt_graph($body['graph']??null,rt_catalog($user));$name=rt_text($body['name']??$old['name'],'Project name',180,true);$description=rt_text($body['description']??$old['description'],'Description',10000);$category=rt_text($body['category']??$old['category'],'Category',100);
        $q=rt_db()->prepare('UPDATE projects SET name=?,description=?,category=?,graph=?,revision=revision+1,updated_at=? WHERE id=? AND owner_id=? AND revision=?');
        $q->execute([$name,$description,$category,rt_json_encode($graph),rt_now(),$id,$user['id'],$body['revision']]);
        if ($q->rowCount()!==1) rt_fail(409,'Project revision conflict.');
        rt_project_refs($id,$graph);return rt_project($id,$user);
    });
}
function rt_delete_project(string $id): array {
    $user=rt_require_user();return rt_transaction(function() use($id,$user) { rt_project($id,$user);rt_db()->prepare('DELETE FROM projects WHERE id=? AND owner_id=?')->execute([$id,$user['id']]);rt_audit('project.delete',$id);return ['ok'=>true]; });
}
function rt_duplicate_project(string $id): array {
    $user=rt_require_user();return rt_transaction(function() use($id,$user) { $old=rt_project($id,$user);$old['name']=mb_strcut($old['name'],0,170,'UTF-8').' (copy)';return rt_project_insert($old,$user,$old['graph']); });
}
function rt_import_project(array $body): array {
    $user=rt_require_user();$package=$body['project']??null;
    if (!is_array($package) || ($package['format']??null)!=='routetech' || ($package['version']??null)!==1 || !is_array($package['project']??null) || !is_array($package['definitions']??null) || !array_is_list($package['definitions']) || count($package['definitions'])>1000) rt_fail(422,'Import a RouteTech version 1 project package with its definitions.');
    return rt_transaction(function() use($body,$package,$user) {
        $source=$package['project'];$graph=$source['graph']??null;
        if (!is_array($graph) || !is_array($graph['devices']??null)) rt_fail(422,'Imported project has no valid graph.');
        $mapping=[];$definitions=[];
        foreach($package['definitions'] as $raw) {
            if (!is_array($raw) || !is_string($raw['id']??null) || strlen($raw['id'])>100 || $raw['id']==='' || isset($mapping[$raw['id']])) rt_fail(422,'Imported definitions need unique IDs.');
            $newId=rt_id('device');$mapping[$raw['id']]=$newId;
            // Every imported definition is a new private record, even when an admin imports.
            // Private remote media cannot silently become accessible to another account.
            foreach (['image','modelUrl'] as $assetField) if (is_string($raw[$assetField]??null) && str_contains($raw[$assetField],'route=media/')) { $assetId=substr($raw[$assetField],strrpos($raw[$assetField],'/')+1);if(!rt_asset_accessible($assetId,$user))$raw[$assetField]=''; }
            $definitions[]=rt_definition($raw,$user,$newId,$user['id']);
        }
        foreach($graph['devices'] as &$device) {
            if (!is_array($device) || !is_string($device['definitionId']??null) || !isset($mapping[$device['definitionId']])) rt_fail(422,'The import is missing a referenced definition.');
            $device['definitionId']=$mapping[$device['definitionId']];
        } unset($device);
        // Commercial planning rows use catalog definition IDs. Carry their
        // values to the new private definitions created by this import.
        foreach (['budget','packing'] as $section) {
            $entries=$section==='budget'?($graph['budget']['unitPrices']??null):($graph['packing']??null);
            if(!is_array($entries)) continue;
            $remapped=[];
            foreach($entries as $key=>$value) {
                if(is_string($key)&&str_starts_with($key,'device:')&&isset($mapping[substr($key,7)]))$key='device:'.$mapping[substr($key,7)];
                $remapped[$key]=$value;
            }
            if($section==='budget')$graph['budget']['unitPrices']=$remapped;else $graph['packing']=$remapped;
        }
        $graph=rt_graph($graph,$definitions);
        foreach($definitions as $definition) rt_store_definition($definition);
        $source['name']=$body['name']??($source['name']??'Imported project');
        $project=rt_project_insert($source,$user,$graph);rt_audit('project.import',$project['id']);return $project;
    });
}
