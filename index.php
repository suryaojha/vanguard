<?php
declare(strict_types=1);
require __DIR__.'/app-php/bootstrap.php';
$path=app_request_path();
$path=rtrim($path,'/') ?: '/';
$routes=[
 '/login'=>'auth/login.php','/login.php'=>'auth/login.php','/signin'=>'auth/login.php','/signin.php'=>'auth/login.php',
 '/register'=>'auth/login.php','/register.php'=>'auth/login.php','/signup'=>'auth/login.php','/signup.php'=>'auth/login.php',
 '/logout'=>'auth/logout.php','/logout.php'=>'auth/logout.php',
 '/dashboard'=>'user/dashboard.php','/dashboard.php'=>'user/dashboard.php',
 '/admin'=>'admin/index.php','/admin.php'=>'admin/index.php',
 '/plans'=>'public/plans.php','/plans.php'=>'public/plans.php',
 '/dashboard/investments'=>'user/section.php','/dashboard/wallet'=>'user/section.php',
 '/dashboard/referral'=>'user/section.php','/dashboard/support'=>'user/section.php',
 '/dashboard/kyc'=>'user/kyc.php','/dashboard/deposit'=>'user/deposit.php',
 '/dashboard/withdrawal'=>'user/withdrawal.php','/dashboard/profile'=>'user/profile.php',
 '/dashboard/notifications'=>'user/notifications.php','/dashboard/videos'=>'user/videos.php',
 '/videos'=>'user/videos.php','/notifications'=>'user/notifications.php',
 '/home'=>'public/home.php','/home.php'=>'public/home.php',
 '/index.php'=>'public/home.php',
];
if($path==='/'){require __DIR__.'/app-php/public/home.php';exit;}
if(isset($routes[$path])){require __DIR__.'/app-php/'.$routes[$path];exit;}
if(preg_match('#^/plans/([a-z0-9-]+)$#i',$path,$m)){$_GET['slug']=$m[1];require __DIR__.'/app-php/public/plans.php';exit;}
if(in_array($path,['/about','/nagpur','/featured-projects','/blog','/contact','/faq'],true)){require __DIR__.'/app-php/public/page.php';exit;}
if(preg_match('#^/admin(?:/.*)?$#',$path)){
 /* serve uploaded assets */
 if(preg_match('#^/uploads/([a-z]+)/([a-zA-Z0-9._-]+)$#',$path,$m)){
  $f=__DIR__.'/uploads/'.$m[1].'/'.$m[2];
  if(is_file($f)){$ext=strtolower(pathinfo($f,PATHINFO_EXTENSION));$mimes=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','mp4'=>'video/mp4','webm'=>'video/webm'];header('Content-Type:'.($mimes[$ext]??'application/octet-stream'));header('Content-Length:'.filesize($f));header('Cache-Control:public,max-age=86400');readfile($f);exit;}
 }
 require __DIR__.'/app-php/admin/index.php';exit;
}
if(str_starts_with($path,'/dashboard/')){require __DIR__.'/app-php/user/section.php';exit;}
/* Serve uploaded files (images/videos) */
if(preg_match('#^/uploads/([a-z]+)/([a-zA-Z0-9._-]+)$#',$path,$m)){
 $f=__DIR__.'/uploads/'.$m[1].'/'.$m[2];
 if(is_file($f)){$ext=strtolower(pathinfo($f,PATHINFO_EXTENSION));$mimes=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','mp4'=>'video/mp4','webm'=>'video/webm'];header('Content-Type:'.($mimes[$ext]??'application/octet-stream'));header('Content-Length:'.filesize($f));header('Cache-Control:public,max-age=86400');readfile($f);exit;}
}
http_response_code(404);echo '<!doctype html><meta name="viewport" content="width=device-width"><h1>404 - Page Not Found</h1><a href="/">Go Home</a>';
