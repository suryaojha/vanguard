<?php
declare(strict_types=1);
verify_csrf();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $errUrl=!empty($_POST['redirect_error'])?rtrim((string)$_POST['redirect_error'],'?&').'?modal=register':'/register';
    $name    = trim((string)($_POST['name']??''));
    $email   = strtolower(trim((string)($_POST['email']??'')));
    $mobile  = trim((string)($_POST['mobile']??''));
    $password= (string)($_POST['password']??'');
    $confirm = (string)($_POST['password_confirm']??'');
    $ref     = trim((string)($_POST['referral_code']??($_GET['ref']??'')));

    if (strlen($name)<2) { flash('Enter your full name (at least 2 characters).','error'); redirect($errUrl); }
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { flash('Enter a valid email address.','error'); redirect($errUrl); }
    if (!preg_match('/^[0-9]{10}$/',$mobile)) { flash('Mobile number must be exactly 10 digits — numbers only, no letters, spaces or +91.','error'); redirect($errUrl); }
    if (strlen($password)<10) { flash('Password must be at least 10 characters long.','error'); redirect($errUrl); }
    if ($password !== $confirm) { flash('Passwords do not match. Please re-enter.','error'); redirect($errUrl); }

    $pdo=db(); $pdo->beginTransaction();
    try {
        $referrer=null;
        if ($ref!=='') {
            $q=$pdo->prepare("SELECT id FROM users WHERE referral_code=? AND status='active' LIMIT 1");
            $q->execute([$ref]); $referrer=$q->fetchColumn()?:null;
            if (!$referrer) throw new RuntimeException('Referral code is invalid or inactive.');
        }
        $code='VG'.strtoupper(bin2hex(random_bytes(4)));
        $q=$pdo->prepare("INSERT INTO users(name,email,mobile,password,referral_code,referred_by,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW())");
        $q->execute([$name,$email,$mobile,password_hash($password,PASSWORD_DEFAULT),$code,$referrer]);
        $uid=(int)$pdo->lastInsertId();
        if($referrer){
            try{$rate=(float)($pdo->query("SELECT commission_percentage FROM referral_level_configs WHERE level=1 AND is_active=1")->fetchColumn()?:0);}catch(Throwable $e2){$rate=0.0;}
            $pdo->prepare("INSERT INTO referrals(referrer_id,referred_id,level,commission_rate,commission_amount,investment_amount,status,created_at,updated_at) VALUES(?,?,1,?,0,0,'pending',NOW(),NOW())")->execute([$referrer,$uid,$rate]);
        }
        foreach(['main','deposit','investment','referral','bonus'] as $wallet){
            $pdo->prepare("INSERT INTO wallets(user_id,wallet_type,balance,created_at,updated_at) VALUES(?,?,0,NOW(),NOW())")->execute([$uid,$wallet]);
        }
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['user_id']=$uid;
        unset($_SESSION['_last_tab']);
        flash('Account created! Complete your KYC to start investing.','success');
        redirect('/dashboard');
    } catch(Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Vanguard registration error: '.$e->getMessage());
        $msg = $e instanceof PDOException
            ? (str_contains(strtolower($e->getMessage()),'duplicate')
                ? 'This email or mobile number is already registered. Try logging in.'
                : (app_config('app.debug',false)
                    ? 'Database error: '.$e->getMessage()
                    : 'Registration failed. Please check your details or contact support.'))
            : $e->getMessage();
        flash($msg,'error');
        redirect($errUrl);
    }
}

$ref_val = e($_GET['ref']??'');
page_start('Create account');
?>
<section class="auth-card register-card">
  <div class="auth-kicker">VANGUARD MEMBERSHIP</div>
  <h1>Create your account</h1>
  <p>Join thousands of investors earning 10-18% p.a. from Nagpur's real estate boom.</p>
  <form method="post" class="register-form" id="regForm">
    <?= csrf_field() ?>
    <label for="reg-name">Full name</label>
    <input id="reg-name" name="name" maxlength="150" autocomplete="name" placeholder="Enter your full name as on PAN card" required>

    <label for="reg-email">Email address</label>
    <input id="reg-email" type="email" name="email" autocomplete="email" placeholder="name@example.com" required>

    <label for="reg-mobile">Mobile number</label>
    <input id="reg-mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" minlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits (numbers only)" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" autocomplete="tel" placeholder="10-digit mobile number" required>

    <label for="reg-password">Password</label>
    <input id="reg-password" type="password" name="password" minlength="10" autocomplete="new-password" placeholder="At least 10 characters" required oninput="checkPwMatch()">

    <label for="reg-confirm">Confirm password</label>
    <input id="reg-confirm" type="password" name="password_confirm" minlength="10" autocomplete="new-password" placeholder="Re-enter your password" required oninput="checkPwMatch()">
    <small id="pw-match-msg" style="display:none;font-size:.75rem;margin-top:-.5rem;margin-bottom:.5rem"></small>

    <label for="reg-referral">Referral code <span class="muted">(optional)</span></label>
    <input id="reg-referral" name="referral_code" value="<?= $ref_val ?>" autocomplete="off" placeholder="Enter referral code if you have one">

    <button class="btn primary register-submit" type="submit" id="regBtn">Create account &rarr;</button>
  </form>
  <p class="auth-switch">Already registered? <a href="/login">Sign in</a></p>
</section>
<script>
function checkPwMatch(){
  const p=document.getElementById('reg-password').value;
  const c=document.getElementById('reg-confirm').value;
  const msg=document.getElementById('pw-match-msg');
  const btn=document.getElementById('regBtn');
  if(c.length===0){msg.style.display='none';btn.disabled=false;return;}
  if(p===c){msg.style.display='block';msg.style.color='#059669';msg.textContent='Passwords match';btn.disabled=false;}
  else{msg.style.display='block';msg.style.color='#dc2626';msg.textContent='Passwords do not match';btn.disabled=true;}
}
</script>
<?php page_end(); ?>
