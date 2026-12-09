<?php
declare(strict_types=1);
/* Route register POST first — register.php has its own verify_csrf(), so don't call it twice */
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['name'])){require __DIR__.'/register.php';exit;}

verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errUrl=!empty($_POST['redirect_error'])?rtrim((string)$_POST['redirect_error'],'?&').'?modal=login':'/login';
    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($identity === '' || $password === '') { flash('Enter your email/mobile and password.','error'); redirect($errUrl); }
    $q = db()->prepare("SELECT id,password,status FROM users WHERE (email=? OR mobile=?) AND deleted_at IS NULL LIMIT 1");
    $q->execute([$identity,$identity]); $row=$q->fetch();
    if (!$row || !password_verify($password,(string)$row['password']) || $row['status']!=='active') {
        usleep(250000); flash('Invalid credentials or account not active.','error'); redirect($errUrl);
    }
    if(is_admin(['id'=>$row['id']])){flash('Administrators sign in from the separate admin console.','error');redirect('/admin/login');}
    session_regenerate_id(true); $_SESSION['user_id']=(int)$row['id'];
    db()->prepare("UPDATE users SET last_login_at=NOW(),last_login_ip=? WHERE id=?")->execute([$_SERVER['REMOTE_ADDR']??null,$row['id']]);
    redirect('/dashboard');
}

