<?php
function e($v):string{return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
function url(string $p=''):string{return BASE_URL.'/'.ltrim($p,'/');}
function go(string $p):never{header('Location: '.url($p));exit;}
function me():?array{return $_SESSION['user']??null;}
function login_required():void{if(!me())go('login.php');}
function admin_required():void{login_required();if((me()['role']??'')!=='admin'){http_response_code(403);exit('Access denied');}}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_csrf():void{if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session token expired. Refresh and retry.');}}
function flash(string $m,string $t='success'):void{$_SESSION['flash']=['m'=>$m,'t'=>$t];}
function flashes():void{if(isset($_SESSION['flash'])){$f=$_SESSION['flash'];echo '<div class="flash '.e($f['t']).'">'.e($f['m']).'</div>';unset($_SESSION['flash']);}}
function money($v):string{return '₹'.number_format((float)$v,2);}
function notify(PDO $pdo,int $uid,string $title,string $body,string $link='dashboard.php'):void{$s=$pdo->prepare('INSERT INTO notifications(user_id,title,body,link) VALUES(?,?,?,?)');$s->execute([$uid,$title,$body,$link]);}
function send_app_mail(array $cfg,string $to,string $subject,string $body):bool{
 // Configure authenticated SMTP in config.php before enabling production email.
 if(empty($cfg['mail']['smtp_host'])||empty($cfg['mail']['smtp_user']))return false;
 // Native mail() is deliberately not used as a fake SMTP implementation.
 return false;
}
function status_label(string $s):string{return ucwords(str_replace('_',' ',$s));}
