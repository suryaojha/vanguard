<?php
declare(strict_types=1);
$u=require_login();$pdo=db();ensure_schema();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $back=back_url('/dashboard/withdrawal');
 try{
  $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT);
  $method=$_POST['payout_method']??'bank';
  $type=$_POST['type']??'earnings';
  $wt=(string)($_POST['wallet_type']??'main');if(!in_array($wt,['main','referral','bonus'],true))$wt='main';
  if(!$amount||$amount<=0)throw new RuntimeException('Enter a valid withdrawal amount.');
  if(!in_array($method,['bank','upi'],true))throw new RuntimeException('Select a valid payout method.');
  if(!in_array($type,['earnings','referral_commission','principal'],true))throw new RuntimeException('Select a valid withdrawal type.');
  if($wt==='referral')$type='referral_commission';
  if($u['kyc_status']!=='approved')throw new RuntimeException('Your KYC must be approved before you can request a withdrawal.');
  $pdo->beginTransaction();
  $setting=$pdo->query("SELECT * FROM withdrawal_settings ORDER BY id LIMIT 1")->fetch() ?: ['is_enabled'=>1,'min_amount'=>500,'max_amount_per_day'=>100000,'tds_percentage'=>0];
  if(!(int)$setting['is_enabled'])throw new RuntimeException('Withdrawals are currently disabled.');
  if($amount<(float)$setting['min_amount'])throw new RuntimeException('Minimum withdrawal amount is ₹'.number_format((float)$setting['min_amount'],2).'.');
  $day=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE user_id=? AND status NOT IN ('rejected','cancelled') AND DATE(created_at)=CURDATE()");$day->execute([$u['id']]);
  if((float)$day->fetchColumn()+$amount>(float)$setting['max_amount_per_day'])throw new RuntimeException('Daily withdrawal limit exceeded.');
  $norm=static fn(string $s):string=>preg_replace('/\s+/',' ',strtolower(trim($s)));
  $bankId=null;
  if(!empty($_POST['bank_account_id'])){
   $q=$pdo->prepare("SELECT id,account_holder_name FROM user_bank_accounts WHERE id=? AND user_id=? AND account_number IS NOT NULL AND is_verified=1 AND deleted_at IS NULL");$q->execute([(int)$_POST['bank_account_id'],$u['id']]);$sb=$q->fetch();
   if(!$sb)throw new RuntimeException('Choose one of your admin-approved bank accounts.');
   if($norm($sb['account_holder_name'])!==$norm((string)$u['name']))throw new RuntimeException('Saved account name does not match your KYC name.');
   $bankId=$sb['id'];$method='bank';
  }elseif(true){throw new RuntimeException('Withdrawals go only to an admin-approved saved bank account. Add one in Profile.');
  }elseif($method==='upi'){
   $upi=strtolower(trim((string)($_POST['upi_id']??'')));
   if(!preg_match('/^[a-zA-Z0-9._-]{2,256}@[a-zA-Z0-9.-]{2,64}$/',$upi))throw new RuntimeException('Enter a valid UPI ID, for example name@bank.');
   $q=$pdo->prepare("SELECT id FROM user_bank_accounts WHERE user_id=? AND upi_id=? LIMIT 1");$q->execute([$u['id'],$upi]);$bankId=$q->fetchColumn();
   if(!$bankId){$pdo->prepare("INSERT INTO user_bank_accounts(user_id,account_holder_name,account_number,ifsc_code,bank_name,upi_id,created_at,updated_at) VALUES(?,?,NULL,NULL,NULL,?,NOW(),NOW())")->execute([$u['id'],$u['name'],$upi]);$bankId=$pdo->lastInsertId();}
  }else{
   $holder=trim((string)($_POST['account_holder_name']??''));$number=preg_replace('/\s+/','',(string)($_POST['account_number']??''));$ifsc=strtoupper(trim((string)($_POST['ifsc_code']??'')));$bank=trim((string)($_POST['bank_name']??''));
   if($holder===''||!preg_match('/^[0-9]{6,30}$/',$number)||!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/',$ifsc)||$bank==='')throw new RuntimeException('Enter account holder, bank name, account number and a valid IFSC.');
   if($norm($holder)!==$norm((string)$u['name']))throw new RuntimeException('Bank account name must exactly match your registered/KYC name ('.$u['name'].').');
   $q=$pdo->prepare("SELECT id FROM user_bank_accounts WHERE user_id=? AND account_number=? AND ifsc_code=? LIMIT 1");$q->execute([$u['id'],$number,$ifsc]);$bankId=$q->fetchColumn();
   if(!$bankId){$pdo->prepare("INSERT INTO user_bank_accounts(user_id,account_holder_name,account_number,ifsc_code,bank_name,created_at,updated_at) VALUES(?,?,?,?,?,NOW(),NOW())")->execute([$u['id'],$holder,$number,$ifsc,$bank]);$bankId=$pdo->lastInsertId();}
  }
  $q=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type=? AND is_active=1 FOR UPDATE");$q->execute([$u['id'],$wt]);$wallet=$q->fetch();
  $available=$wallet?(float)$wallet['balance']:0.0;
  if(!$wallet||$amount>$available)throw new RuntimeException('Insufficient balance in that wallet. Available: ₹'.number_format($available,2).'.');
  $tds=(float)($setting['tds_percentage']??0);$tdsAmount=round($amount*$tds/100,2);$net=$amount-$tdsAmount;
  $id='VG-WDR-'.strtoupper(bin2hex(random_bytes(4)));
  $pdo->prepare("INSERT INTO withdrawals(withdrawal_id,user_id,bank_account_id,wallet_type,amount,tds_percentage,tds_amount,net_amount,type,status,payout_method,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,'pending',?,NOW(),NOW())")
      ->execute([$id,$u['id'],$bankId,$wt,$amount,$tds,$tdsAmount,$net,$type,$method]);
  $wid=(int)$pdo->lastInsertId();
  /* Hold the funds now; an admin rejection refunds them, an approval pays out. */
  $before=$available;$after=round($before-$amount,2);
  $pdo->prepare("UPDATE wallets SET balance=?,total_debited=total_debited+?,updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format($amount,2,'.',''),$wallet['id']]);
  $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,narration,status,performed_by,ip_address,created_at,updated_at) VALUES(?,?,?,?,'debit','withdrawal',?,?,?,'withdrawal',?,?,?,'completed',?,?,NOW(),NOW())")
      ->execute(['VG-TXN-'.strtoupper(bin2hex(random_bytes(5))),$u['id'],$wallet['id'],$wt,number_format($amount,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$wid,'Withdrawal request '.$id,'Withdrawal requested - '.$id,$u['id'],$_SERVER['REMOTE_ADDR']??null]);
  $pdo->commit();flash('Withdrawal request submitted. The amount is held until an administrator pays it out (or refunds it if rejected).','success');redirect($back);
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getMessage(),'error');redirect($back);}
}
$q=$pdo->prepare("SELECT COALESCE(SUM(balance),0) FROM wallets WHERE user_id=? AND is_active=1 AND wallet_type IN ('main','referral','bonus')");$q->execute([$u['id']]);$available=(float)$q->fetchColumn();
$q=$pdo->prepare("SELECT w.withdrawal_id,w.amount,w.net_amount,w.type,w.status,w.payout_method,w.created_at,b.upi_id,b.account_number,b.ifsc_code,b.bank_name FROM withdrawals w LEFT JOIN user_bank_accounts b ON b.id=w.bank_account_id WHERE w.user_id=? ORDER BY w.created_at DESC LIMIT 50");$q->execute([$u['id']]);$rows=$q->fetchAll();
page_start('Withdraw funds');
?>
<section class="card withdrawal-card"><div class="dash-eyebrow">PAYOUT REQUEST</div><h1>Withdraw funds</h1><p class="muted">Choose where you want your approved withdrawal to be sent.</p>
<div class="withdraw-balance"><span>Available in main wallet</span><strong>₹<?=number_format($available,2)?></strong><small>Withdrawal requests currently use the main wallet balance.</small></div>
<?php if($u['kyc_status']!=='approved'):?><div class="alert warning">Complete KYC and wait for approval before submitting a withdrawal. <a href="/dashboard/kyc">Complete KYC</a></div><?php endif;?>
<form method="post" class="withdraw-form"><?=csrf_field()?>
 <label>Withdrawal amount (₹)</label><input type="number" name="amount" min="1" step="0.01" max="<?=e((string)$available)?>" required placeholder="Enter amount">
 <label>Withdrawal category</label><select name="type"><option value="earnings">Earnings</option><option value="referral_commission">Referral commission</option><option value="principal">Principal (if eligible)</option></select>
 <label>Send money to</label><div class="payout-choice"><label><input type="radio" name="payout_method" value="bank" checked> Bank account</label><label><input type="radio" name="payout_method" value="upi"> UPI ID</label></div>
 <div id="bankFields" class="form-grid"><div><label>Account holder name</label><input name="account_holder_name" autocomplete="name"></div><div><label>Bank name</label><input name="bank_name"></div><div><label>Account number</label><input name="account_number" inputmode="numeric" maxlength="30"></div><div><label>IFSC code</label><input name="ifsc_code" maxlength="11" autocapitalize="characters" placeholder="SBIN0001234"></div></div>
 <div id="upiFields" hidden><label>UPI ID</label><input name="upi_id" placeholder="yourname@bank"></div>
 <p class="muted small-note">Your request remains pending until reviewed by an administrator. Funds are not deducted at request submission. Actual payout processing is not automated yet.</p>
 <button class="btn primary" type="submit" <?=($u['kyc_status']!=='approved'||$available<=0)?'disabled':''?>>Submit withdrawal request</button>
