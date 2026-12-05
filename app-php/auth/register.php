<?php
declare(strict_types=1);
verify_csrf();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
    $mobile=preg_replace('/\\D+/','',(string)($_POST['mobile']??'')); $password=(string)($_POST['password']??'');
    $ref=trim((string)($_POST['referral_code']??($_GET['ref']??'')));
    if(strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10,15}$/',$mobile) || strlen($password)<10) {
        flash('Check your details. Password must contain at least 10 characters.','error'); redirect('/register');
    }
    $pdo=db(); $pdo->beginTransaction();
    try {
        $referrer=null;
        if($ref!==''){ $q=$pdo->prepare("SELECT id FROM users WHERE referral_code=? AND status='active' LIMIT 1");$q->execute([$ref]);$referrer=$q->fetchColumn()?:null; if(!$referrer) throw new RuntimeException('Referral code is invalid.'); }
        $code='VG'.strtoupper(bin2hex(random_bytes(4)));
        $q=$pdo->prepare("INSERT INTO users(name,email,mobile,password,referral_code,referred_by,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW())");
        $q->execute([$name,$email,$mobile,password_hash($password,PASSWORD_DEFAULT),$code,$referrer]);
        $uid=(int)$pdo->lastInsertId();
        foreach(['main','deposit','investment','referral','bonus'] as $wallet){$pdo->prepare("INSERT INTO wallets(user_id,wallet_type,balance,created_at,updated_at) VALUES(?,?,0,NOW(),NOW())")->execute([$uid,$wallet]);}
        $pdo->commit(); session_regenerate_id(true); $_SESSION['user_id']=$uid; flash('Account created. Complete your profile and KYC next.','success'); redirect('/dashboard');
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash($e instanceof PDOException?'Email or mobile is already registered.':$e->getMessage(),'error'); redirect('/register'); }
}
page_start('Create account');
echo '<section class="auth-card"><h1>Create your account</h1><p>Register to access your dashboard.</p><form method="post">'.csrf_field().'<label>Full name</label><input name="name" maxlength="150" required><label>Email</label><input type="email" name="email" required><label>Mobile number</label><input name="mobile" inputmode="numeric" minlength="10" maxlength="15" required><label>Password</label><input type="password" name="password" minlength="10" required autocomplete="new-password"><label>Referral code (optional)</label><input name="referral_code" value="'.e($_GET['ref']??'').'"><button class="btn primary" type="submit">Create account</button></form><p>Already registered? <a href="/login">Sign in</a></p></section>';
page_end();
