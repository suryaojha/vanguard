<?php
declare(strict_types=1);
/* Dedicated administrator sign-in — served at /admin/login */
ensure_schema();
$u=current_user();
if($u&&is_admin($u))redirect('/admin');

/* Self-heal: the original SQL seed shipped a bcrypt hash that does not match the documented
   default password. If the seeded admin row still carries that exact broken hash and the
   documented default password is entered, store a correct hash. */
const VG_BROKEN_SEED_HASH='$2y$12$G0h7EXpXH3Ke4Z2cIE8r2.RVfumk5sI1QLVDpKvWoVKaM5kZfCKJi';
const VG_DEFAULT_ADMIN_PASSWORD='Admin@123456';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $identity=trim((string)($_POST['identity']??''));
    $password=(string)($_POST['password']??'');
    $fail=static function(string $m):never{usleep(300000);flash($m,'error');redirect('/admin/login');};
    if($identity===''||$password==='')$fail('Enter your admin email and password.');
    $q=db()->prepare("SELECT id,password,status FROM users WHERE (email=? OR mobile=?) AND deleted_at IS NULL LIMIT 1");
    $q->execute([strtolower($identity),$identity]);$row=$q->fetch();
    if(!$row)$fail('Invalid admin credentials.');
    $stored=(string)$row['password'];
    $ok=password_verify($password,$stored);
    if(!$ok&&hash_equals(VG_BROKEN_SEED_HASH,$stored)&&hash_equals(VG_DEFAULT_ADMIN_PASSWORD,$password)){
        db()->prepare("UPDATE users SET password=?,updated_at=NOW() WHERE id=?")->execute([password_hash($password,PASSWORD_DEFAULT),$row['id']]);
        $ok=true;
    }
    if(!$ok)$fail('Invalid admin credentials.');
    if($row['status']!=='active')$fail('This admin account is not active.');
    if(!is_admin(['id'=>$row['id']]))$fail('This account does not have administrator access.');
    session_regenerate_id(true);
    $_SESSION['user_id']=(int)$row['id'];
    db()->prepare("UPDATE users SET last_login_at=NOW(),last_login_ip=? WHERE id=?")->execute([$_SERVER['REMOTE_ADDR']??null,$row['id']]);
    redirect('/admin');
}
$flash=take_flash();
?><!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Admin Sign In — Vanguard Group</title>
<script>try{document.documentElement.setAttribute('data-theme',localStorage.getItem('vg_admin_theme')||'dark')}catch(e){}</script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#060b17;--card:#111c30;--panel:#0e1a2d;--text:#f1f5ff;--muted:#7a8fa8;--border:rgba(255,255,255,.08);--gold:#f0c66b;--gold-light:rgba(240,198,107,.1);--gold-border:rgba(240,198,107,.25);--error:#f87171;--success:#10b981}
[data-theme="light"]{--bg:#f4f7fb;--card:#fff;--panel:#f1f5fb;--text:#0f172a;--muted:#5a6a85;--border:rgba(0,0,0,.09);--gold:#c8973a;--gold-light:rgba(200,151,58,.08);--gold-border:rgba(200,151,58,.25)}
body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.25rem;font-size:14px;line-height:1.5}
a{color:inherit;text-decoration:none}
.wrap{width:100%;max-width:400px}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:2rem;box-shadow:0 24px 60px rgba(0,0,0,.35)}
.logo{text-align:center;margin-bottom:1.5rem}
.logo b{font-size:24px;font-weight:900;letter-spacing:-.6px}
.logo b em{color:var(--gold);font-style:normal;font-size:8px;letter-spacing:2.5px;margin-left:3px}
.logo p{font-size:.68rem;color:var(--muted);letter-spacing:.14em;text-transform:uppercase;margin-top:.35rem;font-weight:700}
h1{font-size:1.25rem;font-weight:900;letter-spacing:-.03em;margin-bottom:.2rem}
.sub{font-size:.8rem;color:var(--muted);margin-bottom:1.25rem}
label{display:block;font-size:.68rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.35rem}
.fg{margin-bottom:1rem}
input{width:100%;padding:.8rem .95rem;background:var(--panel);border:1px solid var(--border);border-radius:10px;color:var(--text);font:inherit;font-size:.9rem;outline:none;transition:border .2s}
input:focus{border-color:var(--gold)}
.eye{position:relative}.eye input{padding-right:3.4rem}
.eye button{position:absolute;right:.5rem;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;font:700 .72rem inherit;padding:.4rem .5rem}
.eye button:hover{color:var(--gold)}
.btn{width:100%;padding:.9rem;background:var(--gold);color:#0a0a0a;border:none;border-radius:10px;font:800 .9rem/1 inherit;cursor:pointer;margin-top:.4rem;transition:.2s}
.btn:hover{opacity:.9;transform:translateY(-1px)}
.flash{padding:.75rem 1rem;border-radius:9px;font-size:.82rem;margin-bottom:1rem;background:rgba(248,113,113,.08);border:1px solid rgba(248,113,113,.22);color:var(--error)}
.flash.success{background:rgba(16,185,129,.08);border-color:rgba(16,185,129,.22);color:var(--success)}
.foot{text-align:center;margin-top:1.1rem;font-size:.75rem;color:var(--muted)}
.foot a{color:var(--gold);font-weight:700}
.lock{display:inline-flex;align-items:center;gap:.35rem;background:var(--gold-light);border:1px solid var(--gold-border);color:var(--gold);font-size:.62rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:.25rem .6rem;border-radius:20px;margin-bottom:1rem}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="logo"><b>Vanguard<em>GROUP</em></b><p>Admin Console</p></div>
    <span class="lock">🔒 Restricted access</span>
    <h1>Administrator sign in</h1>
    <p class="sub">Authorised Vanguard staff only.</p>
    <?php if($flash): ?><div class="flash <?=e($flash['type']==='success'?'success':'')?>"><?=e($flash['message'])?></div><?php endif; ?>
    <form method="post" action="/admin/login" autocomplete="on">
      <?=csrf_field()?>
      <div class="fg"><label for="identity">Admin email or mobile</label><input id="identity" type="text" name="identity" placeholder="admin@vanguardgroup.in" autocomplete="username" required autofocus></div>
      <div class="fg"><label for="pw">Password</label><div class="eye"><input id="pw" type="password" name="password" placeholder="Your password" autocomplete="current-password" required><button type="button" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Show':'Hide'">Show</button></div></div>
      <button class="btn" type="submit">Sign in to Admin →</button>
    </form>
    <div class="foot"><a href="/">← Back to website</a></div>
  </div>
</div>
</body>
</html>
