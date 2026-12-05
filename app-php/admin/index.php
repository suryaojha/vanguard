<?php
declare(strict_types=1);
$u=require_login();if(!is_admin($u)){http_response_code(403);page_start('Access denied');echo '<div class="card"><h1>Access denied</h1></div>';page_end();exit;}
$pdo=db();$path=trim(app_request_path(),'/');$module=basename($path);if($module==='admin'||$module==='')$module='dashboard';
verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=(string)($_POST['action']??'');
 try{
  if($module==='kyc'&&in_array($action,['approve','reject'],true)){
   $id=(int)($_POST['id']??0);$reason=trim((string)($_POST['reason']??''));
   $pdo->beginTransaction();$q=$pdo->prepare("SELECT user_id FROM user_kyc_documents WHERE id=? FOR UPDATE");$q->execute([$id]);$uid=$q->fetchColumn();if(!$uid)throw new RuntimeException('KYC record not found.');
   $status=$action==='approve'?'verified':'rejected';$pdo->prepare("UPDATE user_kyc_documents SET status=?,rejection_reason=?,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$status,$action==='reject'?$reason:null,$u['id'],$id]);
   $q=$pdo->prepare("SELECT COUNT(*) FROM user_kyc_documents WHERE user_id=? AND status<>'verified'");$q->execute([$uid]);$pending=(int)$q->fetchColumn();
   if($action==='reject')$pdo->prepare("UPDATE users SET kyc_status='rejected',updated_at=NOW() WHERE id=?")->execute([$uid]);elseif($pending===0)$pdo->prepare("UPDATE users SET kyc_status='approved',kyc_approved_at=NOW(),kyc_approved_by=?,updated_at=NOW() WHERE id=?")->execute([$u['id'],$uid]);
   $pdo->commit();flash('KYC decision saved.','success');
  }elseif($module==='deposits'&&in_array($action,['approve','reject'],true)){
   $id=(int)($_POST['id']??0);$note=trim((string)($_POST['note']??''));
   if($id<1)throw new RuntimeException('Invalid deposit request.');
   $pdo->beginTransaction();
   $q=$pdo->prepare("SELECT * FROM deposits WHERE id=? FOR UPDATE");$q->execute([$id]);$deposit=$q->fetch();
   if(!$deposit)throw new RuntimeException('Deposit request not found.');
   if((int)$deposit['wallet_credited']===1||$deposit['status']==='completed')throw new RuntimeException('This deposit has already been credited.');
   if(!in_array($deposit['status'],['pending','processing'],true))throw new RuntimeException('This deposit is no longer awaiting review.');
   if($action==='reject'){
    $pdo->prepare("UPDATE deposits SET status='failed',admin_note=?,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$note!==''?$note:'Payment could not be verified.',$u['id'],$id]);
    $pdo->commit();flash('Deposit request rejected. No wallet credit was made.','success');
   }else{
    $pdo->prepare("INSERT INTO wallets(user_id,wallet_type,balance,locked_balance,total_credited,total_debited,currency,is_active,created_at,updated_at) VALUES(?,'main',0,0,0,0,'INR',1,NOW(),NOW()) ON DUPLICATE KEY UPDATE is_active=1")->execute([$deposit['user_id']]);
    $q=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type='main' FOR UPDATE");$q->execute([$deposit['user_id']]);$wallet=$q->fetch();
    if(!$wallet)throw new RuntimeException('Main wallet could not be created.');
    $amount=(float)$deposit['amount'];$before=(float)$wallet['balance'];$after=round($before+$amount,2);
    $pdo->prepare("UPDATE wallets SET balance=?,total_credited=total_credited+?,updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format($amount,2,'.',''),$wallet['id']]);
    $txn='VG-TXN-'.strtoupper(bin2hex(random_bytes(5)));
    $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,narration,status,performed_by,ip_address,created_at,updated_at) VALUES(?,?,?,'main','credit','deposit',?,?,?,'deposit',?,?,?,'completed',?,?,NOW(),NOW())")->execute([$txn,$deposit['user_id'],$wallet['id'],number_format($amount,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$id,'Verified deposit '.$deposit['deposit_id'],'Deposit approved · '.$deposit['method'],$u['id'],$_SERVER['REMOTE_ADDR']??null]);
    $txnId=(int)$pdo->lastInsertId();
    $pdo->prepare("UPDATE deposits SET status='completed',wallet_credited=1,wallet_credit_txn_id=?,admin_note=?,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$txnId,$note!==''?$note:null,$u['id'],$id]);
    $pdo->commit();flash('Deposit approved and wallet credited.','success');
   }
  }elseif($module==='plans'&&$action==='save'){
   $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$type=(string)($_POST['plan_type']??'fixed_return');$roi=(float)($_POST['roi_percentage']??0);$min=(float)($_POST['min_amount']??0);$max=($_POST['max_amount']??'')!==''?(float)$_POST['max_amount']:null;$duration=max(1,(int)($_POST['min_duration_months']??1));$frequency=(string)($_POST['payout_frequency']??'monthly');
   if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug)||$roi<0||$min<=0||!in_array($type,['fixed_return','monthly_income','land_development','rental_income','lockin','flexible','government_project'],true)||!in_array($frequency,['monthly','quarterly','yearly','on_maturity','weekly'],true))throw new RuntimeException('Check plan fields.');
   if($id){$pdo->prepare("UPDATE investment_plans SET name=?,slug=?,plan_type=?,roi_percentage=?,min_amount=?,max_amount=?,min_duration_months=?,payout_frequency=?,updated_by=?,updated_at=NOW() WHERE id=?")->execute([$name,$slug,$type,$roi,$min,$max,$duration,$frequency,$u['id'],$id]);}
   else{$pdo->prepare("INSERT INTO investment_plans(name,slug,plan_type,roi_percentage,min_amount,max_amount,min_duration_months,payout_frequency,created_by,updated_by,is_active,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,1,NOW(),NOW())")->execute([$name,$slug,$type,$roi,$min,$max,$duration,$frequency,$u['id'],$u['id']]);}
   flash('Plan saved.','success');
  }elseif($module==='plans'&&$action==='toggle'){
   $id=(int)($_POST['id']??0);$pdo->prepare("UPDATE investment_plans SET is_active=IF(is_active=1,0,1),updated_by=?,updated_at=NOW() WHERE id=?")->execute([$u['id'],$id]);flash('Plan status updated.','success');
  }elseif($module==='tickets'&&$action==='status'){
   $id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'');if(!in_array($status,['open','in_progress','waiting_user','resolved','closed'],true))throw new RuntimeException('Invalid ticket status.');$pdo->prepare("UPDATE support_tickets SET status=?,updated_at=NOW() WHERE id=?")->execute([$status,$id]);flash('Ticket updated.','success');
  }else throw new RuntimeException('This action is not available.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getMessage(),'error');}
 redirect('/admin/'.$module);
}
page_start('Admin · '.ucfirst($module));
echo '<div class="card"><h1>Admin control panel</h1><nav class="grid"><a class="btn" href="/admin/users">Users</a><a class="btn" href="/admin/kyc">KYC review</a><a class="btn" href="/admin/plans">Investment plans</a><a class="btn" href="/admin/deposits">Deposits</a><a class="btn" href="/admin/withdrawals">Withdrawals</a><a class="btn" href="/admin/tickets">Support</a><a class="btn" href="/admin/leads">Leads</a><a class="btn" href="/admin/projects">Projects</a><a class="btn" href="/admin/videos">Videos</a><a class="btn" href="/admin/settings">Settings</a></nav></div>';
if($module==='dashboard'){
 $queries=['Users'=>"SELECT COUNT(*) FROM users",'Active investments'=>"SELECT COUNT(*) FROM investments WHERE status='active'",'Pending KYC'=>"SELECT COUNT(*) FROM users WHERE kyc_status IN ('pending','submitted')",'Pending deposits'=>"SELECT COUNT(*) FROM deposits WHERE status='pending'",'Pending withdrawals'=>"SELECT COUNT(*) FROM withdrawals WHERE status='pending'",'Open tickets'=>"SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')"];
 echo '<div class="grid">';foreach($queries as $label=>$sql){try{$v=$pdo->query($sql)->fetchColumn();}catch(Throwable $e){$v='—';}echo '<div class="card"><small>'.e($label).'</small><h2>'.e($v).'</h2></div>';}echo '</div>';
}elseif($module==='users'){
 $rows=$pdo->query("SELECT id,name,email,mobile,city,kyc_status,status,created_at FROM users ORDER BY id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>Users</h2><div class="table-wrap"><table><tr><th>ID</th><th>Name</th><th>Email</th><th>Mobile</th><th>City</th><th>KYC</th><th>Status</th><th>Joined</th></tr>';foreach($rows as $r)echo '<tr><td>'.(int)$r['id'].'</td><td>'.e($r['name']).'</td><td>'.e($r['email']).'</td><td>'.e($r['mobile']).'</td><td>'.e($r['city']).'</td><td>'.e($r['kyc_status']).'</td><td>'.e($r['status']).'</td><td>'.e($r['created_at']).'</td></tr>';echo '</table></div></div>';
}elseif($module==='kyc'){
 $rows=$pdo->query("SELECT d.id,d.user_id,d.document_type,d.original_name,d.status,d.rejection_reason,d.created_at,u.name,u.email FROM user_kyc_documents d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>KYC document review</h2><div class="table-wrap"><table><tr><th>User</th><th>Document</th><th>File</th><th>Status</th><th>Decision</th></tr>';foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br>'.e($r['email']).'</td><td>'.e($r['document_type']).'</td><td>'.e($r['original_name']).'</td><td>'.e($r['status']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="text" name="reason" placeholder="Reason if rejecting"><button class="btn" name="action" value="approve">Approve</button> <button class="btn" name="action" value="reject">Reject</button></form></td></tr>';}echo '</table></div></div>';
}elseif($module==='plans'){
 $rows=$pdo->query("SELECT id,name,slug,plan_type,roi_percentage,min_amount,max_amount,is_active FROM investment_plans ORDER BY id DESC")->fetchAll();echo '<div class="card"><h2>Create / edit plan</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="save"><div class="grid"><div><label>Plan name</label><input name="name" required></div><div><label>Slug</label><input name="slug" pattern="[a-z0-9-]+" required></div><div><label>Plan type</label><select name="plan_type"><option>fixed_return</option><option>monthly_income</option><option>land_development</option><option>rental_income</option><option>lockin</option><option>flexible</option><option>government_project</option></select></div><div><label>Annual ROI % (only if legally approved)</label><input type="number" step=".0001" min="0" name="roi_percentage" required></div><div><label>Minimum amount</label><input type="number" step=".01" min=".01" name="min_amount" required></div><div><label>Maximum amount (optional)</label><input type="number" step=".01" name="max_amount"></div><div><label>Minimum duration months</label><input type="number" min="1" name="min_duration_months" value="1"></div><div><label>Payout frequency</label><select name="payout_frequency"><option>monthly</option><option>quarterly</option><option>yearly</option><option>on_maturity</option><option>weekly</option></select></div></div><button class="btn primary">Create plan</button></form></div><div class="card"><h2>Existing plans</h2><div class="table-wrap"><table><tr><th>Name</th><th>ROI</th><th>Min</th><th>Max</th><th>Status</th><th>Action</th></tr>';foreach($rows as $r)echo '<tr><td>'.e($r['name']).'</td><td>'.e($r['roi_percentage']).'%</td><td>₹'.number_format((float)$r['min_amount'],2).'</td><td>'.e($r['max_amount']).'</td><td>'.($r['is_active']?'Active':'Inactive').'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form></td></tr>';echo '</table></div></div>';
}elseif($module==='tickets'){
 $rows=$pdo->query("SELECT t.id,t.ticket_id,t.subject,t.category,t.status,t.created_at,u.name FROM support_tickets t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>Support tickets</h2><div class="table-wrap"><table><tr><th>Ticket</th><th>User</th><th>Subject</th><th>Category</th><th>Status</th><th>Update</th></tr>';foreach($rows as $r)echo '<tr><td>'.e($r['ticket_id']).'</td><td>'.e($r['name']).'</td><td>'.e($r['subject']).'</td><td>'.e($r['category']).'</td><td>'.e($r['status']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><select name="status"><option>open</option><option>in_progress</option><option>waiting_user</option><option>resolved</option><option>closed</option></select><button class="btn" name="action" value="status">Save</button></form></td></tr>';echo '</table></div></div>';
}elseif($module==='deposits'){
 $rows=$pdo->query("SELECT d.id,d.deposit_id,d.amount,d.method,d.utr_number,d.status,d.created_at,u.name,u.email FROM deposits d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Deposit requests</h2><p>Verify the payment in the receiving bank / UPI account before approving. Approval credits the user wallet once.</p><div class="table-wrap"><table><tr><th>User</th><th>Reference</th><th>Amount</th><th>Method</th><th>UTR</th><th>Status</th><th>Decision</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['deposit_id']).'</td><td>₹'.number_format((float)$r['amount'],2).'</td><td>'.e($r['method']).'</td><td>'.e($r['utr_number']??'—').'</td><td>'.e($r['status']).'</td><td>';
 if(in_array($r['status'],['pending','processing'],true)){echo '<form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input name="note" placeholder="Optional admin note"><button class="btn primary" name="action" value="approve" onclick="return confirm(\'Verify payment and credit this wallet?\')">Approve & credit</button> <button class="btn" name="action" value="reject" onclick="return confirm(\'Reject this deposit request?\')">Reject</button></form>';}else{echo '—';}
 echo '</td></tr>';}
 if(!$rows)echo '<tr><td colspan="7">No deposit requests.</td></tr>';
 echo '</table></div></div>';
}else{
 $tables=['withdrawals'=>['title'=>'Withdrawal requests','sql'=>"SELECT withdrawal_id,amount,net_amount,type,status,created_at FROM withdrawals ORDER BY id DESC LIMIT 200"],'leads'=>['title'=>'Enquiries / leads','sql'=>"SELECT name,email,mobile,city,type,status,created_at FROM leads ORDER BY id DESC LIMIT 200"],'projects'=>['title'=>'Featured projects','sql'=>"SELECT name,city,project_status,is_active FROM featured_projects ORDER BY id DESC LIMIT 200"],'videos'=>['title'=>'Videos','sql'=>"SELECT title,video_type,is_active,is_featured FROM videos ORDER BY id DESC LIMIT 200"],'settings'=>['title'=>'Settings (read only)','sql'=>"SELECT `group`,`key`,label,type FROM settings ORDER BY `group`,`key` LIMIT 300"]];
 if(isset($tables[$module])){$spec=$tables[$module];$rows=$pdo->query($spec['sql'])->fetchAll();echo '<div class="card"><h2>'.e($spec['title']).'</h2><div class="table-wrap"><table>';if($rows){echo '<tr>';foreach(array_keys($rows[0]) as $h)echo '<th>'.e($h).'</th>';echo '</tr>';foreach($rows as $r){echo '<tr>';foreach($r as $v)echo '<td>'.e($v).'</td>';echo '</tr>';}}else echo '<tr><td>No records.</td></tr>';echo '</table></div></div>';}else echo '<div class="card">Unknown admin module.</div>';
}
page_end();
