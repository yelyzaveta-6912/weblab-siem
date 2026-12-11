<?php
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true]);
$p=parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
function record_event($category,$action,$outcome,$status,$user=null,$reason=null){
 $e=['@timestamp'=>(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z'),'event'=>['kind'=>'event','category'=>[$category],'dataset'=>'weblab.application','action'=>$action,'outcome'=>$outcome], 'source'=>['ip'=>$_SERVER['REMOTE_ADDR']], 'url'=>['path'=>parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)], 'http'=>['request'=>['method'=>$_SERVER['REQUEST_METHOD']],'response'=>['status_code'=>$status]]];
 if($user!==null)$e['user']=['name'=>$user]; if($reason!==null)$e['event']['reason']=$reason;
 file_put_contents('/var/log/weblab/security.json',json_encode($e,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
}
function reply($status,$body){http_response_code($status);header('Content-Type: application/json');echo json_encode($body);exit;}
if($p==='/health')reply(200,['status'=>'ok']);
if($p==='/api/login' && $_SERVER['REQUEST_METHOD']==='POST'){
 $u=(string)($_POST['username']??'');$pw=(string)($_POST['password']??'');
 $hashes=['alice'=>'$2y$12$bUrUO7Mz46bgNfhk1uGVZuDGpz04slrJQVJ2/.0KsinEfK1fwPisu','bob'=>'$2y$12$3jE16Au1zOEHD2rLr3X2LOEJmN2uAFtNYlCMX594IDE6IWHsbo6sO'];
 if(isset($hashes[$u]) && password_verify($pw,$hashes[$u])){session_regenerate_id(true);$_SESSION['user']=$u;record_event('authentication','login','success',200,$u);reply(200,['user'=>$u]);}
 unset($_SESSION['user']);record_event('authentication','login','failure',401,$u);reply(401,['error'=>'Invalid credentials']);
}
if(preg_match('~^/api/documents/([0-9]+)$~',$p,$m)){
 $u=$_SESSION['user']??null; $owners=['101'=>'alice','102'=>'bob'];
 if(!$u){record_event('iam','document-access','failure',401,null,'UNAUTHENTICATED');reply(401,['error'=>'Login required']);}
 if(!isset($owners[$m[1]])){record_event('iam','document-access','failure',404,$u,'NOT_FOUND');reply(404,['error'=>'Not found']);}
 if($owners[$m[1]]!==$u){record_event('iam','document-access','failure',403,$u,'OWNERSHIP_VIOLATION');reply(403,['error'=>'Access denied']);}
 record_event('iam','document-access','success',200,$u);reply(200,['document'=>$m[1],'owner'=>$u]);
}
if($p==='/search'){header('Content-Type: text/html; charset=utf-8');echo 'Search: '.htmlspecialchars((string)($_GET['q']??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');exit;}
if($p!=='/')reply(404,['error'=>'Not found']);
?>
<!doctype html><html lang="uk"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Web Security Lab</title><style>body{font:17px system-ui;background:#f2f5f9;color:#183047;max-width:760px;margin:60px auto;padding:20px}section{background:white;padding:24px;border-radius:12px;margin:16px 0}input,button{font:inherit;padding:10px;margin:4px;max-width:90%}a{color:#225cb1}</style><h1>Web Security Lab</h1><p>Навчальний корпоративний портал</p><section><h2>Пошук</h2><form action="/search"><input name="q" placeholder="Пошук"><button>Знайти</button></form></section><section><h2>Автентифікація</h2><form method="post" action="/api/login"><input name="username" placeholder="Користувач" required><input type="password" name="password" placeholder="Пароль" required><button>Увійти</button></form></section><section><h2>Документи</h2><a href="/api/documents/101">Документ 101</a> · <a href="/api/documents/102">Документ 102</a></section></html>
