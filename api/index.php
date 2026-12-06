<?php
declare(strict_types=1);

// Keep warnings and stack traces out of API responses. Full errors go to PHP's log.
ini_set('display_errors','0');
require_once dirname(__DIR__) . '/app/bootstrap.php';
try {
    rt_api_init();
    $route=$_GET['route']??'bootstrap';$method=$_SERVER['REQUEST_METHOD']??'GET';
    if(!is_string($route)||strlen($route)>200)rt_fail(400,'Invalid route.');
    $route=trim($route,'/');
    if(in_array($method,['POST','PUT','PATCH','DELETE'],true))rt_check_csrf();
    if($route==='bootstrap'&&$method==='GET') {
        $user=rt_current_user();$catalog=rt_catalog($user);
        $googleClientId=rt_google_client_id();
        rt_json(['user'=>$user,'csrf'=>rt_csrf(),'catalog'=>$catalog,'categories'=>rt_categories($catalog),'templates'=>rt_templates(),'settings'=>['brand'=>rt_db()->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn(),'googleClientId'=>$googleClientId,'googleEnabled'=>rt_google_ready()],'adminAvailable'=>(int)rt_db()->query('SELECT COUNT(*) FROM users')->fetchColumn()===0]);
    }
    if($route==='auth/register'&&$method==='POST')rt_json(rt_register(rt_body()),201);
    if($route==='auth/login'&&$method==='POST')rt_json(rt_login(rt_body()));
    if($route==='auth/google/challenge'&&$method==='POST')rt_json(rt_google_challenge());
    if($route==='auth/google/link'&&$method==='POST')rt_json(rt_google_link(rt_body()));
    if($route==='auth/google'&&$method==='POST')rt_json(rt_google_login(rt_body()));
    if($route==='auth/logout'&&$method==='POST')rt_json(rt_logout());
    if($route==='auth/profile'&&$method==='POST')rt_json(rt_profile(rt_body()));
    if($route==='projects'&&$method==='GET')rt_json(['projects'=>rt_projects()]);
    if($route==='projects'&&$method==='POST')rt_json(['project'=>rt_create_project(rt_body())],201);
    if(preg_match('~\Aprojects/([A-Za-z0-9_-]+)(/duplicate)?\z~',$route,$m)) {
        if(isset($m[2])&&$method==='POST')rt_json(['project'=>rt_duplicate_project($m[1])],201);
        if(!isset($m[2])&&$method==='GET')rt_json(['project'=>rt_project($m[1])]);
        if(!isset($m[2])&&$method==='PUT')rt_json(['project'=>rt_update_project($m[1],rt_body())]);
        if(!isset($m[2])&&$method==='DELETE')rt_json(rt_delete_project($m[1]));
    }
    if($route==='catalog'&&$method==='GET') { $catalog=rt_catalog(rt_current_user());rt_json(['catalog'=>$catalog,'categories'=>rt_categories($catalog)]); }
    if($route==='catalog'&&$method==='POST')rt_json(['device'=>rt_create_definition(rt_body())],201);
    if(preg_match('~\Acatalog/([A-Za-z0-9_-]+)\z~',$route,$m)) {
        if($method==='PUT')rt_json(['device'=>rt_update_definition($m[1],rt_body())]);
        if($method==='DELETE')rt_json(rt_delete_definition($m[1]));
    }
    if($route==='uploads'&&$method==='POST')rt_json(rt_upload(),201);
    if(preg_match('~\Amedia/(asset_[a-f0-9]{24})\z~',$route,$m)&&$method==='GET')rt_media($m[1]);
    if($route==='admin'&&$method==='GET')rt_json(rt_admin());
    if(preg_match('~\Aadmin/users/([A-Za-z0-9_-]+)\z~',$route,$m)&&$method==='PUT')rt_json(rt_admin_role($m[1],rt_body()));
    if($route==='admin/settings'&&$method==='POST')rt_json(rt_admin_settings(rt_body()));
    if($route==='import'&&$method==='POST')rt_json(['project'=>rt_import_project(rt_body())],201);
    if($route==='export'&&$method==='GET') {
        $user=rt_require_user();$id=$_GET['project']??'';$format=$_GET['format']??'json';$type=$_GET['type']??'bom';
        if(!is_string($id)||!in_array($format,['json','csv','svg','pdf','xlsx','dxf'],true)||!in_array($type,['bom','cables','connections'],true))rt_fail(422,'Unsupported export format or table.');
        $project=rt_project($id,$user);$catalog=rt_catalog($user);session_write_close();require_once dirname(__DIR__).'/app/exports.php';rt_export($format,$type,$project,$catalog);exit;
    }
    rt_fail(404,'API route or method not found.');
}catch(RtHttpError $e){$data=['error'=>$e->getMessage()];if($e->details!==null)$data['details']=$e->details;rt_json($data,$e->status);
}catch(Throwable $e){error_log('RouteTech: '.$e);if($e->getCode()===503)rt_json(['error'=>'MySQL is unavailable. Start MySQL in XAMPP and check the database configuration. Your saved data has not been replaced.'],503);rt_json(['error'=>'The server could not complete this request. Check the server log and data-directory permissions.'],500);}
