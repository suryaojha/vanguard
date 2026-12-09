<?php
declare(strict_types=1);
/* Customer app — UI mirrors preview-user-dashboard.html, driven by live data. */
$u=require_login();$pdo=db();ensure_schema();$uid=(int)$u['id'];

if(!function_exists('inr')){
 function inr(float $n,int $dec=0):string{$neg=$n<0;$n=abs($n);$s=number_format($n,$dec,'.','');$p=explode('.',$s);$i=$p[0];$last=substr($i,-3);$rest=substr($i,0,-3);if($rest!=='')$last=preg_replace('/\B(?=(\d{2})+(?!\d))/',',',$rest).','.$last;return($neg?'-':'').'₹'.$last.($dec?'.'.($p[1]??'00'):'');}
}
$SCREENS=['home','plans','videos','wallet','refer','profile'];
$FREQ_ADJ=['weekly'=>-1,'monthly'=>0,'quarterly'=>1,'yearly'=>2];
$FREQ_DIV=['weekly'=>52,'monthly'=>12,'quarterly'=>4,'yearly'=>1,'on_maturity'=>1];

/* ───────── CSV statement download ───────── */
if(($_GET['download']??'')==='statement'){
 $q=$pdo->prepare("SELECT txn_id,created_at,wallet_type,type,category,amount,balance_after,status,narration FROM wallet_transactions WHERE user_id=? ORDER BY id DESC LIMIT 2000");$q->execute([$uid]);
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="vanguard-statement-'.date('Ymd').'.csv"');
 $o=fopen('php://output','w');fputcsv($o,['Txn ID','Date','Wallet','Type','Category','Amount','Balance after','Status','Narration']);
 foreach($q->fetchAll() as $r){$r['narration']=preg_match('/^[=+\-@]/',(string)$r['narration'])?"'".$r['narration']:$r['narration'];fputcsv($o,$r);}
 fclose($o);exit;
}

