<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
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
    $f=take_flash();$u=current_user();$css=APP_ROOT.'/ui.css';$adminArea=str_starts_with(trim(app_request_path(),'/'),'admin');
    if($adminArea && $u && is_admin($u)){
      admin_shell_start($title,$u,$f);return;
    }else{
      $nav = $u
        ? '<a href="/dashboard">Overview</a><a href="/dashboard#wallet">Wallet</a><a href="/dashboard#available-plans">All plans</a><a href="/dashboard/investments">Investments</a><a href="/dashboard/referral">Referrals</a><a href="/dashboard/kyc">KYC</a><a href="/dashboard/support">Support</a><form method="post" action="/logout" style="display:inline">'.csrf_field().'<button class="btn" type="submit">Logout</button></form>'
        : '<a href="/">Home</a><a href="/plans">Plans</a><a href="/login">Login</a><a href="/register">Register</a>';
      echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f8fafc"><title>'.e($title).' | Vanguard</title><style>'.(is_file($css)?file_get_contents($css):'body{font-family:Arial;background:#f8fafc;color:#0f172a}').'</style></head><body><header class="top"><a class="brand" href="/">Vanguard <small>GROUP</small></a><nav>'.$nav.'</nav></header><main class="wrap">';
    }
    if($f)echo '<div class="alert '.e($f['type']).'">'.e($f['message']).'</div>';
}
if(app_base_path()!==''){ob_start(static function(string $html):string{$base=app_base_path();return preg_replace_callback('/\\b(href|action|src)="\\/(?!\\/)([^"]*)"/i',static fn(array $m):string=>($m[2]===ltrim($base,'/')||str_starts_with($m[2],ltrim($base,'/').'/')||str_starts_with($m[2],ltrim($base,'/').'?'))?$m[0]:$m[1].'="'.$base.'/'.$m[2].'"',$html)??$html;});}

function page_end():void {
    $adminArea=str_starts_with(trim(app_request_path(),'/'),'admin');
    if($adminArea&&!empty($GLOBALS['_vg_admin_shell'])){
        echo '</div><footer class="admin-footer">&copy; '.date('Y').' Vanguard Group | Admin console</footer></div><script>'
            .'(function(){var b=document.body,t=localStorage.getItem("vg_admin_theme")||"dark";function ap(x){document.documentElement.setAttribute("data-theme",x);var i=document.getElementById("themeBtn");if(i)i.textContent=x==="dark"?"\u{1F319}":"☀️"}ap(t);'
            .'window.toggleTheme=function(){t=t==="dark"?"light":"dark";try{localStorage.setItem("vg_admin_theme",t)}catch(e){}ap(t)};'
            .'window.toggleSb=function(){document.getElementById("sidebar").classList.toggle("open");document.getElementById("sbOverlay").classList.toggle("open")};})();'
            .'</script></body></html>';
        return;
    }
    echo '</main><footer class="foot">&copy; '.date('Y').' Vanguard Group</footer></body></html>';
}

