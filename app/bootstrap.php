<?php
declare(strict_types=1);
$config=require __DIR__.'/../config/config.php';
define('APP_NAME',$config['app_name']??'BORROWBOX'); define('BASE_URL',rtrim($config['base_url']??'','/'));
if(session_status()!==PHP_SESSION_ACTIVE){session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);session_start();}
try{$d=$config['db'];$pdo=new PDO("mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}",$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
catch(Throwable $e){http_response_code(500);exit('Database connection failed. Check the private config.php settings.');}
require_once __DIR__.'/functions.php';
