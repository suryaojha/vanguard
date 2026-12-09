<?php
/*
 * VANGUARD GROUP — SETUP CHECKER
 * Visit this page once after uploading to verify your server is configured correctly.
 * DELETE this file immediately after checking — it exposes server info.
 */
declare(strict_types=1);
$ok=true;
function row(string $label,bool $pass,string $note=''):void {
    echo '<tr><td>'.htmlspecialchars($label).'</td><td style="color:'.($pass?'#059669':'#dc2626').'">'.($pass?'✓ OK':'✗ FAIL').'</td><td style="color:#64748b;font-size:.85rem">'.htmlspecialchars($note).'</td></tr>';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vanguard Setup Check</title>
<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;padding:2rem;max-width:860px;margin:0 auto}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)}
th{background:#0f172a;color:#fff;padding:.7rem 1rem;text-align:left;font-size:.8rem;text-transform:uppercase;letter-spacing:.06em}
td{padding:.75rem 1rem;border-bottom:1px solid #f1f5f9;vertical-align:top}
tr:last-child td{border-bottom:none}
h1{font-size:1.4rem;font-weight:900;margin-bottom:1.5rem}
.warn{background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:1rem;margin-top:1.5rem;font-size:.9rem}
.box{background:#fff;border-radius:10px;padding:1.5rem;margin-top:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,.08)}
pre{background:#f1f5f9;padding:1rem;border-radius:6px;overflow:auto;font-size:.8rem}
</style></head><body>
<h1>Vanguard Group — Server Setup Check</h1>
<div class="warn">⚠ <strong>Delete this file immediately after use.</strong> It reveals server configuration details.</div>
<br>
<table><tr><th>Check</th><th>Status</th><th>Notes</th></tr>
<?php
/* PHP Version */
row('PHP version ≥ 8.0', PHP_MAJOR_VERSION>=8, 'Running PHP '.PHP_VERSION);

/* Required extensions */
foreach(['pdo','pdo_mysql','json','mbstring','openssl','session','fileinfo'] as $ext) {
    row('PHP extension: '.$ext, extension_loaded($ext), extension_loaded($ext)?'Loaded':'Install via cPanel PHP Selector');
}

/* config.php */
$cfgFile=__DIR__.'/config.php';
$cfgOk=is_file($cfgFile);
row('config.php exists', $cfgOk, $cfgOk?'Found':'Upload config.php with your DB credentials');

if($cfgOk){
    $cfg=require $cfgFile;
    $dbName=(string)($cfg['database']['name']??'');
    $dbUser=(string)($cfg['database']['username']??'');
    $dbPass=(string)($cfg['database']['password']??'');
    $dbHost=(string)($cfg['database']['host']??'localhost');
    row('config.php: database.name set', $dbName!=='', $dbName!==''?$dbName:'Edit config.php — set your cPanel DB name');
    row('config.php: database.username set', $dbUser!==''&&$dbUser!=='root', $dbUser!==''&&$dbUser!=='root'?$dbUser:'Still set to "root" — change to your cPanel DB user');
    row('config.php: database.password set', $dbPass!=='', $dbPass!==''?'Password is set':'Add your cPanel DB password');
    row('config.php: debug is OFF', empty($cfg['app']['debug']), empty($cfg['app']['debug'])?'Good':'Set debug=>false before going live');
    /* Try DB connection */
    if($dbName!==''&&$dbUser!=='') {
        try {
            $pdo=new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",$dbUser,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            row('Database connection', true, 'Connected to '.$dbName.' on '.$dbHost);
            /* Check tables */
            $tables=$pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $need=['users','wallets','investments','plans','deposits','withdrawals','settings'];
            $missing=array_diff($need,$tables);
            row('Required tables exist', empty($missing), empty($missing)?count($tables).' tables found':'Missing: '.implode(', ',$missing).' — import vanguard-cpanel.sql via phpMyAdmin');
            /* Check admin user */
            $adminCount=$pdo->query("SELECT COUNT(*) FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.name IN ('admin','super-admin','Admin')")->fetchColumn();
            row('Admin user exists', (int)$adminCount>0, (int)$adminCount>0?$adminCount.' admin(s) found':'No admin — import SQL or add via phpMyAdmin');
        } catch(Exception $e) {
            row('Database connection', false, $e->getMessage());
        }
    } else {
        row('Database connection', false, 'Set DB credentials in config.php first');
    }
}

/* Writable directories */
foreach(['uploads/images','uploads/videos','uploads/documents'] as $dir) {
    $full=__DIR__.'/'.$dir;
    if(!is_dir($full)) @mkdir($full,0755,true);
    row('Directory writable: '.$dir, is_writable($full), is_writable($full)?'OK':'Run: chmod 755 '.$dir);
}

/* .htaccess */
$htOk=is_file(__DIR__.'/.htaccess');
row('.htaccess present', $htOk, $htOk?'Found':'Upload .htaccess from the repo');

/* mod_rewrite */
row('mod_rewrite available', function_exists('apache_get_modules')?in_array('mod_rewrite',apache_get_modules()):true, 'If routing breaks, ask DVHosting to enable mod_rewrite');
?>
</table>

<div class="box">
<h3 style="margin-top:0;font-size:1rem">config.php for DVHosting — fill in your values:</h3>
<pre>&lt;?php
return [
    'app' =&gt; [
        'debug'    =&gt; false,
        'base_url' =&gt; 'https://YOURDOMAIN.COM',
        'timezone' =&gt; 'Asia/Kolkata',
    ],
    'database' =&gt; [
        'host'     =&gt; 'localhost',
        'port'     =&gt; 3306,
        'name'     =&gt; 'cpanelusername_vanguard',
        'username' =&gt; 'cpanelusername_vanguard',
        'password' =&gt; 'YOUR_DB_PASSWORD',
        'charset'  =&gt; 'utf8mb4',
    ],
];</pre>
<p style="font-size:.85rem;color:#64748b">Replace <code>cpanelusername</code> with your actual cPanel username (e.g. <code>dvhost1</code> → DB name: <code>dvhost1_vanguard</code>). Create the DB and user in cPanel → MySQL Databases first.</p>
</div>

<div class="box">
<h3 style="margin-top:0;font-size:1rem">Quick Deploy Checklist</h3>
<ol style="font-size:.9rem;line-height:2;color:#334155">
<li>Upload all files to <code>public_html/</code> (or your domain root)</li>
<li>cPanel → MySQL Databases → create DB <code>CPANELUSER_vanguard</code> + user with ALL PRIVILEGES</li>
<li>phpMyAdmin → import <code>database/vanguard-cpanel.sql</code></li>
<li>Edit <code>config.php</code> on server: set DB name/user/pass, debug=false, base_url=your domain</li>
<li>Create <code>uploads/images</code>, <code>uploads/videos</code>, <code>uploads/documents</code> folders, set chmod 755</li>
<li>Visit <code>yourdomain.com/admin</code> → login: <code>admin@vanguardgroup.in</code> / <code>Admin@123456</code></li>
<li>Change admin password immediately in admin panel</li>
<li><strong>Delete this setup-check.php file!</strong></li>
</ol>
</div>

<p style="font-size:.8rem;color:#94a3b8;margin-top:2rem">© Vanguard Group · Setup checker — delete after use</p>
</body></html>
