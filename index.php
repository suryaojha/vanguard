<?php
declare(strict_types=1);
require __DIR__.'/app-php/bootstrap.php';
$path=app_request_path();
$path=rtrim($path,'/') ?: '/';
$routes=[
 '/login'=>'auth/login.php','/login.php'=>'auth/login.php','/register'=>'auth/register.php','/logout'=>'auth/logout.php',
 '/dashboard'=>'user/dashboard.php','/admin'=>'admin/index.php','/plans'=>'public/plans.php',
 '/dashboard/investments'=>'user/section.php','/dashboard/wallet'=>'user/section.php',
 '/dashboard/referral'=>'user/section.php','/dashboard/support'=>'user/section.php',
 '/dashboard/kyc'=>'user/section.php','/dashboard/deposit'=>'user/section.php',
 '/dashboard/withdrawal'=>'user/section.php','/dashboard/profile'=>'user/profile.php',
 '/dashboard/notifications'=>'user/notifications.php','/dashboard/videos'=>'user/videos.php','/videos'=>'user/videos.php','/notifications'=>'user/notifications.php'
];
if($path==='/'){ $html=file_get_contents(__DIR__.'/index.html') ?: '<h1>Vanguard</h1>';
 $fix='<style id="vanguard-fixed-mobile-header">.nav{position:fixed!important;top:0!important;left:0;right:0;width:100%;z-index:9999;padding-top:env(safe-area-inset-top)}body{padding-top:60px}.nav-inner{min-height:60px}.nav-links{max-width:100%;overflow-x:auto;scrollbar-width:none}@media(max-width:760px){.nav-inner{padding:0 12px}.nav-links{gap:2px}.nav-a{padding:7px 8px;font-size:.72rem}.nav-ctas{gap:4px;margin-left:4px}.nav-ctas .btn{padding:7px 9px;font-size:.72rem}}html{scroll-padding-top:76px}</style>';
 $html=str_replace('</head>',$fix.'</head>',$html);
 $html=preg_replace_callback('/<form method="post" action="\\/(register|login)"([^>]*)>/i',static function(array $m):string {
   return $m[0] . csrf_field();
 },$html) ?? $html;
 echo $html;exit;
}
if(isset($routes[$path])){require __DIR__.'/app-php/'.$routes[$path];exit;}
if(preg_match('#^/plans/([a-z0-9-]+)$#i',$path,$m)){$_GET['slug']=$m[1];require __DIR__.'/app-php/public/plans.php';exit;}
if(in_array($path,['/about','/nagpur','/featured-projects','/blog','/contact','/faq'],true)){require __DIR__.'/app-php/public/page.php';exit;}
if(preg_match('#^/admin(?:/.*)?$#',$path)){require __DIR__.'/app-php/admin/index.php';exit;}
if(str_starts_with($path,'/dashboard/')){require __DIR__.'/app-php/user/section.php';exit;}
http_response_code(404);echo '<!doctype html><meta name="viewport" content="width=device-width"><h1>404</h1><a href="/">Home</a>';
