<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
$path=app_request_path();
$path=rtrim($path,'/') ?: '/';
$routes=[
 '/login'      =>'login.php',    '/login.php'      =>'login.php',
 '/signin'     =>'login.php',    '/signin.php'     =>'login.php',
 '/register'   =>'login.php',    '/register.php'   =>'login.php',
 '/signup'     =>'login.php',    '/signup.php'     =>'login.php',
 '/logout'     =>'logout.php',   '/logout.php'     =>'logout.php',
 '/dashboard'  =>'dashboard.php','/dashboard.php'  =>'dashboard.php',
 '/admin/login'=>'admin-login.php','/admin-login'  =>'admin-login.php',
 '/admin'      =>'admin.php',    '/admin.php'      =>'admin.php',
 '/plans'      =>'plans.php',    '/plans.php'      =>'plans.php',
 '/home'       =>'home.php',     '/home.php'       =>'home.php',
 '/index.php'  =>'home.php',
 '/about'      =>'page.php',     '/nagpur'         =>'page.php',
 '/featured-projects'=>'page.php','/blog'          =>'blog.php',
 '/contact'    =>'page.php',     '/faq'            =>'page.php',
];
$serveUpload=static function(string $path):void{
 if(preg_match('#^/uploads/([a-z]+)/([a-zA-Z0-9._-]+)$#',$path,$m)){
  $f=__DIR__.'/uploads/'.$m[1].'/'.$m[2];
  if(is_file($f)){$ext=strtolower(pathinfo($f,PATHINFO_EXTENSION));$mimes=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','mp4'=>'video/mp4','webm'=>'video/webm'];header('Content-Type:'.($mimes[$ext]??'application/octet-stream'));header('Content-Length:'.filesize($f));header('Cache-Control:public,max-age=86400');readfile($f);exit;}
 }
};
/* Customer app screens: GET renders the dashboard UI on the matching screen; POST goes to the form handler. */
$screens=['investments'=>'plans','wallet'=>'wallet','deposit'=>'wallet','withdrawal'=>'wallet','referral'=>'refer','kyc'=>'profile','profile'=>'profile','support'=>'profile','notifications'=>'home','videos'=>'videos'];
$handlers=['kyc'=>'kyc.php','deposit'=>'deposit.php','withdrawal'=>'withdrawal.php','support'=>'section.php'];
if(preg_match('#^/(?:dashboard/)?(investments|wallet|deposit|withdrawal|referral|kyc|profile|support|notifications|videos)$#',$path,$m)&&(str_starts_with($path,'/dashboard/')||in_array($m[1],['videos','notifications'],true))){
 $k=$m[1];
 if($_SERVER['REQUEST_METHOD']==='POST'&&isset($handlers[$k])){require __DIR__.'/'.$handlers[$k];exit;}
 $_GET['s']=$_GET['s']??$screens[$k];require __DIR__.'/dashboard.php';exit;
}
if($path==='/'){require __DIR__.'/home.php';exit;}
if(isset($routes[$path])){require __DIR__.'/'.$routes[$path];exit;}
if(preg_match('#^/blog/([a-z0-9-]+)$#i',$path,$m)){$_GET['slug']=$m[1];require __DIR__.'/blog.php';exit;}
if(preg_match('#^/plans/([a-z0-9-]+)$#i',$path,$m)){$_GET['slug']=$m[1];require __DIR__.'/plans.php';exit;}
if(str_starts_with($path,'/admin')){
 $serveUpload($path);
 require __DIR__.'/admin.php';exit;
}
if(str_starts_with($path,'/dashboard/')){$_GET['s']='home';require __DIR__.'/dashboard.php';exit;}
$serveUpload($path);
http_response_code(404);echo '<!doctype html><meta name="viewport" content="width=device-width"><title>404</title><style>body{font-family:sans-serif;background:#080d19;color:#f1f5ff;display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center}</style><h1>404 &mdash; Page Not Found</h1><a href="/" style="color:#f0c66b">Go Home</a>';
