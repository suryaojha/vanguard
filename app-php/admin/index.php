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

if($module==='dashboard'){
 $safeCount=static function(string $sql):int{try{return (int)db()->query($sql)->fetchColumn();}catch(Throwable $e){return 0;}};
 $safeRows=static function(string $sql):array{try{return db()->query($sql)->fetchAll();}catch(Throwable $e){return [];}};
 $fmt=static fn($n):string=>'₹'.number_format((float)$n,2);
 $totalUsers=$safeCount("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL");
 $newUsers=$safeCount("SELECT COUNT(*) FROM users WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) AND deleted_at IS NULL");
 $activeInvestments=$safeCount("SELECT COUNT(*) FROM investments WHERE status='active'");
 $pendingKyc=$safeCount("SELECT COUNT(*) FROM users WHERE kyc_status IN ('pending','submitted')");
 $pendingDeposits=$safeCount("SELECT COUNT(*) FROM deposits WHERE status IN ('pending','processing')");
 $pendingWithdrawals=$safeCount("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','processing')");
 $openTickets=$safeCount("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')");
 $walletTotal=0.0;try{$walletTotal=(float)$pdo->query("SELECT COALESCE(SUM(balance),0) FROM wallets WHERE is_active=1")->fetchColumn();}catch(Throwable $e){}
 $depositTotal=0.0;$withdrawalTotal=0.0;
 try{$depositTotal=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='completed'")->fetchColumn();}catch(Throwable $e){}
 try{$withdrawalTotal=(float)$pdo->query("SELECT COALESCE(SUM(net_amount),0) FROM withdrawals WHERE status='completed'")->fetchColumn();}catch(Throwable $e){}
 $donut=static function(array $items):string{
  $colors=['#1d4ed8','#0f9f6e','#d97706','#dc4665','#7c3aed','#0891b2','#64748b'];$total=array_sum(array_map(static fn($x)=>(int)$x['total'],$items));if($total<=0)return 'conic-gradient(#e2e8f0 0 100%)';$parts=[];$cursor=0.0;foreach($items as $i=>$item){$value=max(0,(int)$item['total']);if(!$value)continue;$next=$cursor+($value/$total*100);$parts[]=$colors[$i%count($colors)].' '.number_format($cursor,2,'.','').'%' .' '.number_format($next,2,'.','').'%';$cursor=$next;}return 'conic-gradient('.implode(',',$parts).')';
 };
 $legend=static function(array $items):string{$colors=['#1d4ed8','#0f9f6e','#d97706','#dc4665','#7c3aed','#0891b2','#64748b'];$out='';foreach($items as $i=>$item){$out.='<div class="admin-legend-row"><i style="background:'.$colors[$i%count($colors)].'"></i><span>'.e(ucwords(str_replace(['_','-'],' ',$item['label']))).'</span><b>'.(int)$item['total'].'</b></div>';}return $out;};
 $kycRaw=$safeRows("SELECT kyc_status AS label,COUNT(*) AS total FROM users GROUP BY kyc_status ORDER BY total DESC");
 $depositRaw=$safeRows("SELECT status AS label,COUNT(*) AS total FROM deposits GROUP BY status ORDER BY total DESC");
 $withdrawRaw=$safeRows("SELECT status AS label,COUNT(*) AS total FROM withdrawals GROUP BY status ORDER BY total DESC");
 $investmentRaw=$safeRows("SELECT status AS label,COUNT(*) AS total FROM investments GROUP BY status ORDER BY total DESC");
 $daily=$safeRows("SELECT DATE(created_at) AS day,COUNT(*) AS total FROM users WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND deleted_at IS NULL GROUP BY DATE(created_at) ORDER BY day");
 $dailyMap=[];foreach($daily as $d)$dailyMap[$d['day']]=(int)$d['total'];$dailyBars='';$maxDaily=max(1,...array_values($dailyMap?:[0]));for($i=6;$i>=0;$i--){$day=date('Y-m-d',strtotime('-'.$i.' day'));$val=$dailyMap[$day]??0;$height=max(3,(int)round($val/$maxDaily*100));$dailyBars.='<div class="admin-bar-col"><b>'.(int)$val.'</b><span style="height:'.$height.'%"></span><small>'.date('D',strtotime($day)).'</small></div>';}
 $recent=$safeRows("SELECT name,email,kyc_status,created_at FROM users WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 6");
 echo '<section class="admin-welcome"><div><span class="admin-kicker">VANGUARD / CONTROL CENTRE</span><h1>Admin overview</h1><p>Live snapshot of platform activity and review queues.</p></div><div class="admin-date">'.e(date('d M Y')).'<small>'.e(date('l')).'</small></div></section>';
 echo '<section class="admin-kpis">';
 $cards=[['Total users',$totalUsers,'People registered','♙'],['New this week',$newUsers,'Last 7 days','↗'],['Active investments',$activeInvestments,'Currently active','◈'],['Wallet balances',$fmt($walletTotal),'Across active wallets','₹'],['Pending deposits',$pendingDeposits,'Needs payment verification','↓'],['Pending withdrawals',$pendingWithdrawals,'Needs admin review','↑'],['KYC reviews',$pendingKyc,'Pending or submitted','✓'],['Open support',$openTickets,'Open / in progress','✉']];
 foreach($cards as $c)echo '<article class="admin-kpi"><span class="admin-kpi-icon">'.e($c[3]).'</span><small>'.e($c[0]).'</small><strong>'.e($c[1]).'</strong><em>'.e($c[2]).'</em></article>';
 echo '</section>';
 echo '<section class="admin-finance-strip"><div><small>Verified deposits</small><strong>'.e($fmt($depositTotal)).'</strong></div><div><small>Completed withdrawals</small><strong>'.e($fmt($withdrawalTotal)).'</strong></div><div><small>Net movement*</small><strong>'.e($fmt($depositTotal-$withdrawalTotal)).'</strong></div><p>*Completed deposit amount minus completed withdrawal amount; not profit or available cash.</p></section>';
 echo '<section class="admin-chart-grid">';
 foreach([['KYC status',$kycRaw],['Deposit requests',$depositRaw],['Withdrawal requests',$withdrawRaw],['Investment status',$investmentRaw]] as $chart){$items=$chart[1];$sum=array_sum(array_map(static fn($x)=>(int)$x['total'],$items));echo '<article class="admin-panel"><div class="admin-panel-head"><div><h2>'.e($chart[0]).'</h2><p>Record distribution</p></div><b>'.(int)$sum.'</b></div><div class="admin-donut-row"><div class="admin-donut" style="background:'.$donut($items).'"><div><strong>'.(int)$sum.'</strong><small>Total</small></div></div><div class="admin-legend">'.($items?$legend($items):'<p class="admin-muted">No records yet</p>').'</div></div></article>';}
 echo '</section>';
 echo '<section class="admin-lower-grid"><article class="admin-panel"><div class="admin-panel-head"><div><h2>New registrations</h2><p>Daily sign-ups · last 7 days</p></div><span class="admin-tag">7 DAYS</span></div><div class="admin-bars">'.$dailyBars.'</div></article><article class="admin-panel"><div class="admin-panel-head"><div><h2>Quick actions</h2><p>Go directly to a review queue</p></div></div><div class="admin-quick-links"><a href="/admin/deposits"><span>↓</span><b>Review deposits</b><small>'.(int)$pendingDeposits.' waiting</small></a><a href="/admin/withdrawals"><span>↑</span><b>Review withdrawals</b><small>'.(int)$pendingWithdrawals.' waiting</small></a><a href="/admin/kyc"><span>✓</span><b>Verify KYC</b><small>'.(int)$pendingKyc.' waiting</small></a><a href="/admin/users"><span>♙</span><b>Manage users</b><small>'.(int)$totalUsers.' total users</small></a></div></article></section>';
 echo '<section class="admin-panel admin-recent"><div class="admin-panel-head"><div><h2>Recently registered users</h2><p>Latest six accounts</p></div><a href="/admin/users">View all →</a></div><div class="table-wrap"><table><tr><th>User</th><th>Email</th><th>KYC</th><th>Joined</th></tr>';
 foreach($recent as $r)echo '<tr><td>'.e($r['name']).'</td><td>'.e($r['email']).'</td><td><span class="admin-status">'.e($r['kyc_status']).'</span></td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td></tr>';
 if(!$recent)echo '<tr><td colspan="4">No users registered yet.</td></tr>';echo '</table></div></section>';
}elseif($module==='users'){
 if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='update_user_status'){$id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'active');if(!in_array($status,['active','inactive','suspended','blocked'],true))throw new RuntimeException('Invalid user status.');$pdo->prepare('UPDATE users SET status=?,updated_at=NOW() WHERE id=?')->execute([$status,$id]);flash('User status updated.','success');redirect('/admin/users');}

 $rows=$pdo->query("SELECT id,name,email,mobile,city,kyc_status,status,created_at FROM users ORDER BY id DESC LIMIT 300")->fetchAll();echo '<section class="admin-panel"><div class="admin-panel-head"><div><h2>User management</h2><p>Review accounts and control account access</p></div><span class="admin-tag">'.count($rows).' shown</span></div><div class="table-wrap"><table><tr><th>ID</th><th>Name / Email</th><th>Mobile</th><th>City</th><th>KYC</th><th>Account status</th><th>Joined</th></tr>';foreach($rows as $r){echo '<tr><td>'.(int)$r['id'].'</td><td><b>'.e($r['name']).'</b><small>'.e($r['email']).'</small></td><td>'.e($r['mobile']).'</td><td>'.e($r['city']).'</td><td>'.e($r['kyc_status']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><select name="status"><option value="active"'.($r['status']==='active'?' selected':'').'>Active</option><option value="inactive"'.($r['status']==='inactive'?' selected':'').'>Inactive</option><option value="suspended"'.($r['status']==='suspended'?' selected':'').'>Suspended</option><option value="blocked"'.($r['status']==='blocked'?' selected':'').'>Blocked</option></select><button class="btn" name="action" value="update_user_status">Save</button></form></td><td>'.e($r['created_at']).'</td></tr>';}if(!$rows)echo '<tr><td colspan="7">No users registered.</td></tr>';echo '</table></div></section>';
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
