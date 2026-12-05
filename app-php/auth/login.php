<?php
declare(strict_types=1);
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($identity === '' || $password === '') { flash('Enter your email/mobile and password.','error'); redirect('/login'); }
    $q = db()->prepare("SELECT id,password,status FROM users WHERE (email=? OR mobile=?) AND deleted_at IS NULL LIMIT 1");
    $q->execute([$identity,$identity]); $row=$q->fetch();
    if (!$row || !password_verify($password,(string)$row['password']) || $row['status']!=='active') {
        usleep(250000); flash('Invalid credentials or account unavailable.','error'); redirect('/login');
    }
    session_regenerate_id(true); $_SESSION['user_id']=(int)$row['id'];
    db()->prepare("UPDATE users SET last_login_at=NOW(),last_login_ip=? WHERE id=?")->execute([$_SERVER['REMOTE_ADDR']??null,$row['id']]);
    $q=db()->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND (r.name IN ('Admin','Super Admin','admin','super-admin') OR r.slug IN ('admin','super-admin')) LIMIT 1");
    $q->execute([$row['id']]); redirect($q->fetchColumn()?'/admin':'/dashboard');
}
page_start('Sign in');
echo '<section class="auth-card"><h1>Welcome back</h1><p>Sign in to your Vanguard account.</p><form method="post">'.csrf_field().'<label>Email or mobile</label><input name="identity" required autocomplete="username"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button class="btn primary" type="submit">Sign in</button></form><p>New here? <a href="/register">Create account</a></p></section>';
page_end();