</form></section>
<section class="card"><h2>Withdrawal requests</h2><div class="table-wrap"><table><tr><th>Reference</th><th>Amount</th><th>Net amount</th><th>Destination</th><th>Category</th><th>Status</th><th>Date</th></tr>
<?php foreach($rows as $r):$dest=$r['payout_method']==='upi'?($r['upi_id']??'UPI'):(($r['bank_name']??'Bank').' ••••'.substr((string)$r['account_number'],-4).' / '.($r['ifsc_code']??''));?><tr><td><?=e($r['withdrawal_id'])?></td><td>₹<?=number_format((float)$r['amount'],2)?></td><td>₹<?=number_format((float)$r['net_amount'],2)?></td><td><?=e($dest)?></td><td><?=e(ucwords(str_replace('_',' ',$r['type'])))?></td><td><span class="status-pill status-<?=e($r['status'])?>"><?=e(ucfirst($r['status']))?></span></td><td><?=e($r['created_at'])?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="7">No withdrawal requests yet.</td></tr><?php endif;?></table></div></section>
<script>
(()=>{const radios=document.querySelectorAll('input[name="payout_method"]');const bank=document.getElementById('bankFields');const upi=document.getElementById('upiFields');const update=()=>{const isUpi=document.querySelector('input[name="payout_method"]:checked')?.value==='upi';bank.hidden=isUpi;upi.hidden=!isUpi;bank.querySelectorAll('input').forEach(x=>x.required=!isUpi);upi.querySelector('input').required=isUpi;};radios.forEach(x=>x.addEventListener('change',update));update();})();
</script>
<?php page_end(); ?>
