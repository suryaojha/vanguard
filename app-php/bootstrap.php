<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$configFile = APP_ROOT . '/config.php';
if (!is_file($configFile)) { http_response_code(500); exit('Application setup incomplete: create config.php from the provided template and enter database details.'); }
$config = require $configFile;
if (!is_array($config)) { http_response_code(500); exit('Invalid config.php file.'); }
date_default_timezone_set((string)($config['app']['timezone'] ?? 'Asia/Kolkata'));
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function app_config(string $key,mixed $default=null):mixed { global $config; $value=$config; foreach(explode('.',$key) as $part){if(!is_array($value)||!array_key_exists($part,$value))return $default;$value=$value[$part];}return $value; }
function db():PDO {
    static $pdo=null; if($pdo instanceof PDO)return $pdo;
    $host=(string)app_config('database.host','localhost');
    $port=(int)app_config('database.port',3306);
    $name=(string)app_config('database.name','');
    $user=(string)app_config('database.username','');
    $pass=(string)app_config('database.password','');
    $charset=(string)app_config('database.charset','utf8mb4');
    if($name===''||$user===''){
        throw new RuntimeException('Database not configured: edit database.name and database.username in config.php on your server.');
    }
    try {
        $pdo=new PDO("mysql:host={$host};port={$port};dbname={$name};charset={$charset}",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    } catch(PDOException $e) {
        $debug=app_config('app.debug',false);
        $msg=$debug ? 'Database connection failed: '.$e->getMessage() : 'Database connection failed. Please check your config.php credentials on the server.';
        throw new RuntimeException($msg);
    }
    return $pdo;
}
function app_base_path():string { static $base=null;if($base!==null)return $base;$script=str_replace('\\','/',(string)($_SERVER['SCRIPT_NAME']??'/index.php'));$dir=rtrim(str_replace('\\','/',dirname($script)),'/.');$base=($dir===''||$dir==='/')?'':$dir;return $base; }
function app_request_path():string { $path=(string)(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');$base=app_base_path();if($base!==''&&($path===$base||str_starts_with($path,$base.'/')))$path=substr($path,strlen($base))?:'/';return '/'.ltrim($path,'/'); }
function app_url(string $path='/'):string { return app_base_path().'/'.ltrim($path,'/'); }
function e(mixed $v):string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrf_token():string { if(empty($_SESSION['_csrf']))$_SESSION['_csrf']=bin2hex(random_bytes(32));return $_SESSION['_csrf']; }
function csrf_field():string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf():void { if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['_csrf']??'',(string)($_POST['_csrf']??''))){http_response_code(419);exit('Session expired. Refresh and try again.');} }
function flash(string $message,string $type='info'):void { $_SESSION['_flash']=['message'=>$message,'type'=>$type]; }
function take_flash():?array { $f=$_SESSION['_flash']??null;unset($_SESSION['_flash']);return $f; }
function redirect(string $url):never { if(str_starts_with($url,'/')&&!str_starts_with($url,'//'))$url=app_url($url);header('Location: '.$url);exit; }
function current_user():?array { if(empty($_SESSION['user_id']))return null;$q=db()->prepare("SELECT id,name,email,mobile,pan_number,aadhaar_number,date_of_birth,gender,city,state,address,pincode,referral_code,kyc_status,status FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1");$q->execute([$_SESSION['user_id']]);$u=$q->fetch();return $u?:null; }
function require_login():array { $u=current_user();if(!$u){flash('Please sign in to continue.','warning');redirect('/login');}return $u; }
function is_admin(array $u):bool { $q=db()->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND (r.name IN ('super-admin','admin') OR r.slug IN ('super-admin','admin')) LIMIT 1");$q->execute([$u['id']]);return(bool)$q->fetchColumn(); }
function page_start(string $title):void {
    $f=take_flash();$u=current_user();$css=APP_ROOT.'/app-php/ui.css';$adminArea=str_starts_with(trim(app_request_path(),'/'),'admin');
    if($adminArea && $u && is_admin($u)){
      $items=[['dashboard','Overview','#'],['homepage','Homepage','H'],['users','Users','U'],['kyc','KYC','K'],['deposits','Deposits','D'],['withdrawals','Withdrawals','W'],['payouts','ROI Payouts','P'],['plans','Plans','PL'],['projects','Projects','PR'],['testimonials','Reviews','T'],['faqs','FAQs','F'],['videos','Videos','V'],['tickets','Support','S'],['leads','Leads','L'],['settings','Settings','G']];
      $active=basename(trim(app_request_path(),'/'));if($active==='admin'||$active==='')$active='dashboard';
      $nav='<aside class="admin-sidebar"><a class="admin-brand" href="/admin"><span>V</span><b>Vanguard<small>ADMIN CONSOLE</small></b></a><div class="admin-side-label">WORKSPACE</div>';
      foreach($items as $it){$nav.='<a class="admin-side-link'.($active===$it[0]?' active':'').'" href="/admin/'.$it[0].'"><i>'.$it[2].'</i><span>'.e($it[1]).'</span></a>';}
      $nav.='<div class="admin-side-bottom"><a href="/dashboard">Customer view &rarr;</a><form method="post" action="/logout">'.csrf_field().'<button type="submit">Sign out</button></form></div></aside>';
      echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f8fafc"><title>'.e($title).' | Vanguard Admin</title><style>'.(is_file($css)?file_get_contents($css):'').'</style></head><body class="admin-app"><div class="admin-shell">'.$nav.'<div class="admin-main"><header class="admin-topbar"><div><span class="admin-top-kicker">VANGUARD GROUP</span><strong>'.e($title).'</strong></div><div class="admin-top-actions"><span>'.e($u['name']??'Administrator').'</span><a href="/">View website &rarr;</a></div></header><main class="wrap admin-content">';
    }else{
      $nav = $u
        ? '<a href="/dashboard">Overview</a><a href="/dashboard#wallet">Wallet</a><a href="/dashboard#available-plans">All plans</a><a href="/dashboard/investments">Investments</a><a href="/dashboard/referral">Referrals</a><a href="/dashboard/kyc">KYC</a><a href="/dashboard/support">Support</a><form method="post" action="/logout" style="display:inline">'.csrf_field().'<button class="btn" type="submit">Logout</button></form>'
        : '<a href="/">Home</a><a href="/plans">Plans</a><a href="/login">Login</a><a href="/register">Register</a>';
      echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f8fafc"><title>'.e($title).' | Vanguard</title><style>'.(is_file($css)?file_get_contents($css):'body{font-family:Arial;background:#f8fafc;color:#0f172a}').'</style></head><body><header class="top"><a class="brand" href="/">Vanguard <small>GROUP</small></a><nav>'.$nav.'</nav></header><main class="wrap">';
    }
    if($f)echo '<div class="alert '.e($f['type']).'">'.e($f['message']).'</div>';
}
function page_end():void { $adminArea=str_starts_with(trim(app_request_path(),'/'),'admin'); if($adminArea)echo '</main><footer class="admin-footer">&copy; '.date('Y').' Vanguard Group | Admin console</footer></div></div></body></html>'; else echo '</main><footer class="foot">&copy; '.date('Y').' Vanguard Group</footer></body></html>'; }
if(app_base_path()!==''){ob_start(static function(string $html):string{$base=app_base_path();return preg_replace_callback('/\\b(href|action|src)="\\/(?!\\/)([^"]*)"/i',static fn(array $m):string=>$m[1].'="'.$base.'/'.$m[2].'"',$html)??$html;});}
