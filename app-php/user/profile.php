<?php
declare(strict_types=1);
$u=require_login();$pdo=db();verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'profile';
 try{
 if($action==='profile'){
  $name=trim((string)($_POST['name']??''));$city=trim((string)($_POST['city']??''));$address=trim((string)($_POST['address']??''));$pin=trim((string)($_POST['pincode']??''));
  if(strlen($name)<2)throw new RuntimeException('Enter your full name.');
  $pdo->prepare("UPDATE users SET name=?,city=?,address=?,pincode=?,updated_at=NOW() WHERE id=?")->execute([$name,$city,$address,$pin,$u['id']]);
  flash('Profile updated.','success');
 }elseif($action==='password'){
  $old=(string)($_POST['old_password']??'');$new=(string)($_POST['new_password']??'');$q=$pdo->prepare("SELECT password FROM users WHERE id=?");$q->execute([$u['id']]);$hash=$q->fetchColumn();
  if(!$hash||!password_verify($old,$hash)||strlen($new)<10)throw new RuntimeException('Current password is incorrect or new password is too short (minimum 10 characters).');
  $pdo->prepare("UPDATE users SET password=?,updated_at=NOW() WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);session_regenerate_id(true);flash('Password changed.','success');
 }elseif($action==='bank'){
  $holder=trim((string)($_POST['holder']??''));$number=preg_replace('/\\s+/','',(string)($_POST['account_number']??''));$ifsc=strtoupper(trim((string)($_POST['ifsc']??'')));$bank=trim((string)($_POST['bank_name']??''));
  if($holder===''||!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/',$ifsc)||!preg_match('/^[0-9]{6,30}$/',$number)||$bank==='')throw new RuntimeException('Check bank account details and IFSC.');
  $pdo->prepare("INSERT INTO user_bank_accounts(user_id,account_holder_name,account_number,ifsc_code,bank_name,created_at,updated_at) VALUES(?,?,?,?,?,NOW(),NOW())")->execute([$u['id'],$holder,$number,$ifsc,$bank]);flash('Bank account submitted for verification.','success');
 }elseif($action==='nominee'){
  $n=trim((string)($_POST['nominee_name']??''));$rel=trim((string)($_POST['relationship']??''));$pct=(float)($_POST['percentage']??100);
  if($n===''||$rel===''||$pct<=0||$pct>100)throw new RuntimeException('Check nominee details and percentage.');
  $sumQ=$pdo->prepare("SELECT COALESCE(SUM(percentage),0) FROM user_nominees WHERE user_id=?");$sumQ->execute([$u['id']]);$allocated=(float)$sumQ->fetchColumn();
  if($allocated+$pct>100.0001)throw new RuntimeException('Total nominee allocation cannot exceed 100%.');
  $pdo->prepare("INSERT INTO user_nominees(user_id,nominee_name,relationship,percentage,created_at,updated_at) VALUES(?,?,?,?,NOW(),NOW())")->execute([$u['id'],$n,$rel,$pct]);flash('Nominee details saved.','success');
 }else{throw new RuntimeException('Unknown profile action.');}
 }catch(Throwable $e){flash($e->getMessage(),'error');}
 redirect('/dashboard/profile');
}
$u=current_user();$q=$pdo->prepare("SELECT * FROM user_bank_accounts WHERE user_id=? ORDER BY is_primary DESC,id DESC");$q->execute([$u['id']]);$banks=$q->fetchAll();$q=$pdo->prepare("SELECT * FROM user_nominees WHERE user_id=? ORDER BY id DESC");$q->execute([$u['id']]);$nominees=$q->fetchAll();
page_start('Profile and security');
echo '<div class="grid"><section class="card"><h1>Profile</h1><form method="post">'.csrf_field().'<input type="hidden" name="action" value="profile"><label>Name</label><input name="name" value="'.e($u['name']).'" required><label>City</label><input name="city" value="'.e($u['city']).'"><label>Address</label><textarea name="address">'.e($u['address']??'').'</textarea><label>Pincode</label><input name="pincode" value="'.e($u['pincode']??'').'"><button class="btn primary">Save profile</button></form><p>Email: '.e($u['email']).'<br>Mobile: '.e($u['mobile']).'</p></section><section class="card"><h2>Change password</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="password"><label>Current password</label><input type="password" name="old_password" required><label>New password (10+ characters)</label><input type="password" name="new_password" minlength="10" required><button class="btn">Update password</button></form></section></div>';
echo '<section class="card"><h2>Bank accounts</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="bank"><div class="grid"><div><label>Account holder</label><input name="holder" required></div><div><label>Account number</label><input name="account_number" required></div><div><label>IFSC</label><input name="ifsc" required></div><div><label>Bank name</label><input name="bank_name" required></div></div><button class="btn">Add bank account</button></form>';
foreach($banks as $b)echo '<p>'.e($b['bank_name']).' · ****'.e(substr($b['account_number'],-4)).' · '.($b['is_verified']?'Verified':'Pending verification').'</p>';echo '</section>';
echo '<section class="card"><h2>Nominees</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="nominee"><div class="grid"><div><label>Nominee name</label><input name="nominee_name" required></div><div><label>Relationship</label><input name="relationship" required></div><div><label>Share %</label><input type="number" min="1" max="100" name="percentage" value="100"></div></div><button class="btn">Add nominee</button></form>';foreach($nominees as $n)echo '<p>'.e($n['nominee_name']).' · '.e($n['relationship']).' · '.e($n['percentage']).'%</p>';echo '</section>';
page_end();