/* Admin console shell — markup/tokens mirror preview-admin.html */
function admin_shell_start(string $title,array $u,?array $flash):void {
    $GLOBALS['_vg_admin_shell']=true;
    $css=APP_ROOT.'/admin-ui.css';
    $cnt=static function(string $sql):int{try{return (int)db()->query($sql)->fetchColumn();}catch(Throwable $e){return 0;}};
    $badge=[
        'users'=>[$cnt("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),'green'],
        'kyc'=>[$cnt("SELECT COUNT(*) FROM users WHERE kyc_status IN ('submitted')"),''],
        'banks'=>[$cnt("SELECT COUNT(*) FROM user_bank_accounts WHERE is_verified=0 AND deleted_at IS NULL AND account_number IS NOT NULL"),''],
        'deposits'=>[$cnt("SELECT COUNT(*) FROM deposits WHERE status IN ('pending','processing')"),''],
        'withdrawals'=>[$cnt("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','approved')"),''],
        'investments'=>[$cnt("SELECT COUNT(*) FROM investments WHERE status='pending'"),''],
        'tickets'=>[$cnt("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')"),''],
        'leads'=>[$cnt("SELECT COUNT(*) FROM leads WHERE status='new'"),'green'],
    ];
    $groups=[
        'Main'=>[['dashboard','Overview','▦'],['homepage','Homepage','⊞']],
        'Investors'=>[['users','Users','♙'],['kyc','KYC Review','✓'],['banks','Bank Accounts','🏦']],
        'Finance'=>[['deposits','Deposits','↓'],['withdrawals','Withdrawals','↑'],['investments','Investments','◉'],['payouts','ROI Payouts','₹']],
        'Content'=>[['plans','Plans','◈'],['projects','Projects','▤'],['posts','Posts','✎'],['reports','Reports','▥'],['videos','Videos','▷'],['testimonials','Testimonials','★'],['faqs','FAQs','?'],['cities','Cities','⌖']],
        'Support'=>[['notifications','Broadcast','📣'],['tickets','Tickets','✉'],['leads','Leads','⌁'],['settings','Settings','⚙']],
    ];
    $active=basename(trim(app_request_path(),'/'));if($active==='admin'||$active==='')$active='dashboard';
    $titles=['dashboard'=>'Overview'];foreach($groups as $g)foreach($g as $it)$titles[$it[0]]=$it[1];
    $pageTitle=$titles[$active]??$title;
    $nav='';
    foreach($groups as $label=>$items){
        $nav.='<div class="sb-label">'.e($label).'</div>';
        foreach($items as $it){
            $b=$badge[$it[0]]??null;
            $nav.='<a class="sb-link'.($active===$it[0]?' active':'').'" href="/admin'.($it[0]==='dashboard'?'':'/'.$it[0]).'"><span class="ic">'.$it[2].'</span> '.e($it[1]).($b&&$b[0]>0?' <span class="sb-badge '.$b[1].'">'.(int)$b[0].'</span>':'').'</a>';
        }
    }
    $initials=strtoupper(mb_substr(preg_replace('/[^A-Za-z ]/','',(string)($u['name']??'A')),0,1).(preg_match('/\s(\w)/',(string)($u['name']??''),$m)?strtoupper($m[1]):''));
    echo '<!DOCTYPE html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($pageTitle).' — Vanguard Admin</title>'
        .'<script>try{document.documentElement.setAttribute("data-theme",localStorage.getItem("vg_admin_theme")||"dark")}catch(e){}</script>'
        .'<style>'.(is_file($css)?file_get_contents($css):'').'</style></head><body>'
        .'<aside class="sidebar" id="sidebar"><div class="sb-brand"><a class="logo" href="/admin">Vanguard<em>GROUP</em></a><div class="role">'.e(is_super_admin($u)?'Super Admin Panel':'Admin Panel').'</div></div>'
        .'<nav class="sb-nav">'.$nav.'</nav>'
        .'<div class="sb-footer"><div class="sb-user"><div class="sb-av">'.e($initials?:'A').'</div><div><div class="sb-name">'.e($u['name']??'Administrator').'</div><div class="sb-email">'.e($u['email']??'').'</div></div></div>'
        .'<form method="post" action="/logout?to=admin">'.csrf_field().'<button type="submit" class="sb-logout">← Logout</button></form></div></aside>'
        .'<div class="sb-overlay" id="sbOverlay" onclick="toggleSb()"></div>'
        .'<div class="main"><div class="topbar"><div class="topbar-left"><button type="button" class="icon-btn menu-btn" onclick="toggleSb()" aria-label="Menu">☰</button><h1 id="pageTitle">'.e($pageTitle).'</h1></div>'
        .'<div class="topbar-right"><button type="button" class="icon-btn" id="themeBtn" onclick="toggleTheme()" title="Toggle theme">🌙</button>'
        .'<a href="/admin/tickets" class="icon-btn" title="Notifications">🔔</a>'
        .'<a href="/" class="btn btn-outline" target="_blank" rel="noopener">🌐 View Site</a>'
        .'<a href="/dashboard" class="btn btn-outline" target="_blank" rel="noopener">👤 User View</a>'
        .'<a href="/admin/homepage" class="btn btn-gold">✏ Edit Homepage</a></div></div>'
        .'<div class="content admin-content">';
    if($flash)echo '<div class="flash '.e($flash['type']==='error'?'error':($flash['type']==='success'?'success':'warning')).'">'.($flash['type']==='success'?'✓ ':'').e($flash['message']).'</div>';
}

function is_super_admin(array $u):bool { try{$q=db()->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.slug='super-admin' LIMIT 1");$q->execute([$u['id']]);return(bool)$q->fetchColumn();}catch(Throwable $e){return false;} }

/* Idempotent schema repair — adds columns the application code relies on. Runs once per session. */
function ensure_schema():void {
    if(!empty($_SESSION['_schema_ok']))return;
    try{
        $pdo=db();
        $has=static function(string $t,string $c)use($pdo):bool{$q=$pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$q->execute([$t,$c]);return(bool)$q->fetchColumn();};
        if(!$has('deposits','bank_ref_number'))$pdo->exec("ALTER TABLE deposits ADD COLUMN bank_ref_number VARCHAR(100) NULL AFTER utr_number");
        if(!$has('withdrawals','payout_method'))$pdo->exec("ALTER TABLE withdrawals ADD COLUMN payout_method VARCHAR(10) NOT NULL DEFAULT 'bank' AFTER type");
        if(!$has('user_bank_accounts','upi_id'))$pdo->exec("ALTER TABLE user_bank_accounts ADD COLUMN upi_id VARCHAR(100) NULL");
        foreach(['crypto_wallet_address'=>'VARCHAR(100) NULL','crypto_wallet_type'=>"ENUM('trust_wallet','metamask','other') NULL",'crypto_wallet_linked_at'=>'TIMESTAMP NULL','last_login_at'=>'TIMESTAMP NULL','last_login_ip'=>'VARCHAR(45) NULL'] as $c=>$def)if(!$has('users',$c))$pdo->exec("ALTER TABLE users ADD COLUMN $c $def");
        $pdo->exec("ALTER TABLE user_bank_accounts MODIFY account_number VARCHAR(30) NULL, MODIFY ifsc_code VARCHAR(15) NULL, MODIFY bank_name VARCHAR(150) NULL");
        ensure_schema_extra($pdo,$has);
        $_SESSION['_schema_ok']=1;
    }catch(Throwable $e){error_log('Vanguard ensure_schema: '.$e->getMessage());}
}

/* Site/payment settings helper (settings table: group,key,value) */
function setting(string $group,string $key,string $default=''):string {
    static $cache=[];
    if(!isset($cache[$group])){$cache[$group]=[];try{$q=db()->prepare("SELECT `key`,`value` FROM settings WHERE `group`=?");$q->execute([$group]);foreach($q->fetchAll() as $r)$cache[$group][$r['key']]=(string)$r['value'];}catch(Throwable $e){}}
    $v=$cache[$group][$key]??'';return $v!==''?$v:$default;
}
function app_origin():string { $b=rtrim((string)app_config('app.base_url',''),'/'); if($b!=='')return $b; return ((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost').app_base_path(); }
/* Credit a wallet and record the transaction. Must be called inside a DB transaction. */
function wallet_credit(int $userId,string $type,float $amount,string $category,string $narration,?int $refId=null,?string $refType=null,?int $by=null):void {
    $pdo=db();
    $pdo->prepare("INSERT INTO wallets(user_id,wallet_type,balance,locked_balance,total_credited,total_debited,currency,is_active,created_at,updated_at) VALUES(?,?,0,0,0,0,'INR',1,NOW(),NOW()) ON DUPLICATE KEY UPDATE is_active=1")->execute([$userId,$type]);
    $q=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type=? FOR UPDATE");$q->execute([$userId,$type]);$w=$q->fetch();
    $before=(float)$w['balance'];$after=round($before+$amount,2);
    $pdo->prepare("UPDATE wallets SET balance=?,total_credited=total_credited+?,updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format($amount,2,'.',''),$w['id']]);
    $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,narration,status,performed_by,ip_address,created_at,updated_at) VALUES(?,?,?,?,'credit',?,?,?,?,?,?,?,?,'completed',?,?,NOW(),NOW())")
        ->execute(['VG-TXN-'.strtoupper(bin2hex(random_bytes(5))),$userId,$w['id'],$type,$category,number_format($amount,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$refType,$refId,$narration,$narration,$by,$_SERVER['REMOTE_ADDR']??null]);
}
/* Where to send the user after a form handler finishes; only internal dashboard URLs are honoured. */
function back_url(string $default):string { $b=(string)($_POST['back']??''); return preg_match('#^/dashboard(\?s=[a-z]+(&tab=[a-z]+)?)?$#',$b)?$b:$default; }
/* Debit a wallet and record the transaction. Must be called inside a DB transaction. Throws if funds are insufficient. */
function wallet_debit(int $userId,string $type,float $amount,string $category,string $narration,?int $refId=null,?string $refType=null,?int $by=null):void {
    $pdo=db();
    $q=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type=? AND is_active=1 FOR UPDATE");$q->execute([$userId,$type]);$w=$q->fetch();
    if(!$w||(float)$w['balance']+0.00001<$amount)throw new RuntimeException('Insufficient '.$type.' wallet balance (available ₹'.number_format((float)($w['balance']??0),2).'). Approve the investor\'s deposit first.');
    $before=(float)$w['balance'];$after=round($before-$amount,2);
    $pdo->prepare("UPDATE wallets SET balance=?,total_debited=total_debited+?,updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format($amount,2,'.',''),$w['id']]);
    $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,narration,status,performed_by,ip_address,created_at,updated_at) VALUES(?,?,?,?,'debit',?,?,?,?,?,?,?,?,'completed',?,?,NOW(),NOW())")
        ->execute(['VG-TXN-'.strtoupper(bin2hex(random_bytes(5))),$userId,$w['id'],$type,$category,number_format($amount,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$refType,$refId,$narration,$narration,$by,$_SERVER['REMOTE_ADDR']??null]);
}
require_once __DIR__.'/helpers.php';