/* ───────── POST actions ───────── */
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $act=(string)($_POST['action']??'');$go='home';$kycOK_early=(($u['kyc_status']??'')==='approved');$name=(string)$u['name'];
 try{
  if($act==='read_notifs'){$pdo->prepare("UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id=? AND is_read=0")->execute([$uid]);header('Content-Type: text/plain');echo 'ok';exit;}
  if($act==='video_view'){$pdo->prepare("UPDATE videos SET view_count=view_count+1 WHERE id=? AND is_active=1")->execute([(int)($_POST['id']??0)]);header('Content-Type: text/plain');echo 'ok';exit;}
  if($act==='invest'){
   $go='plans';
   if($u['kyc_status']!=='approved')throw new RuntimeException('Complete KYC and wait for approval before investing.');
   $q=$pdo->prepare("SELECT * FROM investment_plans WHERE id=? AND is_active=1 AND deleted_at IS NULL");$q->execute([(int)($_POST['plan_id']??0)]);$plan=$q->fetch();
   if(!$plan)throw new RuntimeException('That plan is not available.');
   $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT);$freq=(string)($_POST['frequency']??'monthly');
   $q=$pdo->prepare("SELECT allowed_payouts FROM users WHERE id=?");$q->execute([$uid]);$al=array_values(array_intersect(['weekly','monthly','yearly'],explode(',',(string)$q->fetchColumn())));if(!$al)$al=['weekly','monthly','yearly'];
   if(!in_array($freq,$al,true))throw new RuntimeException('That payout option is not enabled for your account. Allowed: '.implode(', ',$al).'.');
   if(!$amount||$amount<(float)$plan['min_amount'])throw new RuntimeException('Minimum investment for this plan is '.inr((float)$plan['min_amount']).'.');
   if($plan['max_amount']!==null&&$amount>(float)$plan['max_amount'])throw new RuntimeException('Maximum investment for this plan is '.inr((float)$plan['max_amount']).'.');
   $roi=round(max(0.0,(float)$plan['roi_percentage']+$FREQ_ADJ[$freq]),1);$dur=max(1,(int)$plan['min_duration_months']);
   $expected=round($amount*$roi/100*$dur/12,2);
   $ref='VG-INV-'.strtoupper(bin2hex(random_bytes(4)));
   $pdo->prepare("INSERT INTO investments(investment_id,user_id,plan_id,amount,duration_months,roi_percentage,expected_return,total_payout_expected,payout_frequency,start_date,maturity_date,payment_method,payment_status,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? MONTH),'wallet','pending','pending',NOW(),NOW())")
       ->execute([$ref,$uid,$plan['id'],number_format($amount,2,'.',''),$dur,$roi,$expected,number_format($amount+$expected,2,'.',''),$freq,$dur]);
   flash('Investment request '.$ref.' created. Fund your wallet (Wallet → Add Money); our team activates it once your balance covers '.inr($amount).'.','success');
  }elseif($act==='cancel_request'){
   $go='plans';
   $q=$pdo->prepare("SELECT id,investment_id,status,amount FROM investments WHERE id=? AND user_id=?");$q->execute([(int)($_POST['investment_id']??0),$uid]);$inv=$q->fetch();
   if(!$inv||!in_array($inv['status'],['pending','active'],true))throw new RuntimeException('This investment cannot be cancelled.');
   if($inv['status']==='pending'){$pdo->prepare("UPDATE investments SET status='cancelled',notes='Cancelled by investor',updated_at=NOW() WHERE id=?")->execute([$inv['id']]);flash('Investment request cancelled.','success');}
   else{
    $t='VG-TK-'.strtoupper(bin2hex(random_bytes(3)));
    $pdo->prepare("INSERT INTO support_tickets(ticket_id,user_id,subject,category,status,created_at,updated_at) VALUES(?,?,?,'investment','open',NOW(),NOW())")->execute([$t,$uid,'Cancellation request — '.$inv['investment_id']]);
    $pdo->prepare("INSERT INTO support_ticket_replies(ticket_id,user_id,is_staff,message,created_at) VALUES(?,?,0,?,NOW())")->execute([$pdo->lastInsertId(),$uid,'I would like to cancel investment '.$inv['investment_id'].' ('.inr((float)$inv['amount']).'). Please advise on the refund process.']);
    flash('Cancellation requested (ticket '.$t.'). Our team will contact you.','success');
   }
  }elseif($act==='change_password'){
   $go='profile';
   $q=$pdo->prepare("SELECT password FROM users WHERE id=?");$q->execute([$uid]);$hash=(string)$q->fetchColumn();
   $new=(string)($_POST['new_password']??'');
   if(!password_verify((string)($_POST['current_password']??''),$hash))throw new RuntimeException('Current password is incorrect.');
   if(strlen($new)<10)throw new RuntimeException('New password must be at least 10 characters.');
   if($new!==(string)($_POST['confirm_password']??''))throw new RuntimeException('New passwords do not match.');
   $pdo->prepare("UPDATE users SET password=?,updated_at=NOW() WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);
   flash('Password changed successfully.','success');
  }elseif($act==='add_bank'){
   $go='profile';
   $holder=trim((string)($_POST['account_holder_name']??''));$num=preg_replace('/\s+/','',(string)($_POST['account_number']??''));$ifsc=strtoupper(trim((string)($_POST['ifsc_code']??'')));$bank=trim((string)($_POST['bank_name']??''));
   $norm=static fn(string $x):string=>preg_replace('/\s+/',' ',strtolower(trim($x)));
   if($holder===''||$bank===''||!preg_match('/^[0-9]{6,30}$/',$num)||!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/',$ifsc))throw new RuntimeException('Enter the holder name, bank name, account number (digits) and a valid IFSC.');
   if($norm($holder)!==$norm($name))throw new RuntimeException('Account holder name must exactly match your registered name ('.$name.').');
   $q=$pdo->prepare("SELECT id FROM user_bank_accounts WHERE user_id=? AND account_number=? AND ifsc_code=? AND deleted_at IS NULL");$q->execute([$uid,$num,$ifsc]);
   if($q->fetchColumn())throw new RuntimeException('That bank account is already saved.');
   $q=$pdo->prepare("SELECT COUNT(*) FROM user_bank_accounts WHERE user_id=? AND deleted_at IS NULL AND account_number IS NOT NULL");$q->execute([$uid]);$cnt=(int)$q->fetchColumn();$first=$cnt===0;if($cnt>=3)throw new RuntimeException('You can keep at most 3 bank accounts. Contact support to change them.');
   $pdo->prepare("INSERT INTO user_bank_accounts(user_id,account_holder_name,account_number,ifsc_code,bank_name,is_primary,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW())")->execute([$uid,$holder,$num,$ifsc,$bank,$first?1:0]);
   flash('Bank account submitted. Withdrawals can use it once an admin approves it. It cannot be edited or removed by you afterwards.','success');
  }elseif($act==='delete_bank'){
   $go='profile';throw new RuntimeException('Bank accounts can only be changed by an admin. Please raise a support ticket.');
  }elseif($act==='tg_start'){
   $go='profile';
   if(setting('telegram','telegram_bot_token')==='')throw new RuntimeException('Telegram is not available yet.');
   $pdo->prepare("UPDATE users SET telegram_bind_code=?,updated_at=NOW() WHERE id=?")->execute([bin2hex(random_bytes(8)),$uid]);
  }elseif($act==='tg_check'){
   $go='profile';
   $q=$pdo->prepare("SELECT telegram_bind_code FROM users WHERE id=?");$q->execute([$uid]);$code=(string)$q->fetchColumn();
   if($code==='')throw new RuntimeException('Start the binding again.');
   $cid=telegram_find_bind($code);
   if(!$cid){flash('Not detected yet — open Telegram, press START in the bot chat, then tap Verify again.','warning');}
   else{
    $pdo->prepare("UPDATE users SET telegram_chat_id=?,telegram_bind_code=NULL,updated_at=NOW() WHERE id=?")->execute([$cid,$uid]);
    telegram_send($cid,"✅ Vanguard Group: Telegram is now bound to your account, {$name}. You will receive payout, KYC and announcement updates here.");
    flash('Telegram bound successfully.','success');
   }
  }elseif($act==='tg_unlink'){
   $go='profile';$pdo->prepare("UPDATE users SET telegram_chat_id=NULL,telegram_bind_code=NULL,updated_at=NOW() WHERE id=?")->execute([$uid]);flash('Telegram disconnected.','success');
  }elseif($act==='rzp_order'){
   header('Content-Type: application/json');
   try{
    if(!rzp_enabled())throw new RuntimeException('Online payment is not enabled.');
    if(!$kycOK_early)throw new RuntimeException('Complete KYC first.');
    $amt=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT);if(!$amt||$amt<100||$amt>10000000)throw new RuntimeException('Enter an amount between ₹100 and ₹1,00,00,000.');
    $ref='VG-DEP-'.strtoupper(bin2hex(random_bytes(4)));$o=rzp_create_order((float)$amt,$ref);
    $pdo->prepare("INSERT INTO deposits(deposit_id,user_id,amount,method,razorpay_order_id,status,wallet_credited,created_at,updated_at) VALUES(?,?,?,'razorpay',?,'pending',0,NOW(),NOW())")->execute([$ref,$uid,number_format((float)$amt,2,'.',''),$o['id']]);
    echo json_encode(['ok'=>true,'order_id'=>$o['id'],'amount'=>(int)$o['amount'],'key'=>setting('razorpay','razorpay_key_id'),'name'=>$name,'email'=>$u['email'],'contact'=>$u['mobile']]);
   }catch(Throwable $e){echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
   exit;
  }elseif($act==='rzp_verify'){
   header('Content-Type: application/json');
   try{
    $oid=(string)($_POST['razorpay_order_id']??'');$pid=(string)($_POST['razorpay_payment_id']??'');$sig=(string)($_POST['razorpay_signature']??'');
    if(!hash_equals(hash_hmac('sha256',$oid.'|'.$pid,setting('razorpay','razorpay_key_secret')),$sig))throw new RuntimeException('Payment signature could not be verified.');
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT * FROM deposits WHERE razorpay_order_id=? AND user_id=? FOR UPDATE");$q->execute([$oid,$uid]);$d=$q->fetch();
    if(!$d)throw new RuntimeException('Order not found.');
    if((int)$d['wallet_credited']!==1){
     wallet_credit($uid,'main',(float)$d['amount'],'deposit','Razorpay payment '.$pid,(int)$d['id'],'deposit',null);
     pay_referral_commission($pdo,$uid,(float)$d['amount'],(int)$d['id']);
     $pdo->prepare("UPDATE deposits SET status='completed',wallet_credited=1,razorpay_payment_id=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$pid,$d['id']]);
    }
    $pdo->commit();echo json_encode(['ok'=>true]);
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
   exit;
  }elseif($act==='wallet_link'){
   $go='wallet';
   $addr=trim((string)($_POST['address']??''));$wt=(string)($_POST['wtype']??'');
   if(!preg_match('/^0x[a-fA-F0-9]{40}$/',$addr)||!in_array($wt,['trust_wallet','metamask'],true))throw new RuntimeException('Could not read a valid wallet address.');
   $pdo->prepare("UPDATE users SET crypto_wallet_address=?,crypto_wallet_type=?,crypto_wallet_linked_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$addr,$wt,$uid]);
   flash('Wallet linked to your account.','success');
  }elseif($act==='wallet_unlink'){
   $go='wallet';
   $pdo->prepare("UPDATE users SET crypto_wallet_address=NULL,crypto_wallet_type=NULL,crypto_wallet_linked_at=NULL,updated_at=NOW() WHERE id=?")->execute([$uid]);
   flash('Wallet disconnected.','success');
  }
 }catch(Throwable $e){flash($e->getMessage(),'error');}
 redirect('/dashboard?s='.$go.($go==='wallet'&&$act==='wallet_link'?'&tab=crypto':''));
}

/* ───────── data ───────── */
$flash=take_flash();
$q=$pdo->prepare("SELECT created_at,crypto_wallet_address,crypto_wallet_type,allowed_payouts,telegram_chat_id,telegram_bind_code FROM users WHERE id=?");$q->execute([$uid]);$ux=$q->fetch()?:[];
$allowedFreq=array_values(array_intersect(['weekly','monthly','yearly'],explode(',',(string)($ux['allowed_payouts']??''))));if(!$allowedFreq)$allowedFreq=['weekly','monthly','yearly'];
$defFreq=in_array('monthly',$allowedFreq,true)?'monthly':$allowedFreq[0];
$FREQ_LBL=['weekly'=>'Weekly','monthly'=>'Monthly','yearly'=>'Yearly'];
$name=(string)$u['name'];$initial=strtoupper(mb_substr($name,0,1));
$kyc=(string)($u['kyc_status']??'pending');$kycOK=$kyc==='approved';

$wal=['main'=>0.0,'referral'=>0.0,'bonus'=>0.0];
$q=$pdo->prepare("SELECT wallet_type,balance FROM wallets WHERE user_id=? AND is_active=1");$q->execute([$uid]);foreach($q->fetchAll() as $r)if(isset($wal[$r['wallet_type']]))$wal[$r['wallet_type']]=(float)$r['balance'];

$q=$pdo->prepare("SELECT i.*,p.name plan_name FROM investments i LEFT JOIN investment_plans p ON p.id=i.plan_id WHERE i.user_id=? ORDER BY i.id DESC");$q->execute([$uid]);$invs=$q->fetchAll();
$invested=0.0;$earned=0.0;foreach($invs as $i){if($i['status']==='active')$invested+=(float)$i['amount'];$earned+=(float)$i['total_earned'];}
$q=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE user_id=? AND category='roi_payout' AND type='credit' AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");$q->execute([$uid]);$monthEarn=(float)$q->fetchColumn();
$activeInvs=array_values(array_filter($invs,fn($i)=>$i['status']==='active'));

$plans=$pdo->query("SELECT id,name,short_description,roi_percentage,payout_frequency,min_amount,max_amount,min_duration_months,max_duration_months,is_featured,banner_image FROM investment_plans WHERE is_active=1 AND deleted_at IS NULL ORDER BY is_featured DESC,sort_order,id")->fetchAll();

$q=$pdo->prepare("SELECT category,type,amount,narration,description,status,created_at FROM wallet_transactions WHERE user_id=? ORDER BY id DESC LIMIT 10");$q->execute([$uid]);$txns=$q->fetchAll();
$q=$pdo->prepare("SELECT deposit_id ref,amount,status,created_at,'deposit' kind FROM deposits WHERE user_id=? AND status IN ('pending','processing','failed') ORDER BY id DESC LIMIT 5");$q->execute([$uid]);$pendReq=$q->fetchAll();
$q=$pdo->prepare("SELECT withdrawal_id ref,amount,status,created_at,'withdrawal' kind FROM withdrawals WHERE user_id=? AND status IN ('pending','approved','rejected') ORDER BY id DESC LIMIT 5");$q->execute([$uid]);$pendReq=array_merge($pendReq,$q->fetchAll());

$q=$pdo->prepare("SELECT document_type,status,rejection_reason FROM user_kyc_documents WHERE user_id=?");$q->execute([$uid]);$kdocs=[];foreach($q->fetchAll() as $r)$kdocs[$r['document_type']]=$r;
$q=$pdo->prepare("SELECT id,is_primary,is_verified,account_holder_name,account_number,ifsc_code,bank_name FROM user_bank_accounts WHERE user_id=? AND deleted_at IS NULL AND account_number IS NOT NULL ORDER BY is_primary DESC,id DESC LIMIT 10");$q->execute([$uid]);$banks=$q->fetchAll();

/* referrals */
$code=(string)($u['referral_code']??'');$refUrl=app_origin().'/register?ref='.rawurlencode($code);
$q=$pdo->prepare("SELECT u2.id,u2.name,u2.mobile,u2.city,u2.created_at,COALESCE(SUM(CASE WHEN r.status IN ('earned','paid') THEN r.commission_amount END),0) earned,COALESCE(SUM(CASE WHEN r.status IN ('earned','paid') THEN r.investment_amount END),0) invested FROM users u2 LEFT JOIN referrals r ON r.referred_id=u2.id AND r.referrer_id=? WHERE u2.referred_by=? AND u2.deleted_at IS NULL GROUP BY u2.id,u2.name,u2.mobile,u2.city,u2.created_at ORDER BY u2.id DESC LIMIT 50");$q->execute([$uid,$uid]);$refs=$q->fetchAll();
$refEarned=0.0;foreach($refs as $r)$refEarned+=(float)$r['earned'];
try{$refRate=(float)($pdo->query("SELECT commission_percentage FROM referral_level_configs WHERE level=1 AND is_active=1")->fetchColumn()?:0);}catch(Throwable $e){$refRate=0.0;}
$refRateTxt=pct1($refRate);

/* notifications */
$q=$pdo->prepare("SELECT title,body,is_read,created_at FROM notifications WHERE user_id=? AND channel='in_app' ORDER BY id DESC LIMIT 10");$q->execute([$uid]);$notifs=$q->fetchAll();
$unread=0;foreach($notifs as $n)if(!(int)$n['is_read'])$unread++;
if(!$kycOK)$unread++;

/* videos */
$videos=$pdo->query("SELECT v.id,v.title,v.video_type,v.video_url,v.video_id,v.file_path,v.thumbnail_url,v.duration_seconds,v.requires_kyc,v.is_featured,v.view_count,v.category_id,c.name cat_name FROM videos v LEFT JOIN video_categories c ON c.id=v.category_id WHERE v.is_active=1 AND v.deleted_at IS NULL ORDER BY v.is_featured DESC,v.sort_order,v.id DESC LIMIT 60")->fetchAll();
$vcats=[];foreach($videos as $v)if($v['category_id'])$vcats[(int)$v['category_id']]=$v['cat_name'];
$vjs=[];foreach($videos as $v){$src=$v['video_type']==='upload'?($v['file_path']?:$v['video_url']):$v['video_url'];$vjs[]=['id'=>(int)$v['id'],'title'=>$v['title'],'type'=>$v['video_type'],'src'=>$src,'vid'=>$v['video_id'],'thumb'=>$v['thumbnail_url'],'cat'=>(string)($v['cat_name']??''),'catId'=>(int)$v['category_id'],'views'=>(int)$v['view_count'],'kyc'=>(bool)$v['requires_kyc'],'dur'=>$v['duration_seconds']?sprintf('%d:%02d',intdiv((int)$v['duration_seconds'],60),(int)$v['duration_seconds']%60):''];}
$featuredIdx=0;

/* live activity (real, masked) */
$feed=$pdo->query("SELECT u3.name,u3.city,i.amount,p.name plan_name,COALESCE(i.approved_at,i.created_at) act FROM investments i JOIN users u3 ON u3.id=i.user_id LEFT JOIN investment_plans p ON p.id=i.plan_id WHERE i.status='active' ORDER BY i.id DESC LIMIT 6")->fetchAll();
$ago=static function(string $d):string{$m=max(1,(int)floor((time()-strtotime($d))/60));if($m<60)return $m.'m ago';if($m<1440)return intdiv($m,60).'h ago';return intdiv($m,1440).'d ago';};

/* payment details (admin → Settings) */
$pay=[];foreach(['company_account_name','company_bank_name','company_account_number','company_ifsc','company_upi','usdt_trc20','usdt_erc20','support_whatsapp','support_phone'] as $k)$pay[$k]=setting('payment',$k);
$waNum=preg_replace('/\D+/','',$pay['support_whatsapp']!==''?$pay['support_whatsapp']:setting('site','whatsapp'));
$waDisp=$pay['support_phone']!==''?$pay['support_phone']:($waNum!==''?'+'.$waNum:'');
$hasBank=$pay['company_account_number']!==''||$pay['company_upi']!=='';

$s0=(string)($_GET['s']??'home');if(!in_array($s0,$SCREENS,true))$s0='home';
$tab0=(string)($_GET['tab']??'');
$kycTxt=['pending'=>'KYC pending — tap to verify & unlock investing','submitted'=>'KYC under review — approval within 24 hours','rejected'=>'KYC rejected — tap to resubmit documents','approved'=>'KYC Approved — All features unlocked'][$kyc]??'KYC pending';
$kycCls=$kycOK?'approved':($kyc==='submitted'?'submitted':'pending');
$kycBadge=['pending'=>'⏳ KYC Pending','submitted'=>'⏳ KYC Under Review','rejected'=>'✕ KYC Rejected','approved'=>'✅ KYC Approved'][$kyc]??'⏳ KYC Pending';

/* certificate payload */
$certs=[];foreach($invs as $i){if(!in_array($i['status'],['active','matured'],true))continue;$div=$FREQ_DIV[$i['payout_frequency']]??12;$each=(float)$i['amount']*(float)$i['roi_percentage']/100/$div;
 $certs[(int)$i['id']]=['plan'=>($i['plan_name']??'Investment Plan').' — '.ucfirst(str_replace('_',' ',$i['payout_frequency'])).' Payout','amount'=>inr((float)$i['amount']),'roi'=>pct1((float)$i['roi_percentage']).'% per annum','payout'=>inr($each,2).' / '.str_replace('_',' ',$i['payout_frequency']),'term'=>date('M j, Y',strtotime($i['start_date'])).' → '.date('M j, Y',strtotime($i['maturity_date'])),'total'=>inr((float)$i['total_payout_expected']),'no'=>$i['investment_id']];}

$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$catIcon=['deposit'=>'💳','withdrawal'=>'🏦','investment'=>'📈','roi_payout'=>'💰','referral_commission'=>'🌳','bonus'=>'🎁','refund'=>'↩️'];
$catLabel=['deposit'=>'Deposit received','withdrawal'=>'Withdrawal','investment'=>'Investment','roi_payout'=>'ROI Payout','referral_commission'=>'Referral Bonus','bonus'=>'Bonus','refund'=>'Refund','transfer_in'=>'Wallet credit','transfer_out'=>'Wallet debit','penalty'=>'Adjustment','admin_adjustment'=>'Admin adjustment'];
$css=APP_ROOT.'/dashboard-ui.css';
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<meta name="robots" content="noindex,nofollow">
<title>Vanguard Group — Dashboard</title>
<style><?=is_file($css)?file_get_contents($css):''?></style>
</head>
<body>

<div class="demo-bar">
  <span>📱 Vanguard Group — <?=$h($name)?></span>
  <div style="display:flex;align-items:center;gap:.85rem">
    <a href="/">← Home</a>
    <?php if(is_admin($u)): ?><a href="/admin">Admin →</a><?php endif; ?>
    <form method="post" action="/logout"><?=csrf_field()?><button type="submit">Logout</button></form>
  </div>
</div>

<div class="phone">
  <div class="status-bar">
    <span style="font-weight:800" id="clock">9:41</span>
    <span style="font-weight:700">Vanguard Group</span>
    <span>📶 🔋</span>
  </div>

  <div class="app-header">
    <div>
      <div class="greeting" id="greeting">Good Morning 🌅</div>
      <div class="user-name"><?=$h($name)?></div>
    </div>
    <div class="header-actions">
      <div class="hdr-btn" onclick="openNotifs()">🔔<?php if($unread>0): ?><span class="dot"></span><?php endif; ?></div>
      <div class="user-av" onclick="showScreen('profile')"><?=$h($initial)?></div>
    </div>
  </div>

  <div class="kyc-strip <?=$kycCls?>" id="kycStrip" onclick="<?=$kycOK?"showScreen('profile')":"openModal('kyc-modal')"?>">
    <span><?=$kycOK?'✅':($kyc==='submitted'?'⏳':'⚠')?></span>
    <span class="ks-txt"><?=$h($kycTxt)?></span>
    <span>›</span>
  </div>
  <?php if($flash): ?><div class="flash-bar <?=$h($flash['type'])?>"><?=$h($flash['message'])?></div><?php endif; ?>

  <div class="screen-wrap">

    <!-- HOME -->
    <div class="screen" id="scr-home">
      <div class="portfolio-card">
        <div class="pc-label">Total Portfolio Value</div>
        <div class="pc-value"><?=inr($invested+$earned)?></div>
        <div class="pc-row">
          <div class="pc-col"><div class="l">Invested</div><div class="v"><?=inr($invested)?></div></div>
          <div class="pc-col"><div class="l">Total Earned</div><div class="v earn"><?=inr($earned)?></div></div>
          <div class="pc-col"><div class="l">This Month</div><div class="v earn"><?=inr($monthEarn)?></div></div>
        </div>
      </div>

      <div class="quick-row">
        <div class="qa" onclick="showScreen('wallet');switchDepTab('bank')"><div class="qi">💳</div><div class="ql">Deposit</div></div>
        <div class="qa" onclick="kycGuard(()=>{showScreen('wallet');document.getElementById('withdrawBox').scrollIntoView({behavior:'smooth'})})"><div class="qi">🏦</div><div class="ql">Withdraw</div></div>
        <div class="qa" onclick="kycGuard(()=>{showScreen('plans');switchPlanTab('all')})"><div class="qi">📈</div><div class="ql">Invest</div></div>
        <div class="qa" onclick="showScreen('refer')"><div class="qi">🌳</div><div class="ql">Refer</div></div>
      </div>

      <div class="sec"><div class="sec-title">My Active Investments</div><span class="sec-link" onclick="showScreen('plans')">View All →</span></div>
      <?php foreach(array_slice($activeInvs,0,3) as $i): $div=$FREQ_DIV[$i['payout_frequency']]??12;$each=(float)$i['amount']*(float)$i['roi_percentage']/100/$div;$st=strtotime($i['start_date']);$mt=strtotime($i['maturity_date']);$pr=$mt>$st?max(0,min(100,(int)round((time()-$st)/($mt-$st)*100))):0;$mDone=min((int)$i['duration_months'],(int)floor((time()-$st)/2629800)); ?>
      <div class="inv-card">
        <div class="inv-top"><div><div class="inv-name"><?=$h($i['plan_name']??'Investment')?></div><div style="font-size:.68rem;color:var(--muted)"><?=$h(date('M Y',$st))?> → <?=$h(date('M Y',$mt))?> · <?=$h(ucfirst(str_replace('_',' ',$i['payout_frequency'])))?></div></div><div style="text-align:right"><div class="inv-roi"><?=$h(pct1((float)$i['roi_percentage']))?>% p.a.</div><div class="inv-amt" style="margin-top:.3rem"><?=inr((float)$i['amount'])?></div></div></div>
        <div class="inv-progress"><div class="inv-bar" style="width:<?=$pr?>%"></div></div>
        <div class="inv-meta"><span><?=$mDone?> / <?=(int)$i['duration_months']?> months</span><span class="earn">Earned <?=inr((float)$i['total_earned'])?></span></div>
        <?php if($i['next_payout_date']): ?><div style="font-size:.7rem;color:var(--muted);margin-top:.4rem;background:rgba(5,150,105,.07);border-radius:7px;padding:.4rem .6rem">Next: <strong style="color:var(--success)"><?=inr($each,2)?> on <?=$h(date('M j, Y',strtotime($i['next_payout_date'])))?></strong></div><?php endif; ?>
        <div class="inv-actions"><button class="inv-act btn-cert" onclick="openCert(<?=(int)$i['id']?>)">🏅 Certificate</button><button class="inv-act btn-cancel" onclick="openCancel(<?=(int)$i['id']?>,'<?=$h(inr((float)$i['amount']))?>',true)">✕ Cancel Plan</button></div>
      </div>
      <?php endforeach; ?>
      <?php if(!$activeInvs): ?><div class="panel-box"><div class="empty-note">No active investments yet.<br>Fund your wallet and start with any plan from the <strong style="color:var(--gold);cursor:pointer" onclick="kycGuard(()=>{showScreen('plans');switchPlanTab('all')})">Plans</strong> tab.</div></div><?php endif; ?>

      <?php if($feed): ?>
      <div class="sec" style="margin-top:.5rem"><div class="sec-title">🔴 Live Investor Activity</div><div style="font-size:.65rem;color:var(--success);font-weight:700">● LIVE</div></div>
      <div class="live-feed">
        <div class="live-head"><span class="live-dot"></span>Investors joining across Nagpur</div>
        <?php foreach($feed as $f): ?><div class="feed-item"><div class="feed-av"><?=$h(strtoupper(mb_substr($f['name'],0,1)))?></div><div class="feed-txt"><strong><?=$h(strtoupper(mb_substr($f['name'],0,1)))?>**** from <?=$h($f['city']?:'India')?></strong> invested <strong><?=inr((float)$f['amount'])?></strong> in <?=$h($f['plan_name']??'a plan')?></div><div class="feed-time"><?=$h($ago((string)$f['act']))?></div></div><?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="sec"><div class="sec-title">Recent Transactions</div><span class="sec-link" onclick="showScreen('wallet')">See All →</span></div>
      <div class="panel-box" style="padding:.75rem">
        <?php foreach(array_slice($txns,0,4) as $t): $cr=$t['type']==='credit'; ?>
        <div class="txn txn-<?=$cr?'credit':'debit'?>"><div class="txn-ic"><?=$catIcon[$t['category']]??'💰'?></div><div class="txn-txt"><strong><?=$h($catLabel[$t['category']]??ucfirst($t['category']))?></strong><span><?=$h(date('M j, Y',strtotime($t['created_at'])))?> · <?=$h(mb_substr((string)($t['narration']?:$t['description']),0,34))?></span></div><div class="txn-amt"><?=$cr?'+':'-'?><?=inr((float)$t['amount'])?></div></div>
        <?php endforeach; ?>
        <?php if(!$txns): ?><div class="empty-note">No transactions yet.</div><?php endif; ?>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem">
        <div class="panel-box" style="padding:.7rem;text-align:center"><div style="font-size:1.1rem">🛡</div><div style="font-size:.7rem;font-weight:800;color:var(--text);margin:.2rem 0">100% Scam-Free</div><div style="font-size:.62rem;color:var(--muted)">Legal agreements, verified projects</div></div>
        <div class="panel-box" style="padding:.7rem;text-align:center"><div style="font-size:1.1rem">📄</div><div style="font-size:.7rem;font-weight:800;color:var(--text);margin:.2rem 0">Signed Certificate</div><div style="font-size:.62rem;color:var(--muted)">Issued for every investment</div></div>
        <div class="panel-box" style="padding:.7rem;text-align:center"><div style="font-size:1.1rem">🏙</div><div style="font-size:.7rem;font-weight:800;color:var(--text);margin:.2rem 0">Nagpur Is Growing</div><div style="font-size:.62rem;color:var(--muted)">Invest in your city's rise</div></div>
        <div class="panel-box" style="padding:.7rem;text-align:center"><div style="font-size:1.1rem">📅</div><div style="font-size:.7rem;font-weight:800;color:var(--text);margin:.2rem 0">99.8% On-Time</div><div style="font-size:.62rem;color:var(--muted)">Payouts never delayed</div></div>
      </div>
    </div>

    <!-- PLANS -->
    <div class="screen" id="scr-plans">
      <div class="inner-tabs">
        <button class="it-btn active" id="itp-mine" onclick="switchPlanTab('mine')">My Investments</button>
        <button class="it-btn" id="itp-all" onclick="switchPlanTab('all')">All Plans</button>
      </div>

      <div id="ptp-mine">
        <?php if(!$kycOK): ?>
        <div id="kyc-lock-banner"><div class="lock-card"><div class="lock-ic">🔒</div><div class="lock-title">KYC Required</div><div class="lock-sub">Complete KYC to start investing. Approved within 24 hours.</div><button class="btn btn-gold" style="border:none;padding:.8rem;border-radius:9px;cursor:pointer" onclick="openModal('kyc-modal')">Complete KYC →</button></div></div>
        <?php endif; ?>
        <div id="invest-active">
          <?php foreach($invs as $i): if(in_array($i['status'],['cancelled','foreclosed'],true))continue; $isAct=$i['status']==='active';$div=$FREQ_DIV[$i['payout_frequency']]??12;$each=(float)$i['amount']*(float)$i['roi_percentage']/100/$div;$st=strtotime($i['start_date']);$mt=strtotime($i['maturity_date']);$pr=$isAct&&$mt>$st?max(0,min(100,(int)round((time()-$st)/($mt-$st)*100))):($i['status']==='matured'?100:0);$mDone=$isAct?min((int)$i['duration_months'],(int)floor((time()-$st)/2629800)):0; ?>
          <div class="inv-card">
            <div class="inv-top"><div><div class="inv-name"><?=$h($i['plan_name']??'Investment')?></div><div style="font-size:.68rem;color:var(--muted)">Ref: <?=$h($i['investment_id'])?></div></div><div style="text-align:right"><div class="inv-roi"><?=$h(pct1((float)$i['roi_percentage']))?>%</div><div class="inv-amt" style="margin-top:.3rem"><?=inr((float)$i['amount'])?></div></div></div>
            <div class="inv-progress"><div class="inv-bar" style="width:<?=$pr?>%"></div></div>
            <div class="inv-meta"><span><?=$isAct?($mDone.' of '.(int)$i['duration_months'].' months · '.$h(date('M Y',$st)).'–'.$h(date('M Y',$mt))):((int)$i['duration_months'].' month term')?></span></div>
            <div style="font-size:.7rem;margin-top:.5rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center"><span class="badge <?=$isAct?'bg':($i['status']==='pending'?'bw':'bg')?>"><?=$i['status']==='pending'?'Pending activation':$h(ucfirst($i['status']))?></span><span style="font-size:.68rem;color:var(--muted)">Earned: <strong style="color:var(--success)"><?=inr((float)$i['total_earned'])?></strong></span><?php if($isAct&&$i['next_payout_date']): ?><span style="font-size:.68rem;color:var(--muted)">Next: <strong style="color:var(--gold)"><?=inr($each,2)?> <?=$h(date('M j',strtotime($i['next_payout_date'])))?></strong></span><?php endif; ?></div>
            <?php if($i['status']==='pending'): ?><div style="font-size:.68rem;color:var(--muted);margin-top:.5rem;line-height:1.5">Needs <?=inr((float)$i['amount'])?> in your main wallet (currently <?=inr($wal['main'])?>). Add money under Wallet; we activate it once funded.</div><?php endif; ?>
            <div class="inv-actions"><?php if($isAct||$i['status']==='matured'): ?><button class="inv-act btn-cert" onclick="openCert(<?=(int)$i['id']?>)">🏅 Certificate</button><?php endif; ?><?php if(in_array($i['status'],['active','pending'],true)): ?><button class="inv-act btn-cancel" onclick="openCancel(<?=(int)$i['id']?>,'<?=$h(inr((float)$i['amount']))?>',<?=$isAct?'true':'false'?>)">✕ Cancel</button><?php endif; ?></div>
          </div>
          <?php endforeach; ?>
          <?php if(!array_filter($invs,fn($i)=>!in_array($i['status'],['cancelled','foreclosed'],true))): ?><div class="panel-box"><div class="empty-note">You have no investments yet.<br>Tap <strong style="color:var(--gold);cursor:pointer" onclick="switchPlanTab('all')">All Plans</strong> to begin.</div></div><?php endif; ?>
        </div>
      </div>

      <div id="ptp-all" style="display:none">
        <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:11px;padding:.75rem;margin-bottom:.75rem;font-size:.78rem;color:var(--text2);line-height:1.6">
          🏙 <strong style="color:var(--gold)">Nagpur is growing — don't wait.</strong> Every rupee you invest here grows your city and your wealth. 100% scam-free, government-linked projects, certified payouts.
        </div>
        <?php foreach($plans as $p): $base=(float)$p['roi_percentage'];$min=(float)$p['min_amount'];$perMo=$min*max(0,$base+$FREQ_ADJ[$defFreq])/100/$FREQ_DIV[$defFreq];$dur=(int)$p['min_duration_months']; ?>
        <div class="plan-card<?=$p['is_featured']?' featured':''?>" data-plan="<?=(int)$p['id']?>" data-base="<?=$h($base)?>" data-min="<?=$h($min)?>" data-freq="<?=$defFreq?>">
          <?php if($p['is_featured']): ?><div style="display:flex;justify-content:flex-end;margin-bottom:.35rem"><span style="background:var(--gold);color:#0a0a0a;font-size:.62rem;font-weight:800;padding:.2rem .55rem;border-radius:5px">⭐ MOST POPULAR</span></div><?php endif; ?>
          <?php if(!empty($p['banner_image'])): ?><img src="<?=$h($p['banner_image'])?>" alt="" loading="lazy" style="width:calc(100% + 2rem);margin:-1rem -1rem .75rem;height:120px;object-fit:cover;border-radius:14px 14px 0 0;display:block"><?php endif; ?>\n          <div class="plan-top"><div><div class="plan-name"><?=$h($p['name'])?></div><div style="font-size:.68rem;color:var(--muted);margin-top:.1rem"><?=$h(mb_substr((string)$p['short_description'],0,70))?></div></div><div class="plan-roi"><span class="pr-val"><?=$h(pct1($base))?></span><sup style="font-size:.6rem">%</sup></div></div>
          <div class="plan-info"><div class="pi"><strong><?=inr($min)?></strong>Min. Amount</div><div class="pi"><strong><?=$dur?> Month<?=$dur===1?'':'s'?></strong>Duration</div><div class="pi"><strong><?=$h($FREQ_LBL[$defFreq])?></strong>Payout</div><div class="pi"><strong><?=inr($perMo)?><?=["weekly"=>"/wk","monthly"=>"/mo","yearly"=>"/yr"][$defFreq]?></strong>Per <?=inr($min)?></div></div>
          <div class="payout-sel"><label>Select Payout Frequency</label>
            <div class="payout-tabs">
              <?php foreach($allowedFreq as $fk): $fl=$FREQ_LBL[$fk];$fr=max(0,$base+$FREQ_ADJ[$fk]); ?><button type="button" class="pt-btn<?=$fk===$defFreq?' active':''?>" data-f="<?=$fk?>" onclick="selectPayout(this)"><?=$fl?><br><span style="font-size:.6rem"><?=$h(pct1($fr))?>%<?=$fk===$defFreq?' ★':''?></span></button><?php endforeach; ?>
            </div>
            <div class="payout-note">Min. <?=inr($min)?> · <?=$dur?> month term<?=$p['max_amount']!==null?' · Max '.inr((float)$p['max_amount']):''?></div>
          </div>
          <div class="proj-income"><span class="pj-l"><?=$FREQ_LBL[$defFreq]?> income on <?=inr($min)?></span><strong class="pj-v"><?=inr($perMo)?><?=["weekly"=>"/wk","monthly"=>"/mo","yearly"=>"/yr"][$defFreq]?></strong></div>
          <button class="btn-invest<?=$kycOK?'':' locked'?>" onclick="kycGuard(()=>openInvestModal(this.closest('.plan-card')))"><?=$kycOK?'Invest Now →':'🔒 Complete KYC to Invest'?></button>
        </div>
        <?php endforeach; ?>
        <?php if(!$plans): ?><div class="panel-box"><div class="empty-note">No plans are published yet. Please check back soon.</div></div><?php endif; ?>
      </div>
    </div>

    <!-- VIDEOS -->
    <div class="screen" id="scr-videos">
      <div class="sec" style="margin-top:.3rem"><div class="sec-title">Watch &amp; Learn</div><div style="font-size:.68rem;color:var(--muted)">Official Vanguard Videos</div></div>
      <?php if($videos): ?>
      <div class="video-cat-row">
        <div class="vcat active" onclick="filterVideos(this,0)">All</div>
        <?php foreach($vcats as $cid=>$cn): ?><div class="vcat" onclick="filterVideos(this,<?=(int)$cid?>)"><?=$h($cn)?></div><?php endforeach; ?>
      </div>
      <div class="video-player-wrap" id="featuredPlayer">
        <div style="position:absolute;inset:0;background:linear-gradient(135deg,#1a1a2e 0%,#2d1b69 50%,#1a1a2e 100%);display:flex;align-items:center;justify-content:center;flex-direction:column;gap:.6rem;overflow:hidden" id="featuredThumb" onclick="playFeatured()">
          <?php if($vjs[0]['thumb']): ?><img src="<?=$h($vjs[0]['thumb'])?>" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.55"><?php elseif($vjs[0]['type']==='upload'&&$vjs[0]['src']): ?><video src="<?=$h($vjs[0]['src'])?>#t=0.8" preload="metadata" muted playsinline style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.6;pointer-events:none"></video><?php endif; ?>
          <div style="font-size:2.2rem;position:relative">🏙</div>
          <div style="font-size:.85rem;font-weight:800;color:#fff;text-align:center;padding:0 1rem;position:relative"><?=$h($vjs[0]['title'])?></div>
          <div style="font-size:.7rem;color:rgba(255,255,255,.65);position:relative">Vanguard Group<?=$vjs[0]['dur']?' · '.$h($vjs[0]['dur']):''?></div>
        </div>
        <div class="video-play-btn" id="featuredPlayBtn" style="position:absolute" onclick="playFeatured()">▶</div>
      </div>
      <div class="sec"><div class="sec-title">More Videos</div></div>
      <div class="video-grid" id="videoGrid">
        <?php $grads=['#2d1b69,#1a1a2e','#064e3b,#065f46','#1e3a5f,#1e40af','#7c2d12,#9a3412','#374151,#1f2937','#1a4a1a,#166534','#3b1c6e,#4c1d95','#78350f,#92400e'];foreach($vjs as $k=>$v): ?>
        <div class="video-thumb" data-cat="<?=(int)$v['catId']?>" onclick="openVideo(<?=$k?>)">
          <div class="vt-img" style="background:linear-gradient(135deg,<?=$grads[$k%count($grads)]?>)"><?php if($v['thumb']): ?><img src="<?=$h($v['thumb'])?>" alt="" loading="lazy"><?php elseif($v['type']==='upload'&&$v['src']): ?><video src="<?=$h($v['src'])?>#t=0.8" preload="metadata" muted playsinline></video><?php endif; ?><div class="play-ic">▶</div><?php if($v['dur']): ?><span class="dur"><?=$h($v['dur'])?></span><?php endif; ?></div>
          <div class="vt-info"><div class="vt-title"><?=$h($v['title'])?></div><div class="vt-meta"><?=$h($v['cat']?:'Vanguard')?> · <?=number_format((int)$v['views'])?> views<?=$v['kyc']?' · 🔒':''?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?><div class="panel-box"><div class="empty-note">No videos have been published yet.</div></div><?php endif; ?>
    </div>

    <!-- WALLET -->
    <div class="screen" id="scr-wallet">
      <?php if(!$kycOK): ?>
      <div id="walletLock"><div class="lock-card"><div class="lock-ic">🔒</div><div class="lock-title">Wallet Locked Until KYC</div><div class="lock-sub">Complete your KYC verification to unlock your wallet, start investing, and withdraw your earnings safely.</div><button class="btn btn-gold" style="border:none;padding:.8rem;border-radius:9px;cursor:pointer" onclick="openModal('kyc-modal')">Complete KYC →</button></div></div>
      <?php else: ?>
      <div id="walletUnlocked">
        <div class="sec" style="margin-top:.3rem"><div class="sec-title">My Wallets</div></div>
        <div class="wallet-cards">
          <div class="w-card wc-main"><div class="w-label">Main Wallet</div><div class="w-amt"><?=inr($wal['main'])?></div><div class="w-sub">Available to withdraw</div></div>
          <div class="w-card wc-ref"><div class="w-label">Referral Wallet</div><div class="w-amt"><?=inr($wal['referral'])?></div><div class="w-sub">From <?=count($refs)?> referral<?=count($refs)===1?'':'s'?></div></div>
          <div class="w-card wc-bonus"><div class="w-label">Bonus Wallet</div><div class="w-amt"><?=inr($wal['bonus'])?></div><div class="w-sub">Bonus credits</div></div>
        </div>

        <div class="sec"><div class="sec-title">Add Money</div></div>
        <div class="panel-box" style="padding:.85rem">
          <div class="deposit-tabs">
            <button class="dep-tab active" id="tab-bank" onclick="switchDepTab('bank')">🏦 Bank Transfer</button>
            <button class="dep-tab" id="tab-crypto" onclick="switchDepTab('crypto')">₿ Crypto / USDT</button>
          </div>
          <div class="dep-pane active" id="pane-bank">
            <div class="bank-detail">
              <div style="font-size:.7rem;font-weight:800;color:var(--gold);margin-bottom:.5rem;text-transform:uppercase;letter-spacing:.07em">Company Bank Details</div>
              <?php if($hasBank): foreach([['Name','company_account_name'],['Bank','company_bank_name'],['Account','company_account_number'],['IFSC','company_ifsc'],['UPI','company_upi']] as $b): if($pay[$b[1]]==='')continue; ?>
              <div class="bd-row"><span class="l"><?=$b[0]?></span><span class="v"><?=$h($pay[$b[1]])?></span></div>
              <?php endforeach; else: ?><div class="empty-note" style="padding:.4rem">Payment details have not been published yet. Please contact support before sending any money.</div><?php endif; ?>
            </div>
            <?php if(rzp_enabled()): ?>
            <div class="wallet-connect-card" style="margin-bottom:.85rem">
              <div class="wcc-title">⚡ Pay Online (UPI / Card / Netbanking)</div>
              <div class="wcc-sub">Instant — your wallet is credited automatically after payment.</div>
              <div class="form-fg" style="margin-bottom:.6rem"><input type="number" id="rzpAmt" placeholder="Amount (₹)" min="100" step="1"></div>
              <button type="button" class="btn btn-gold" id="rzpBtn" style="border:none;padding:.8rem;border-radius:9px;cursor:pointer" onclick="payOnline()">Pay with Razorpay →</button>
              <div id="rzpMsg" style="font-size:.7rem;margin-top:.5rem;color:var(--error)"></div>
            </div>
            <?php endif; ?>
            <?php if(setting('payment','payment_qr')!==''): ?>
            <div class="bank-detail" style="text-align:center"><div style="font-size:.7rem;font-weight:800;color:var(--gold);margin-bottom:.5rem;text-transform:uppercase;letter-spacing:.07em">Scan &amp; Pay (UPI QR)</div><img src="<?=$h(setting('payment','payment_qr'))?>" alt="Payment QR" style="max-width:220px;width:100%;border-radius:10px;border:1px solid var(--border);margin:0 auto;display:block;background:#fff"><div style="font-size:.68rem;color:var(--muted);margin-top:.5rem">After paying, enter the UTR below.</div></div>
            <?php endif; ?>
            <form method="post" action="/dashboard/deposit"><?=csrf_field()?><input type="hidden" name="back" value="/dashboard?s=wallet">
              <div class="form-fg"><label>Amount (₹)</label><input type="number" name="amount" placeholder="Min ₹1,000" min="1000" step="0.01" required></div>
              <div class="form-fg"><label>Paid via</label><select name="method"><option value="upi">UPI</option><option value="bank_transfer">Bank transfer (IMPS / NEFT / RTGS)</option></select></div>
              <div class="form-fg"><label>UTR / Reference Number</label><input type="text" name="utr_number" placeholder="UTR from your bank / UPI app" minlength="6" maxlength="40" autocomplete="off" required></div>
              <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;cursor:pointer;font-size:.88rem">Submit Deposit →</button>
              <div style="font-size:.68rem;color:var(--muted);margin-top:.6rem;line-height:1.5">Your wallet is credited after our team verifies the payment. Only pay to the details shown above.</div>
            </form>
          </div>
          <div class="dep-pane" id="pane-crypto">
            <div class="wallet-connect-card">
              <div class="wcc-title">🔗 Connect Your Crypto Wallet</div>
              <div class="wcc-sub">Connect Trust Wallet or MetaMask to link your wallet address to your account for faster, safer deposits.</div>
              <div class="wallet-btns">
                <div class="wallet-btn<?=($ux['crypto_wallet_type']??'')==='trust_wallet'?' connected':''?>" id="btn-tw" onclick="connectWalletBtn('tw')"><span class="wbi">🛡</span><span class="wbn">Trust Wallet</span><span class="wbs" id="tw-status"><?=($ux['crypto_wallet_type']??'')==='trust_wallet'?'✅ Connected':'Tap to connect'?></span></div>
                <div class="wallet-btn<?=($ux['crypto_wallet_type']??'')==='metamask'?' connected':''?>" id="btn-mm" onclick="connectWalletBtn('mm')"><span class="wbi">🦊</span><span class="wbn">MetaMask</span><span class="wbs" id="mm-status"><?=($ux['crypto_wallet_type']??'')==='metamask'?'✅ Connected':'Tap to connect'?></span></div>
              </div>
              <?php if(!empty($ux['crypto_wallet_address'])): ?>
              <form method="post" class="connected-addr show"><?=csrf_field()?><input type="hidden" name="action" value="wallet_unlink"><span class="ca-txt">Connected: <?=$h(substr($ux['crypto_wallet_address'],0,6).'…'.substr($ux['crypto_wallet_address'],-4))?></span><button class="ca-disc" type="submit">Disconnect</button></form>
              <?php endif; ?>
              <form method="post" id="walletForm" class="hide"><?=csrf_field()?><input type="hidden" name="action" value="wallet_link"><input type="hidden" name="address" id="wfAddr"><input type="hidden" name="wtype" id="wfType"></form>
              <div id="walletMsg" style="font-size:.68rem;color:var(--error);margin-top:.5rem;line-height:1.5"></div>
            </div>
            <?php if($pay['usdt_trc20']!==''||$pay['usdt_erc20']!==''): ?>
            <div style="font-size:.78rem;font-weight:700;color:var(--muted);margin-bottom:.6rem;text-transform:uppercase;letter-spacing:.07em">— or send directly to our addresses —</div>
            <?php if($pay['usdt_trc20']!==''): ?><div class="addr-box"><div class="addr-label">USDT (TRC20) <span class="rec">Recommended · Lowest Fee</span></div><div class="addr-val"><?=$h($pay['usdt_trc20'])?></div><button type="button" class="addr-copy" onclick="copyAddr(this,<?=$h(json_encode($pay['usdt_trc20']))?>)">📋 Copy Address</button></div><?php endif; ?>
            <?php if($pay['usdt_erc20']!==''): ?><div class="addr-box"><div class="addr-label">ETH / USDT (ERC20)</div><div class="addr-val"><?=$h($pay['usdt_erc20'])?></div><button type="button" class="addr-copy" onclick="copyAddr(this,<?=$h(json_encode($pay['usdt_erc20']))?>)">📋 Copy Address</button></div><?php endif; ?>
            <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:9px;padding:.75rem;font-size:.72rem;color:var(--text2);line-height:1.6">💱 After sending, submit your transaction hash as the reference in the Bank Transfer form, or notify support<?=$waDisp?': <strong style="color:var(--gold)">'.$h($waDisp).'</strong> on WhatsApp':''?>.</div>
            <?php else: ?><div class="empty-note">Crypto deposit addresses have not been published yet.</div><?php endif; ?>
          </div>
        </div>

        <div class="sec" id="withdrawBox"><div class="sec-title">Withdraw to Bank</div></div>
        <div class="withdraw-wrap">
          <div class="kyc-match-note">⚠ <div>Bank account name must exactly match your KYC name: <strong><?=$h($name)?></strong>. Mismatched accounts are rejected for your security.</div></div>
          <form method="post" action="/dashboard/withdrawal"><?=csrf_field()?><input type="hidden" name="back" value="/dashboard?s=wallet"><input type="hidden" name="payout_method" value="bank">
            <div class="form-fg"><label>Withdraw From</label><select name="wallet_type"><option value="main">Main Wallet — <?=inr($wal['main'])?></option><option value="referral">Referral Wallet — <?=inr($wal['referral'])?></option><option value="bonus">Bonus Wallet — <?=inr($wal['bonus'])?></option></select></div>
            <div class="form-fg"><label>Amount (₹)</label><input type="number" name="amount" placeholder="Min ₹500" min="500" step="0.01" required></div>
            <?php $okBanks=array_values(array_filter($banks,fn($b)=>(int)$b['is_verified']===1)); if($okBanks): ?>
            <div class="form-fg"><label>Send To (admin-approved bank account)</label><select name="bank_account_id" required><?php foreach($okBanks as $b): ?><option value="<?=(int)$b['id']?>"<?=$b['is_primary']?' selected':''?>><?=$h($b['bank_name'])?> ****<?=$h(substr((string)$b['account_number'],-4))?> — <?=$h($b['account_holder_name'])?></option><?php endforeach; ?></select></div>
            <?php elseif($banks): ?>
            <div class="kyc-match-note">⏳ <div>Your bank account is awaiting admin approval. You can withdraw as soon as it is approved.</div></div>
            <?php else: ?>
            <div class="kyc-match-note" style="background:rgba(220,38,38,.06);border-color:rgba(220,38,38,.2);color:var(--error)">⚠ <div>Add your bank account first — it must be approved by an admin and match your KYC name. <a href="#" onclick="openModal('bank-modal');return false" style="color:var(--gold);font-weight:800">Add bank account →</a></div></div>
            <?php endif; ?>
            <div style="background:rgba(220,38,38,.06);border:1px solid rgba(220,38,38,.15);border-radius:8px;padding:.65rem .8rem;font-size:.72rem;color:var(--error);margin-bottom:.85rem;line-height:1.6">TDS (as per Income Tax Act) is deducted from each withdrawal. The requested amount is held until our team pays it out.</div>
            <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;cursor:pointer;font-size:.88rem"<?=$okBanks?'':' disabled'?>>Request Withdrawal →</button>
          </form>
        </div>

        <div class="sec"><div class="sec-title">Wallet Activity</div></div>
        <div class="panel-box" style="padding:.75rem">
          <?php foreach($pendReq as $r): ?>
          <div class="txn txn-<?=$r['kind']==='deposit'?'credit':'debit'?>"><div class="txn-ic"><?=$r['kind']==='deposit'?'💳':'🏦'?></div><div class="txn-txt"><strong><?=$r['kind']==='deposit'?'Deposit request':'Withdrawal request'?> · <?=$h(ucfirst($r['status']))?></strong><span><?=$h($r['ref'])?> · <?=$h(date('M j, Y',strtotime($r['created_at'])))?></span></div><div class="txn-amt" style="color:var(--warn)"><?=inr((float)$r['amount'])?></div></div>
          <?php endforeach; ?>
          <?php foreach($txns as $t): $cr=$t['type']==='credit'; ?>
          <div class="txn txn-<?=$cr?'credit':'debit'?>"><div class="txn-ic"><?=$catIcon[$t['category']]??'💰'?></div><div class="txn-txt"><strong><?=$h($catLabel[$t['category']]??ucfirst($t['category']))?></strong><span><?=$h(date('M j, Y',strtotime($t['created_at'])))?> · <?=$h(mb_substr((string)($t['narration']?:$t['description']),0,34))?></span></div><div class="txn-amt"><?=$cr?'+':'-'?><?=inr((float)$t['amount'])?></div></div>
          <?php endforeach; ?>
          <?php if(!$txns&&!$pendReq): ?><div class="empty-note">No wallet activity yet.</div><?php endif; ?>
        </div>
        <a class="btn" href="/dashboard?download=statement" style="padding:.7rem;border-radius:9px;font-size:.8rem;margin-bottom:.5rem">📄 Download wallet statement (CSV)</a>
      </div>
      <?php endif; ?>
    </div>

    <!-- REFER -->
    <div class="screen" id="scr-refer">
      <div class="sec" style="margin-top:.3rem"><div class="sec-title">Refer &amp; Earn</div><div style="font-size:.68rem;color:var(--muted)"><?=$h($refRateTxt)?>% on referral deposits</div></div>
      <div class="ref-code-card">
        <div class="rc-label">Your Referral Code</div>
        <div class="rc-code"><?=$h($code)?></div>
        <div class="rc-url"><?=$h(preg_replace('#^https?://#','',$refUrl))?></div>
        <div class="ref-share">
          <div class="ref-share-btn wa" onclick="shareWhatsApp()">💬 WhatsApp</div>
          <div class="ref-share-btn" onclick="copyLink()">📋 Copy</div>
          <div class="ref-share-btn" onclick="shareGeneral()">↗ Share</div>
        </div>
      </div>
      <div class="ref-stats">
        <div class="rs"><div class="n"><?=count($refs)?></div><div class="l">Referrals</div></div>
        <div class="rs"><div class="n"><?=inr($refEarned)?></div><div class="l">Earned</div></div>
        <div class="rs"><div class="n"><?=$h($refRateTxt)?>%</div><div class="l">Commission</div></div>
      </div>
      <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:11px;padding:.85rem;font-size:.77rem;color:var(--text2);line-height:1.65;margin-bottom:.75rem">
        📌 <strong style="color:var(--gold)">L1 referrals only — <?=$h($refRateTxt)?>% on their successful deposit.</strong><br>
        Registration alone does not earn a bonus (Level 1 only). It is credited to your Referral Wallet when your referral's deposit is successfully approved.
      </div>
      <div class="panel-box" style="padding:.85rem">
        <div style="font-size:.8rem;font-weight:800;color:var(--text);margin-bottom:.6rem">My Referrals</div>
        <?php foreach($refs as $r): $mob=preg_replace('/\D+/','',(string)$r['mobile']);$mask=strtoupper(mb_substr($r['name'],0,1)).'**** ****'.substr($mob,-4);$did=(float)$r['earned']>0; ?>
        <div class="ref-list-item"><div class="rli-av"><?=$h(strtoupper(mb_substr($r['name'],0,1)))?></div><div class="rli-info"><div class="name"><?=$h($mask)?><?=$r['city']?' · '.$h($r['city']):''?></div><div class="detail"><?=$did?'Deposited '.inr((float)$r['invested']).' · '.$h(date('M Y',strtotime($r['created_at']))):'Registered · No successful deposit yet'?></div></div><div class="rli-earn" <?=$did?'':'style="color:var(--muted)"'?>><?=$did?'+'.inr((float)$r['earned']):'Pending'?></div></div>
        <?php endforeach; ?>
        <?php if(!$refs): ?><div class="empty-note">No referrals yet. Share your link to get started.</div><?php endif; ?>
      </div>
    </div>

    <!-- PROFILE -->
    <div class="screen" id="scr-profile">
      <div class="profile-card">
        <div class="prof-user">
          <div class="prof-av"><?=$h($initial)?></div>
          <div>
            <div class="prof-name"><?=$h($name)?></div>
            <div class="prof-id"><?=$h($code)?> · Member since <?=$h(date('M Y',strtotime((string)($ux['created_at']??'now'))))?></div>
            <span class="kyc-badge <?=$kycOK?'approved':'pending'?>"><?=$h($kycBadge)?></span>
          </div>
        </div>
        <div style="font-size:.7rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem">KYC Documents</div>
        <?php foreach([['pan_card','📋','PAN Card'],['aadhaar_front','🪪','Aadhaar Card (Front)'],['aadhaar_back','🪪','Aadhaar Card (Back)']] as $kd): $d=$kdocs[$kd[0]]??null;$ds=$d['status']??null;
          $line=!$d?'Not uploaded · Required':($ds==='verified'?'Uploaded & Approved':($ds==='rejected'?'Rejected'.($d['rejection_reason']?': '.$d['rejection_reason']:''):'Uploaded · Under review'));
          $right=!$d?'Upload →':($ds==='verified'?'✓':($ds==='rejected'?'Re-upload →':'⏳')); ?>
        <div class="setting-row" onclick="<?=$ds==='verified'?'':"openModal('kyc-modal')"?>"><div class="sr-ic"><?=$kd[1]?></div><div class="sr-txt"><strong><?=$kd[2]?></strong><span><?=$h($line)?></span></div><div class="sr-right"><?=$right?></div></div>
        <?php endforeach; ?>
        <button class="btn btn-gold" style="border:none;padding:.8rem;border-radius:9px;cursor:pointer;margin-top:.5rem;font-size:.85rem" <?=$kycOK?'disabled style="opacity:.6;border:none;padding:.8rem;border-radius:9px;margin-top:.5rem;font-size:.85rem"':'onclick="openModal(\'kyc-modal\')"'?>><?=$kycOK?'✅ KYC Complete':($kyc==='submitted'?'📤 Update KYC Documents':'📤 Submit KYC Documents')?></button>
      </div>

      <div class="profile-card">
        <div style="font-size:.7rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem">My Referrals</div>
        <div class="ref-code-card" style="margin-bottom:.5rem">
          <div class="rc-label">Your Referral Code</div>
          <div class="rc-code"><?=$h($code)?></div>
          <div class="rc-url"><?=$h(preg_replace('#^https?://#','',$refUrl))?></div>
          <div class="ref-share">
            <div class="ref-share-btn wa" onclick="shareWhatsApp()">💬 WhatsApp</div>
            <div class="ref-share-btn" onclick="copyLink()">📋 Copy</div>
            <div class="ref-share-btn" onclick="shareGeneral()">↗ Share</div>
          </div>
        </div>
        <div class="ref-stats">
          <div class="rs"><div class="n"><?=count($refs)?></div><div class="l">Referrals</div></div>
          <div class="rs"><div class="n"><?=inr($refEarned)?></div><div class="l">Earned</div></div>
          <div class="rs"><div class="n"><?=$h($refRateTxt)?>%</div><div class="l">Commission</div></div>
        </div>
      </div>

      <div class="profile-card">
        <div style="font-size:.7rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem">Bank Account</div>
        <?php foreach($banks as $b): ?>
        <div class="setting-row" style="cursor:default"><div class="sr-ic">🏦</div><div class="sr-txt"><strong><?=$h($b['bank_name'])?> — <?=$h($b['account_holder_name'])?></strong><span>A/C ****<?=$h(substr((string)$b['account_number'],-4))?> · <?=$h($b['ifsc_code'])?><?=$b['is_primary']?' · Primary':''?></span></div><div class="sr-right" style="font-size:.68rem;font-weight:800;color:<?=(int)$b['is_verified']?'var(--success)':'var(--warn)'?>"><?=(int)$b['is_verified']?'✓ Approved':'⏳ Pending'?></div></div>
        <?php endforeach; ?>
        <?php if(!$banks): ?><div class="empty-note" style="padding:.4rem">No bank account saved yet. Add one — it will be used for your withdrawals.</div><?php endif; ?>
        <button class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer;font-size:.8rem" onclick="openModal('bank-modal')">+ Add Bank Account</button>
        <div style="font-size:.68rem;color:var(--error);margin-top:.5rem;line-height:1.5">🔒 Saved bank accounts cannot be edited or removed by you. Any change needs admin approval — raise a support ticket. Name must match your KYC name.</div>
      </div>

      <div class="profile-card">
        <div style="font-size:.7rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem">Telegram Updates</div>
        <?php $tgOn=setting('telegram','telegram_bot_token')!==''; if(!empty($ux['telegram_chat_id'])): ?>
        <div class="setting-row" style="cursor:default"><div class="sr-ic">✈️</div><div class="sr-txt"><strong>Telegram bound ✓</strong><span>You get payout, KYC &amp; announcement alerts</span></div>
          <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="tg_unlink"><button type="submit" style="background:none;border:none;color:var(--error);font-size:.7rem;font-weight:700;cursor:pointer">Unbind</button></form></div>
        <?php elseif(!$tgOn): ?>
        <div class="empty-note" style="padding:.4rem">Telegram updates are not available yet.</div>
        <?php elseif(!empty($ux['telegram_bind_code'])): $bot=telegram_bot_username(); ?>
        <div style="font-size:.74rem;color:var(--muted);line-height:1.7;margin-bottom:.6rem">1. Tap <strong>Open Telegram</strong> and press <strong>START</strong> in the bot chat.<br>2. Come back here and tap <strong>Verify</strong>.</div>
        <div style="display:flex;gap:.5rem"><?php if($bot): ?><a class="btn btn-gold" target="_blank" rel="noopener" href="https://t.me/<?=$h($bot)?>?start=<?=$h($ux['telegram_bind_code'])?>" style="flex:1;padding:.7rem;border-radius:9px;font-size:.8rem;border:none">✈ Open Telegram</a><?php endif; ?>
        <form method="post" style="flex:1"><?=csrf_field()?><input type="hidden" name="action" value="tg_check"><button class="btn" type="submit" style="padding:.7rem;border-radius:9px;cursor:pointer;font-size:.8rem">✔ Verify</button></form></div>
        <?php else: ?>
        <div style="font-size:.74rem;color:var(--muted);line-height:1.6;margin-bottom:.6rem">Optional. Bind your Telegram to get payout, KYC and announcement updates instantly.</div>
        <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="tg_start"><button class="btn btn-gold" type="submit" style="border:none;padding:.75rem;border-radius:9px;cursor:pointer;font-size:.82rem">✈ Bind Telegram</button></form>
        <?php endif; ?>
      </div>

      <div class="profile-card">
        <div style="font-size:.7rem;font-weight:800;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem">Account</div>
        <div class="setting-row" onclick="openModal('pw-modal')"><div class="sr-ic">🔑</div><div class="sr-txt"><strong>Change Password</strong></div><div class="sr-right">›</div></div>
        <a class="setting-row" href="/dashboard?download=statement" style="display:flex"><div class="sr-ic">📄</div><div class="sr-txt"><strong>Download My Report</strong><span>Wallet statement (CSV)</span></div><div class="sr-right">›</div></a>
        <div class="setting-row" onclick="openModal('support-modal')"><div class="sr-ic">🎧</div><div class="sr-txt"><strong>Contact Support</strong><span>Raise a ticket<?=$waDisp?' · WhatsApp '.$h($waDisp):''?></span></div><div class="sr-right">›</div></div>
        <form method="post" action="/logout"><?=csrf_field()?><button type="submit" class="setting-row" style="color:var(--error);cursor:pointer"><div class="sr-ic" style="background:rgba(220,38,38,.08)">⬅</div><div class="sr-txt"><strong style="color:var(--error)">Logout</strong></div></button></form>
      </div>
    </div>
  </div>

  <nav class="bottom-nav">
    <button class="nav-item" id="nav-home" onclick="showScreen('home')"><span class="ni">🏠</span><span class="nl">Home</span><div class="nav-dot"></div></button>
    <button class="nav-item" id="nav-plans" onclick="showScreen('plans')"><span class="ni">📈</span><span class="nl">Plans</span><div class="nav-dot"></div></button>
    <button class="nav-item" id="nav-videos" onclick="showScreen('videos')"><span class="ni">▶️</span><span class="nl">Videos</span><div class="nav-dot"></div></button>
    <button class="nav-item" id="nav-wallet" onclick="showScreen('wallet')"><span class="ni">👛</span><span class="nl">Wallet</span><div class="nav-dot"></div></button>
    <button class="nav-item" id="nav-refer" onclick="showScreen('refer')"><span class="ni">🌳</span><span class="nl">Refer</span><div class="nav-dot"></div></button>
    <button class="nav-item" id="nav-profile" onclick="showScreen('profile')"><span class="ni">👤</span><span class="nl">Profile</span><div class="nav-dot"></div></button>
  </nav>
</div>

<!-- CERTIFICATE MODAL -->
<div class="modal-backdrop" id="cert-modal" onclick="closeOnBg(event,this)">
  <div class="modal" style="padding:.85rem;max-height:80vh;max-width:340px;margin:0 auto">
    <div class="modal-pull"></div>
    <div class="cert-wrap"><div class="cert-bg">
      <div class="cert-corner tl"></div><div class="cert-corner tr"></div><div class="cert-corner bl"></div><div class="cert-corner br"></div>
      <div class="cert-inner">
        <div class="cert-logo-row"><div class="cert-logo-ic">V</div><div class="cert-org">Vanguard<em> Group</em></div></div>
        <div class="cert-tagline">Investment Management · Nagpur, Maharashtra</div>
        <div class="cert-divider"><span>✦ CERTIFICATE ✦</span></div>
        <div class="cert-heading">Certificate of Investment</div>
        <div class="cert-certifies">This is to certify that</div>
        <div class="cert-name"><?=$h($name)?></div>
        <div class="cert-plan-desc">has made a confirmed investment in the<br><strong id="cPlan">—</strong><br>with Vanguard Group Investment Management</div>
        <div class="cert-table">
          <div class="cert-row"><span class="cl">Amount Invested</span><span class="cv" id="cAmt"></span></div>
          <div class="cert-row"><span class="cl">Annual Return</span><span class="cv" id="cRoi"></span></div>
          <div class="cert-row"><span class="cl">Payout</span><span class="cv" id="cPay"></span></div>
          <div class="cert-row"><span class="cl">Start → Maturity</span><span class="cv" id="cTerm"></span></div>
          <div class="cert-row"><span class="cl">Total Return</span><span class="cv" id="cTot"></span></div>
        </div>
        <div class="cert-seal-row">
          <div class="cert-seal"><div class="s1">Official<br>Vanguard<br>Seal</div></div>
          <div class="cert-sig-block"><div class="cert-sig-line"></div><div class="cert-sig-name">Authorized Signatory</div><div class="cert-sig-title">Vanguard Group · Nagpur</div></div>
        </div>
        <div class="digisign"><div class="ds-tick">✓</div><span class="ds-txt">Issued electronically by Vanguard Group</span></div>
        <div class="cert-num">Cert No: <strong id="cNo"></strong></div>
      </div>
    </div></div>
    <div class="cert-actions">
      <div style="display:flex;gap:.5rem;margin-top:.6rem">
        <button class="btn btn-gold" style="flex:1;border:none;padding:.7rem;border-radius:9px;cursor:pointer;font-size:.8rem" onclick="window.print()">📥 Save / Print PDF</button>
        <button class="btn" style="flex:1;padding:.7rem;border-radius:9px;cursor:pointer;font-size:.8rem" onclick="shareCert()">💬 Share</button>
      </div>
      <button class="btn" style="margin-top:.4rem;padding:.6rem;border-radius:9px;cursor:pointer;font-size:.8rem" onclick="closeModal('cert-modal')">Close</button>
    </div>
  </div>
</div>

<!-- CANCEL MODAL -->
<div class="modal-backdrop" id="cancel-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <form method="post" style="text-align:center;padding:.5rem 0 .75rem"><?=csrf_field()?><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="investment_id" id="cancelId">
      <div style="font-size:2rem;margin-bottom:.5rem">⚠️</div>
      <div style="font-size:1rem;font-weight:900;color:var(--text);margin-bottom:.4rem">Cancel Investment?</div>
      <div style="font-size:.8rem;color:var(--muted);line-height:1.65;margin-bottom:1rem" id="cancelTxt"></div>
      <div style="background:rgba(5,150,105,.07);border:1px solid rgba(5,150,105,.18);border-radius:11px;padding:.9rem;margin-bottom:.85rem"><div style="font-size:.7rem;color:var(--muted);margin-bottom:.2rem">Investment Amount</div><div style="font-size:1.5rem;font-weight:900;color:var(--success)" id="cancelAmt"></div></div>
      <div style="display:flex;gap:.6rem">
        <button type="button" class="btn" style="flex:1;padding:.8rem;border-radius:9px;cursor:pointer" onclick="closeModal('cancel-modal')">Keep Plan ✓</button>
        <button type="submit" class="btn" style="flex:1;padding:.8rem;border-radius:9px;cursor:pointer;background:rgba(220,38,38,.08);border-color:rgba(220,38,38,.25);color:var(--error)">Confirm Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- INVEST MODAL -->
<div class="modal-backdrop" id="invest-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="invest"><input type="hidden" name="plan_id" id="iPlan">
    <div class="modal-title" id="investTitle">Invest</div>
    <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:11px;padding:.9rem;margin-bottom:1rem;display:flex;justify-content:space-between">
      <div><div style="font-size:.65rem;color:var(--muted);font-weight:700;text-transform:uppercase">Annual Return</div><div style="font-size:1.5rem;font-weight:900;color:var(--gold)" id="iROI">—</div></div>
      <div style="text-align:right"><div style="font-size:.65rem;color:var(--muted);font-weight:700;text-transform:uppercase">Min. Amount</div><div style="font-size:1rem;font-weight:900;color:var(--text)" id="iMin">—</div></div>
    </div>
    <div class="form-fg"><label>Investment Amount (₹)</label><input type="number" name="amount" id="iAmt" placeholder="e.g. 100000" step="0.01" required oninput="calcIncome()"></div>
    <div class="form-fg"><label>Payout Frequency</label>
      <select name="frequency" id="iFreq" onchange="calcIncome()">
        <?php foreach($allowedFreq as $fk): ?><option value="<?=$fk?>"<?=$fk===$defFreq?' selected':''?>><?=$FREQ_LBL[$fk]?><?=$FREQ_ADJ[$fk]>0?' — ROI +'.$FREQ_ADJ[$fk].'%':($FREQ_ADJ[$fk]<0?' — ROI '.$FREQ_ADJ[$fk].'%':' — Standard ROI')?></option><?php endforeach; ?>
      </select>
    </div>
    <div style="background:rgba(5,150,105,.07);border:1px solid rgba(5,150,105,.18);border-radius:9px;padding:.8rem;margin-bottom:.85rem;display:flex;justify-content:space-between;align-items:center"><span style="font-size:.75rem;color:var(--muted)">Projected payout</span><strong style="font-size:1rem;color:var(--success)" id="iCalc">—</strong></div>
    <div style="font-size:.72rem;color:var(--muted);margin-bottom:.85rem;line-height:1.6">🛡 You will receive an Investment Certificate once activated. The amount is debited from your main wallet (<strong><?=inr($wal['main'])?></strong> available) when our team activates the investment — add money in Wallet first if needed. Returns shown are projections, not guarantees.</div>
    <button class="btn btn-gold" type="submit" style="border:none;padding:.9rem;border-radius:9px;font-size:.88rem;cursor:pointer">Confirm Investment →</button>
    <button type="button" class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('invest-modal')">Cancel</button>
    </form>
  </div>
</div>

<!-- BANK MODAL -->
<div class="modal-backdrop" id="bank-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <div class="modal-title">🏦 Add Bank Account</div>
    <div class="kyc-match-note">⚠ <div>Account holder name must exactly match your registered/KYC name: <strong><?=$h($name)?></strong>.</div></div>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="add_bank">
      <div class="form-fg"><label>Account Holder Name</label><input type="text" name="account_holder_name" value="<?=$h($name)?>" required></div>
      <div class="form-fg"><label>Bank Name</label><input type="text" name="bank_name" placeholder="e.g. State Bank of India" required></div>
      <div class="form-fg"><label>Account Number</label><input type="text" name="account_number" inputmode="numeric" maxlength="30" oninput="this.value=this.value.replace(/\D/g,'')" required></div>
      <div class="form-fg"><label>IFSC Code</label><input type="text" name="ifsc_code" maxlength="11" style="text-transform:uppercase" placeholder="SBIN0001234" required></div>
      <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;font-size:.88rem;cursor:pointer">Save Bank Account →</button>
    </form>
    <button class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('bank-modal')">Close</button>
  </div>
</div>
<!-- KYC MODAL -->
<div class="modal-backdrop" id="kyc-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <div class="modal-title">📋 KYC Verification</div>
    <?php if($kycOK): ?><div style="background:rgba(5,150,105,.07);border:1px solid rgba(5,150,105,.2);border-radius:9px;padding:.8rem;margin-bottom:1rem;font-size:.78rem;color:var(--success)">Your KYC is approved. Nothing more to do.</div>
    <?php else: ?>
    <div style="background:rgba(220,38,38,.06);border:1px solid rgba(220,38,38,.18);border-radius:9px;padding:.8rem;margin-bottom:1rem;font-size:.78rem;color:var(--error);line-height:1.6">Complete KYC to unlock investing, withdrawals &amp; referral bonuses. Approved within 24 hours.</div>
    <form method="post" action="/dashboard/kyc" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="back" value="/dashboard?s=profile">
      <div class="form-fg"><label>PAN Card Photo *</label><input type="file" name="pan_card" accept=".jpg,.jpeg,.png,.pdf" style="padding:.5rem;cursor:pointer" <?=isset($kdocs['pan_card'])?'':'required'?>></div>
      <div class="form-fg"><label>Aadhaar Card Front *</label><input type="file" name="aadhaar_front" accept=".jpg,.jpeg,.png,.pdf" style="padding:.5rem;cursor:pointer" <?=isset($kdocs['aadhaar_front'])?'':'required'?>></div>
      <div class="form-fg"><label>Aadhaar Card Back *</label><input type="file" name="aadhaar_back" accept=".jpg,.jpeg,.png,.pdf" style="padding:.5rem;cursor:pointer" <?=isset($kdocs['aadhaar_back'])?'':'required'?>></div>
      <div class="form-fg"><label>PAN Number *</label><input type="text" name="pan_number" value="<?=$h($u['pan_number']??'')?>" placeholder="ABCDE1234F" maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" style="text-transform:uppercase" required></div>
      <div class="form-fg"><label>Aadhaar Number (12 digits)</label><input type="text" name="aadhaar_number" value="<?=$h($u['aadhaar_number']??'')?>" placeholder="12-digit Aadhaar" inputmode="numeric" maxlength="12" pattern="[0-9]{12}"></div>
      <div style="font-size:.7rem;color:var(--muted);margin-bottom:.85rem;line-height:1.5">📌 Name on documents must match your registered name: <strong><?=$h($name)?></strong>. JPG, PNG or PDF, max 5 MB each.</div>
      <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;font-size:.88rem;cursor:pointer">Submit Documents →</button>
    </form>
    <?php endif; ?>
    <button class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('kyc-modal')">Close</button>
  </div>
</div>

<!-- VIDEO MODAL -->
<div class="modal-backdrop" id="video-modal" onclick="closeOnBg(event,this)">
  <div class="modal" style="padding:0;border-radius:16px 16px 0 0;overflow:hidden">
    <div class="player-box" id="videoPlayer"></div>
    <div style="padding:1rem">
      <div style="font-size:.88rem;font-weight:800;color:var(--text);margin-bottom:.25rem" id="videoTitleFull">Video</div>
      <div style="font-size:.72rem;color:var(--muted);margin-bottom:.85rem" id="videoMeta"></div>
      <button class="btn" style="padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeVideo()">Close</button>
    </div>
  </div>
</div>

<!-- NOTIFICATIONS MODAL -->
<div class="modal-backdrop" id="notif-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <div class="modal-title">🔔 Notifications</div>
    <div style="border:1px solid var(--border);border-radius:var(--r);overflow:hidden">
      <?php $rowsN=[];foreach($notifs as $n)$rowsN[]=['c'=>'success','t'=>$n['title'],'s'=>$n['body']];if(!$kycOK)$rowsN[]=['c'=>'warn','t'=>$kyc==='submitted'?'KYC under review':'Complete your KYC','s'=>'Unlock investing &amp; withdrawals'];
      foreach($rowsN as $k=>$n): ?>
      <div style="padding:.8rem;<?=$k<count($rowsN)-1?'border-bottom:1px solid var(--border);':''?>display:flex;align-items:center;gap:.7rem"><div style="width:7px;height:7px;border-radius:50%;background:var(--<?=$n['c']?>);flex-shrink:0"></div><div style="flex:1"><strong style="display:block;font-size:.8rem;font-weight:700;color:var(--text)"><?=$n['c']==='warn'?$n['t']:$h($n['t'])?></strong><span style="font-size:.68rem;color:var(--muted)"><?=$n['c']==='warn'?$n['s']:$h(mb_substr((string)$n['s'],0,120))?></span></div></div>
      <?php endforeach; if(!$rowsN): ?><div class="empty-note">You're all caught up.</div><?php endif; ?>
    </div>
    <button class="btn" style="margin-top:.85rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('notif-modal')">Close</button>
  </div>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div class="modal-backdrop" id="pw-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <div class="modal-title">🔑 Change Password</div>
    <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="change_password">
      <div class="form-fg"><label>Current Password</label><input type="password" name="current_password" autocomplete="current-password" required></div>
      <div class="form-fg"><label>New Password (min 10 characters)</label><input type="password" name="new_password" minlength="10" autocomplete="new-password" required></div>
      <div class="form-fg"><label>Confirm New Password</label><input type="password" name="confirm_password" minlength="10" autocomplete="new-password" required></div>
      <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;font-size:.88rem;cursor:pointer">Update Password →</button>
    </form>
    <button class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('pw-modal')">Close</button>
  </div>
</div>

<!-- SUPPORT MODAL -->
<div class="modal-backdrop" id="support-modal" onclick="closeOnBg(event,this)">
  <div class="modal">
    <div class="modal-pull"></div>
    <div class="modal-title">🎧 Contact Support</div>
    <?php if($waNum!==''): ?><a class="btn" href="https://wa.me/<?=$h($waNum)?>" target="_blank" rel="noopener" style="padding:.7rem;border-radius:9px;margin-bottom:.75rem;background:#25d366;border-color:#25d366;color:#fff">💬 Chat on WhatsApp <?=$h($waDisp)?></a><?php endif; ?>
    <form method="post" action="/dashboard/support"><?=csrf_field()?><input type="hidden" name="back" value="/dashboard?s=profile">
      <div class="form-fg"><label>Subject</label><input type="text" name="subject" maxlength="300" required></div>
      <div class="form-fg"><label>Category</label><select name="category"><option>general</option><option>technical</option><option>investment</option><option>deposit</option><option>withdrawal</option><option>kyc</option><option>referral</option></select></div>
      <div class="form-fg"><label>Message</label><textarea name="message" required></textarea></div>
      <button class="btn btn-gold" type="submit" style="border:none;padding:.85rem;border-radius:9px;font-size:.88rem;cursor:pointer">Create Ticket →</button>
    </form>
    <button class="btn" style="margin-top:.5rem;padding:.7rem;border-radius:9px;cursor:pointer" onclick="closeModal('support-modal')">Close</button>
  </div>
</div>

<script>
const VG={csrf:<?=json_encode(csrf_token())?>,kyc:<?=$kycOK?'true':'false'?>,refUrl:<?=json_encode($refUrl)?>,code:<?=json_encode($code)?>,videos:<?=json_encode($vjs,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES)?>,certs:<?=json_encode($certs,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,adj:{weekly:-1,monthly:0,quarterly:1,yearly:2},div:{weekly:52,monthly:12,quarterly:4,yearly:1},lbl:{weekly:'/week',monthly:'/month',quarterly:'/quarter',yearly:'/year'}};
const inr=n=>'₹'+Math.round(n).toLocaleString('en-IN');
(function(){const h=new Date().getHours();document.getElementById('greeting').textContent=h<12?'Good Morning 🌅':h<17?'Good Afternoon ☀':'Good Evening 🌙';
 const c=document.getElementById('clock');const t=()=>{const d=new Date();c.textContent=d.getHours()+':'+String(d.getMinutes()).padStart(2,'0')};t();setInterval(t,30000)})();

function kycGuard(fn){if(VG.kyc){fn();}else{openModal('kyc-modal');}}
function showScreen(name){
  document.querySelectorAll('.screen').forEach(s=>s.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  const s=document.getElementById('scr-'+name),n=document.getElementById('nav-'+name);
  if(s)s.classList.add('active');if(n)n.classList.add('active');
  document.querySelector('.screen-wrap').scrollTop=0;
}
function openModal(id){document.querySelectorAll('.modal-backdrop').forEach(m=>m.classList.remove('open'));const el=document.getElementById(id);el.classList.add('open');const m=el.querySelector('.modal');if(m){m.scrollTop=0;if(!m.querySelector('.modal-x')){const x=document.createElement('button');x.type='button';x.className='modal-x';x.setAttribute('aria-label','Close');x.textContent='✕';x.onclick=()=>{if(id==='video-modal')closeVideo();else closeModal(id)};m.prepend(x);}}document.body.style.overflow='hidden';}
function closeModal(id){document.getElementById(id).classList.remove('open');if(!document.querySelector('.modal-backdrop.open'))document.body.style.overflow='';}
function closeOnBg(e,el){if(e.target===el){el.classList.remove('open');if(el.id==='video-modal')closeVideo();}}

function openNotifs(){openModal('notif-modal');const d=document.querySelector('.hdr-btn .dot');
  const fd=new FormData();fd.append('_csrf',VG.csrf);fd.append('action','read_notifs');fetch(location.pathname,{method:'POST',body:fd}).catch(()=>{});
  if(d&&VG.kyc)d.remove();}

function switchPlanTab(tab){['mine','all'].forEach(t=>{document.getElementById('itp-'+t).classList.toggle('active',t===tab);document.getElementById('ptp-'+t).style.display=t===tab?'block':'none';});}
function selectPayout(btn){
  const card=btn.closest('.plan-card');
  btn.closest('.payout-tabs').querySelectorAll('.pt-btn').forEach(b=>b.classList.remove('active'));btn.classList.add('active');
  const f=btn.dataset.f;card.dataset.freq=f;
  const roi=Math.max(0,parseFloat(card.dataset.base)+VG.adj[f])/100,min=parseFloat(card.dataset.min);
  card.querySelector('.pj-l').textContent=({weekly:'Weekly',monthly:'Monthly',yearly:'Yearly'})[f]+' income on '+inr(min);
  card.querySelector('.pj-v').textContent=inr(min*roi/VG.div[f])+VG.lbl[f].replace('/month','/mo').replace('/week','/wk').replace('/quarter','/qtr').replace('/year','/yr');
  card.querySelector('.pr-val').textContent=(Math.max(0,parseFloat(card.dataset.base)+VG.adj[f])).toFixed(1);
}
let curBase=0;
function openInvestModal(card){
  const name=card.querySelector('.plan-name').textContent,min=parseFloat(card.dataset.min);
  curBase=parseFloat(card.dataset.base);
  document.getElementById('iPlan').value=card.dataset.plan;
  document.getElementById('investTitle').textContent='Invest in '+name;
  document.getElementById('iROI').textContent=curBase.toFixed(1)+'%';
  document.getElementById('iMin').textContent=inr(min);
  const a=document.getElementById('iAmt');a.value='';a.min=min;a.placeholder='Min '+inr(min);
  document.getElementById('iFreq').value=card.dataset.freq;
  document.getElementById('iCalc').textContent='—';
  openModal('invest-modal');calcIncome();
}
function calcIncome(){
  const amt=parseFloat(document.getElementById('iAmt').value)||0,f=document.getElementById('iFreq').value;
  const roi=Math.max(0,curBase+VG.adj[f])/100;
  document.getElementById('iCalc').textContent=amt?inr(amt*roi/VG.div[f])+VG.lbl[f]:'—';
}
function openCancel(id,amt,active){
  document.getElementById('cancelId').value=id;document.getElementById('cancelAmt').textContent=amt;
  document.getElementById('cancelTxt').textContent=active?'This sends a cancellation request to our team, who will confirm the refund terms for your plan. Already-credited ROI stays in your wallet.':'This request has not been activated yet. Cancelling it simply removes the request.';
  openModal('cancel-modal');
}
function openCert(id){
  const c=VG.certs[id];if(!c)return;
  document.getElementById('cPlan').textContent=c.plan;document.getElementById('cAmt').textContent=c.amount;document.getElementById('cRoi').textContent=c.roi;
  document.getElementById('cPay').textContent=c.payout;document.getElementById('cTerm').textContent=c.term;document.getElementById('cTot').textContent=c.total;document.getElementById('cNo').textContent=c.no;
  window._cert=c;openModal('cert-modal');
}
function shareCert(){const c=window._cert;if(!c)return;window.open('https://wa.me/?text='+encodeURIComponent('My Vanguard Group Investment Certificate\n'+c.plan+'\nAmount: '+c.amount+'\nCert No: '+c.no));}

function switchDepTab(tab){['bank','crypto'].forEach(t=>{const a=document.getElementById('tab-'+t),b=document.getElementById('pane-'+t);if(a)a.classList.toggle('active',t===tab);if(b)b.classList.toggle('active',t===tab);});}
function copyAddr(btn,addr){(navigator.clipboard?navigator.clipboard.writeText(addr):Promise.reject()).catch(()=>{});btn.textContent='✅ Copied!';setTimeout(()=>btn.textContent='📋 Copy Address',2000);}

/* Real wallet connect — uses the injected EIP-1193 provider (MetaMask, or Trust Wallet's in-app browser) */
async function connectWalletBtn(type){
  const msg=document.getElementById('walletMsg');msg.textContent='';
  const eth=window.ethereum;
  let prov=eth;
  if(eth&&eth.providers){prov=eth.providers.find(p=>type==='mm'?p.isMetaMask&&!p.isTrust:p.isTrust)||eth.providers[0];}
  if(type==='tw'&&window.trustwallet)prov=window.trustwallet;
  if(!prov){
    const here=encodeURIComponent(location.href.split('#')[0]);
    msg.innerHTML=(type==='tw'?'Trust Wallet':'MetaMask')+' was not detected in this browser. On your phone, <a style="color:var(--gold);font-weight:800" href="'+(type==='tw'?'https://link.trustwallet.com/open_url?coin_id=60&url=':'https://metamask.app.link/dapp/')+(type==='tw'?here:location.host+location.pathname)+'">open this page inside the '+(type==='tw'?'Trust Wallet':'MetaMask')+' app →</a>';
    return;
  }
  try{
    const accts=await prov.request({method:'eth_requestAccounts'});
    if(!accts||!accts[0])throw new Error('No account returned');
    document.getElementById('wfAddr').value=accts[0];document.getElementById('wfType').value=type==='tw'?'trust_wallet':'metamask';
    document.getElementById('walletForm').submit();
  }catch(e){msg.textContent='Connection was cancelled or failed.';}
}

/* Razorpay */
function loadRzp(){return new Promise((res,rej)=>{if(window.Razorpay)return res();const sc=document.createElement('script');sc.src='https://checkout.razorpay.com/v1/checkout.js';sc.onload=res;sc.onerror=()=>rej();document.head.appendChild(sc);});}
async function payOnline(){
  const msg=document.getElementById('rzpMsg'),btn=document.getElementById('rzpBtn');msg.textContent='';
  const amt=parseFloat(document.getElementById('rzpAmt').value)||0;if(amt<100){msg.textContent='Enter at least ₹100.';return;}
  btn.disabled=true;
  try{
    const fd=new FormData();fd.append('_csrf',VG.csrf);fd.append('action','rzp_order');fd.append('amount',amt);
    const r=await (await fetch(location.pathname,{method:'POST',body:fd})).json();if(!r.ok)throw new Error(r.error);
    await loadRzp();
    new Razorpay({key:r.key,amount:r.amount,currency:'INR',name:'Vanguard Group',description:'Wallet top-up',order_id:r.order_id,prefill:{name:r.name,email:r.email,contact:r.contact},theme:{color:'#c8973a'},
      handler:async function(p){const f2=new FormData();f2.append('_csrf',VG.csrf);f2.append('action','rzp_verify');f2.append('razorpay_order_id',p.razorpay_order_id);f2.append('razorpay_payment_id',p.razorpay_payment_id);f2.append('razorpay_signature',p.razorpay_signature);
        const v=await (await fetch(location.pathname,{method:'POST',body:f2})).json();if(v.ok)location.href='/dashboard?s=wallet';else msg.textContent=v.error||'Verification failed — contact support with your payment ID.';},
      modal:{ondismiss:()=>{btn.disabled=false}}}).open();
  }catch(e){msg.textContent=e.message||'Could not start payment.';btn.disabled=false;}
}
/* Videos */
let curCat=0;
function filterVideos(btn,cat){document.querySelectorAll('.vcat').forEach(b=>b.classList.remove('active'));btn.classList.add('active');
  document.querySelectorAll('.video-thumb').forEach(v=>{v.style.display=(cat===0||parseInt(v.dataset.cat)===cat)?'block':'none';});}
function buildPlayer(v){
  if(v.type==='youtube'&&v.vid)return '<iframe src="https://www.youtube-nocookie.com/embed/'+encodeURIComponent(v.vid)+'?autoplay=1&rel=0" allow="autoplay;encrypted-media;picture-in-picture" allowfullscreen></iframe>';
  if(v.type==='vimeo'&&v.vid)return '<iframe src="https://player.vimeo.com/video/'+encodeURIComponent(v.vid)+'?autoplay=1" allow="autoplay;fullscreen" allowfullscreen></iframe>';
  const s=(v.src||'').replace(/"/g,'&quot;');
  return '<video src="'+s+'" controls autoplay playsinline controlsList="nodownload"></video>';
}
function countView(v){const fd=new FormData();fd.append('_csrf',VG.csrf);fd.append('action','video_view');fd.append('id',v.id);fetch(location.pathname,{method:'POST',body:fd}).catch(()=>{});}
function openVideo(i){
  const v=VG.videos[i];if(!v)return;
  if(v.kyc&&!VG.kyc){openModal('kyc-modal');return;}
  document.getElementById('videoPlayer').innerHTML=buildPlayer(v);
  document.getElementById('videoTitleFull').textContent=v.title;
  document.getElementById('videoMeta').textContent=(v.cat||'Vanguard')+(v.dur?' · '+v.dur:'');
  openModal('video-modal');countView(v);
}
function closeVideo(){document.getElementById('videoPlayer').innerHTML='';closeModal('video-modal');}
function playFeatured(){
  const v=VG.videos[0];if(!v)return;
  if(v.kyc&&!VG.kyc){openModal('kyc-modal');return;}
  const box=document.getElementById('featuredPlayer');
  box.innerHTML='<div class="player-box" style="position:absolute;inset:0;aspect-ratio:auto">'+buildPlayer(v)+'</div>';countView(v);
}

/* Share / Refer */
function shareWhatsApp(){
  const msg='🏙 Nagpur is growing — and so is my investment!\n\nI earn regular returns with Vanguard Group — real projects, transparent paperwork.\n\nJoin me: '+VG.refUrl+'\n\n(Returns are projections and not guaranteed. Read the plan documents before investing.)';
  window.open('https://wa.me/?text='+encodeURIComponent(msg));
}
function copyLink(){
  const done=()=>alert('✅ Referral link copied!');
  if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(VG.refUrl).then(done).catch(()=>prompt('Copy your referral link:',VG.refUrl));}
  else prompt('Copy your referral link:',VG.refUrl);
}
function shareGeneral(){if(navigator.share)navigator.share({title:'Vanguard Group',text:'Join me on Vanguard Group',url:VG.refUrl}).catch(()=>{});else copyLink();}

/* initial screen */
showScreen(<?=json_encode($s0)?>);

<?php if($tab0==='crypto'): ?>switchDepTab('crypto');<?php endif; ?>
</script>
</body>
</html>