$flash = take_flash();
$flashMsg = $flash ? e($flash['message']) : '';
$flashType = $flash['type'] ?? 'info';
$ref = e($_GET['ref'] ?? '');
/* Open register tab if accessed via /register or /signup or ?tab=register */
$openRegister = str_ends_with(app_request_path(),'/register') || str_ends_with(app_request_path(),'/signup') || (($_GET['tab']??'')==='register');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign In - Vanguard Group</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,Arial,sans-serif;background:#080d19;color:#f1f5ff;min-height:100vh;display:flex;flex-direction:column}
:root{--gold:#f0c66b;--navy:#080d19;--panel:#111c30;--border:rgba(255,255,255,.08);--muted:#9aaac4;--error:#f87171;--success:#10b981}
a{color:inherit;text-decoration:none}
.nav{background:rgba(8,13,25,.95);border-bottom:1px solid var(--border);padding:0 24px;display:flex;align-items:center;justify-content:space-between;min-height:60px}
.nav-brand{font-size:20px;font-weight:900;letter-spacing:-.5px}
.nav-brand span{color:var(--gold);font-style:normal;font-size:8px;letter-spacing:2.5px;margin-left:4px;display:inline-block}
.nav-back{font-size:.8rem;color:var(--muted);display:flex;align-items:center;gap:.35rem;padding:6px 12px;border-radius:8px;border:1px solid var(--border);transition:.2s}
.nav-back:hover{color:var(--gold);border-color:rgba(240,198,107,.3)}
main{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;position:relative;overflow:hidden}
main::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 70% 50% at 50% 0%,rgba(240,198,107,.05) 0%,transparent 70%);pointer-events:none}
.auth-wrap{width:100%;max-width:420px;position:relative;z-index:1}
.auth-card{background:var(--panel);border:1px solid var(--border);border-radius:20px;padding:2.5rem;box-shadow:0 24px 60px rgba(0,0,0,.4)}
.auth-logo{text-align:center;margin-bottom:1.75rem}
.auth-logo .brand{font-size:26px;font-weight:900;letter-spacing:-.6px}
.auth-logo .brand span{color:var(--gold);font-style:normal;font-size:8px;letter-spacing:2.5px}
.auth-logo p{font-size:.78rem;color:var(--muted);margin-top:.3rem}
h1{font-size:1.4rem;font-weight:900;margin-bottom:.25rem;letter-spacing:-.03em}
.auth-sub{font-size:.82rem;color:var(--muted);margin-bottom:1.5rem}
.form-group{margin-bottom:1rem}
.form-group label{display:block;font-size:.7rem;font-weight:700;color:var(--muted);letter-spacing:.07em;text-transform:uppercase;margin-bottom:.35rem}
.form-group input{width:100%;padding:.82rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:10px;color:#f1f5ff;font:inherit;font-size:.93rem;outline:none;transition:border .2s}
.form-group input:focus{border-color:var(--gold);background:rgba(240,198,107,.03)}
.form-group input::placeholder{color:#445}
.input-eye{position:relative}
.input-eye input{padding-right:3rem}
.eye-btn{position:absolute;right:.85rem;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;font-size:.9rem;padding:.25rem}
.eye-btn:hover{color:var(--gold)}
.forgot{display:block;text-align:right;font-size:.72rem;color:var(--muted);margin-top:.3rem}
.forgot:hover{color:var(--gold)}
.btn-submit{width:100%;padding:.95rem;background:var(--gold);color:#0a0a0a;border:none;border-radius:11px;font:700 .95rem/1 inherit;cursor:pointer;transition:all .2s;margin-top:1.1rem;display:flex;align-items:center;justify-content:center;gap:.5rem}
.btn-submit:hover{background:#f9d87a;transform:translateY(-1px);box-shadow:0 6px 24px rgba(240,198,107,.3)}
.divider{display:flex;align-items:center;gap:.75rem;margin:1.25rem 0;color:var(--muted);font-size:.72rem}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}
.btn-whatsapp{width:100%;padding:.82rem;background:rgba(37,211,102,.08);border:1px solid rgba(37,211,102,.2);border-radius:11px;color:#25d366;font:600 .88rem/1 inherit;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:.5rem}
.btn-whatsapp:hover{background:rgba(37,211,102,.14)}
.auth-footer{text-align:center;margin-top:1.5rem;font-size:.82rem;color:var(--muted)}
.auth-footer a{color:var(--gold);font-weight:700}
.flash{padding:.82rem 1rem;border-radius:10px;font-size:.83rem;margin-bottom:1.1rem;display:flex;align-items:center;gap:.6rem}
.flash-error{background:rgba(248,113,113,.08);border:1px solid rgba(248,113,113,.2);color:var(--error)}
.flash-success{background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);color:var(--success)}
.auth-tabs{display:flex;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:11px;padding:4px;margin-bottom:1.5rem;gap:4px}
.tab-btn{flex:1;padding:.6rem;border-radius:8px;border:none;background:transparent;color:var(--muted);font:600 .82rem/1 inherit;cursor:pointer;transition:.2s}
.tab-btn.active{background:var(--gold);color:#0a0a0a}
.register-only{display:none}
.auth-side{margin-top:1.25rem;padding:1.1rem;background:rgba(255,255,255,.02);border:1px solid var(--border);border-radius:14px;display:flex;flex-direction:column;gap:.75rem}
.side-stat{display:flex;align-items:center;gap:.8rem}
.side-stat .ico{width:36px;height:36px;border-radius:10px;background:rgba(240,198,107,.1);display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0}
.side-stat .txt strong{display:block;font-size:.83rem;font-weight:700;color:#f1f5ff}
.side-stat .txt span{font-size:.7rem;color:var(--muted)}
@media(max-width:480px){.auth-card{padding:1.75rem 1.25rem;border-radius:16px}}
</style>
</head>
<body>
<nav class="nav">
  <a href="/" class="nav-brand">Vanguard<span>GROUP</span></a>
  <a href="/" class="nav-back">&#8592; Back to Home</a>
</nav>
<main>
  <div class="auth-wrap">
    <?php if($flashMsg): ?>
    <div class="flash flash-<?= $flashType === 'error' ? 'error' : 'success' ?>"><?= $flashMsg ?></div>
    <?php endif; ?>
    <div class="auth-card">
      <div class="auth-logo">
        <div class="brand">Vanguard<span>GROUP</span></div>
        <p>Nagpur's #1 Investment Platform</p>
      </div>
      <div class="auth-tabs">
        <button class="tab-btn active" id="tab-login" onclick="showTab('login')">Sign In</button>
        <button class="tab-btn" id="tab-register" onclick="showTab('register')">Register Free</button>
      </div>
      <!-- LOGIN -->
      <div id="loginForm">
        <h1>Welcome back</h1>
        <p class="auth-sub">Sign in to your Vanguard investor account.</p>
        <form method="post" action="/login">
          <?= csrf_field() ?>
          <input type="hidden" name="_tab" value="login">
          <div class="form-group">
            <label>Email or Mobile Number</label>
            <input type="text" name="identity" placeholder="user@vanguardgroup.in" autocomplete="username" required>
          </div>
          <div class="form-group">
            <label>Password</label>
            <div class="input-eye">
              <input type="password" name="password" id="loginPass" placeholder="Your password" autocomplete="current-password" required>
              <button type="button" class="eye-btn" onclick="togglePwd('loginPass',this)">&#128065;</button>
            </div>
            <a href="#" class="forgot">Forgot password?</a>
          </div>
          <button type="submit" class="btn-submit">&#128272; Sign In to Dashboard</button>
        </form>
        <div class="divider">or</div>
        <button class="btn-whatsapp" onclick="alert('WhatsApp OTP login - coming soon')">&#128172; Login via WhatsApp OTP</button>
      </div>
      <!-- REGISTER -->
      <div id="registerForm" class="register-only">
        <h1>Create Account</h1>
        <p class="auth-sub">Start investing in 2 minutes. No joining fee.</p>
        <form method="post" action="/register">
          <?= csrf_field() ?>
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" placeholder="Rajesh Sharma" autocomplete="name" required>
          </div>
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="rajesh@email.com" autocomplete="email" required>
          </div>
          <div class="form-group">
            <label>Mobile Number</label>
            <input type="tel" name="mobile" placeholder="9823000000" inputmode="numeric" maxlength="10" minlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits (numbers only)" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" autocomplete="tel" required>
          </div>
          <div class="form-group">
            <label>Password</label>
            <div class="input-eye">
              <input type="password" name="password" id="regPass" placeholder="Min 10 characters" autocomplete="new-password" minlength="10" required oninput="checkMatch()">
              <button type="button" class="eye-btn" onclick="togglePwd('regPass',this)">&#128065;</button>
            </div>
          </div>
          <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="password_confirm" id="regConfirm" placeholder="Re-enter password" autocomplete="new-password" minlength="10" required oninput="checkMatch()">
            <small id="matchMsg" style="font-size:.7rem;display:none;margin-top:.2rem"></small>
          </div>
          <div class="form-group">
            <label>Referral Code <span style="font-weight:400;text-transform:none">(optional)</span></label>
            <input type="text" name="referral_code" value="<?= $ref ?>" placeholder="e.g. VG10023" autocomplete="off">
          </div>
          <button type="submit" id="regBtn" class="btn-submit">&#128640; Create Free Account</button>
          <p style="font-size:.7rem;color:var(--muted);text-align:center;margin-top:.85rem;line-height:1.6">By registering you agree to our <a href="#" style="color:var(--gold)">Terms</a> and <a href="#" style="color:var(--gold)">Privacy Policy</a></p>
        </form>
      </div>
      <div class="auth-footer">
        <span id="authSwitchText">New here? <a href="#" onclick="showTab('register');return false">Create free account &#8594;</a></span>
      </div>
    </div>
    <div class="auth-side">
      <div class="side-stat"><div class="ico">&#127970;</div><div class="txt"><strong>&#8377;84 Crore+ AUM</strong><span>Real assets, real security</span></div></div>
      <div class="side-stat"><div class="ico">&#128197;</div><div class="txt"><strong>99.8% On-time Payouts</strong><span>Monthly ROI never delayed</span></div></div>
      <div class="side-stat"><div class="ico">&#128101;</div><div class="txt"><strong>4,800+ Active Investors</strong><span>Across Maharashtra</span></div></div>
      <div class="side-stat"><div class="ico">&#128274;</div><div class="txt"><strong>PAN + Aadhaar KYC</strong><span>Your investment is protected</span></div></div>
    </div>
  </div>
</main>
<script>
function showTab(t){
  const isLogin=(t==='login');
  document.getElementById('loginForm').style.display=isLogin?'block':'none';
  document.getElementById('registerForm').style.display=isLogin?'none':'block';
  document.getElementById('tab-login').className='tab-btn'+(isLogin?' active':'');
  document.getElementById('tab-register').className='tab-btn'+(!isLogin?' active':'');
  document.getElementById('authSwitchText').innerHTML=isLogin
    ?'New here? <a href="#" onclick="showTab(\'register\');return false">Create free account &rarr;</a>'
    :'Already registered? <a href="#" onclick="showTab(\'login\');return false">Sign in &rarr;</a>';
}
function togglePwd(id,btn){
  const inp=document.getElementById(id);
  inp.type=inp.type==='password'?'text':'password';
  btn.textContent=inp.type==='password'?'show':'hide';
}
function checkMatch(){
  const p=document.getElementById('regPass').value;
  const c=document.getElementById('regConfirm').value;
  const msg=document.getElementById('matchMsg');
  const btn=document.getElementById('regBtn');
  if(!c){msg.style.display='none';btn.disabled=false;return;}
  if(p===c){msg.style.display='block';msg.style.color='#10b981';msg.textContent='Passwords match';btn.disabled=false;}
  else{msg.style.display='block';msg.style.color='#f87171';msg.textContent='Passwords do not match';btn.disabled=true;}
}
// Auto-open correct tab
<?php if($openRegister): ?>showTab('register');<?php endif; ?>
</script>
</body>
</html>
