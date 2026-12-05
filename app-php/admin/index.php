<?php
declare(strict_types=1);
$u=require_login();if(!is_admin($u)){http_response_code(403);page_start('Access denied');echo '<div class="card"><h1>Access denied</h1></div>';page_end();exit;}
$pdo=db();$path=trim(app_request_path(),'/');$module=basename($path);if($module==='admin'||$module==='')$module='dashboard';
verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=(string)($_POST['action']??'');
 try{
  if($module==='videos'&&$action==='save'){
   $id=(int)($_POST['id']??0);$title=trim((string)($_POST['title']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$type=(string)($_POST['video_type']??'youtube');$url=trim((string)($_POST['video_url']??''));$videoId=trim((string)($_POST['video_id']??''));$description=trim((string)($_POST['description']??''));$thumb=trim((string)($_POST['thumbnail_url']??''));$category=(int)($_POST['category_id']??0);$duration=(int)($_POST['duration_seconds']??0);$sort=(int)($_POST['sort_order']??0);
   if($title===''||!preg_match('/^[a-z0-9-]+$/',$slug)||!in_array($type,['youtube','vimeo','upload'],true))throw new RuntimeException('Enter a title, URL-safe slug and valid video type.');
   $filePath=null;
   if($type==='upload'){
    $url='';
    if(isset($_FILES['video_file'])&&($_FILES['video_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
     $file=$_FILES['video_file'];
     if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK)throw new RuntimeException('Video upload failed. Check cPanel upload limits.');
     if((int)$file['size']<1||(int)$file['size']>200*1024*1024)throw new RuntimeException('Video must be smaller than 200 MB.');
     $ext=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
     if(!in_array($ext,['mp4','webm'],true))throw new RuntimeException('Choose an MP4 or WebM video.');
     $mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
     $allowed=['mp4'=>['video/mp4','application/mp4'],'webm'=>['video/webm']];
     if(!in_array($mime,$allowed[$ext],true))throw new RuntimeException('The selected file is not a valid video.');
     $dir=APP_ROOT.'/uploads/videos';
     if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Cannot create uploads/videos. Check hosting permissions.');
     if(!is_writable($dir))throw new RuntimeException('uploads/videos is not writable. Set folder permission to 755.');
     $stored=bin2hex(random_bytes(16)).'.'.$ext;
     if(!move_uploaded_file((string)$file['tmp_name'],$dir.'/'.$stored))throw new RuntimeException('Could not save video. Check folder permissions.');
     $filePath=app_url('uploads/videos/'.$stored);
     $url=$filePath;
    }elseif($id>0){
     $q=$pdo->prepare("SELECT file_path,video_url FROM videos WHERE id=? AND deleted_at IS NULL");
     $q->execute([$id]);$existing=$q->fetch();
     $filePath=$existing['file_path']??null;$url=$existing['video_url']??'';
    }
    if($url===''||(!filter_var($url,FILTER_VALIDATE_URL)&&!str_starts_with($url,'/')))throw new RuntimeException('Choose a video file from your device gallery.');
    $videoId='';
   }else{
    if($url!==''&&!filter_var($url,FILTER_VALIDATE_URL))throw new RuntimeException('Video URL must be a valid URL.');
   }
   if($thumb!==''&&!filter_var($thumb,FILTER_VALIDATE_URL))throw new RuntimeException('Thumbnail must be a valid URL.');
   if($type==='youtube'&&$videoId===''&&$url!==''){if(preg_match('~(?:youtu\\.be/|youtube\\.com/(?:watch\\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~',$url,$m))$videoId=$m[1];}
   if($type==='vimeo'&&$videoId===''&&$url!==''&&preg_match('~vimeo\\.com/(?:video/)?([0-9]+)~',$url,$m))$videoId=$m[1];
   if(in_array($type,['youtube','vimeo'],true)&&$videoId==='')throw new RuntimeException('Could not detect the video ID. Paste a valid YouTube/Vimeo URL or enter the video ID.');
   if($type==='upload'&&$url==='')throw new RuntimeException('For uploaded videos, provide the hosted video URL in the Video URL field.');
   if($category>0){$q=$pdo->prepare("SELECT COUNT(*) FROM video_categories WHERE id=? AND is_active=1");$q->execute([$category]);if(!(int)$q->fetchColumn())throw new RuntimeException('Selected video category is unavailable.');}else $category=null;
   $fields=[$category,$title,$slug,$description!==''?$description:null,$type,$url!==''?$url:null,$videoId!==''?$videoId:null,$filePath,$thumb!==''?$thumb:null,$duration>0?$duration:null,isset($_POST['requires_kyc'])?1:0,isset($_POST['is_featured'])?1:0,isset($_POST['is_active'])?1:0,$sort];
   if($id>0){$fields[]=$id;$pdo->prepare("UPDATE videos SET category_id=?,title=?,slug=?,description=?,video_type=?,video_url=?,video_id=?,file_path=?,thumbnail_url=?,duration_seconds=?,requires_kyc=?,is_featured=?,is_active=?,sort_order=?,updated_at=NOW() WHERE id=? AND deleted_at IS NULL")->execute($fields);}
   else{$fields[]=$u['id'];$pdo->prepare("INSERT INTO videos(category_id,title,slug,description,video_type,video_url,video_id,file_path,thumbnail_url,duration_seconds,requires_kyc,is_featured,is_active,sort_order,uploaded_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())")->execute($fields);}
   flash('Video saved. It will appear in the customer video gallery when active.','success');
  }elseif($module==='videos'&&$action==='toggle'){
   $id=(int)($_POST['id']??0);$pdo->prepare("UPDATE videos SET is_active=IF(is_active=1,0,1),updated_at=NOW() WHERE id=? AND deleted_at IS NULL")->execute([$id]);flash('Video visibility updated.','success');
  }elseif($module==='videos'&&$action==='delete'){
   $id=(int)($_POST['id']??0);$pdo->prepare("UPDATE videos SET is_active=0,deleted_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$id]);flash('Video archived; record retained.','success');
  }elseif($module==='users'&&$action==='save_user'){
   $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$mobile=preg_replace('/\\D+/','',(string)($_POST['mobile']??''));$city=trim((string)($_POST['city']??''));$state=trim((string)($_POST['state']??''));$status=(string)($_POST['status']??'active');
   if($id<1||$name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||!preg_match('/^[0-9]{10,15}$/',$mobile)||!in_array($status,['active','inactive','suspended','blocked'],true))throw new RuntimeException('Check user details.');
   if($id===(int)$u['id']&&$status!=='active')throw new RuntimeException('You cannot disable your own admin account.');
   $pdo->prepare("UPDATE users SET name=?,email=?,mobile=?,city=?,state=?,status=?,updated_at=NOW() WHERE id=? AND deleted_at IS NULL")->execute([$name,$email,$mobile,$city,$state,$status,$id]);flash('User profile saved.','success');
  }elseif($module==='users'&&$action==='delete_user'){
   $id=(int)($_POST['id']??0);if($id<1||$id===(int)$u['id'])throw new RuntimeException('You cannot archive this admin account.');
   $q=$pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id=? AND status IN ('active','pending')");$q->execute([$id]);if((int)$q->fetchColumn()>0)throw new RuntimeException('User has active/pending investments. Suspend instead of archiving.');
   $pdo->prepare("UPDATE users SET status='blocked',deleted_at=NOW(),updated_at=NOW() WHERE id=? AND deleted_at IS NULL")->execute([$id]);flash('User archived; financial history retained.','success');
  }elseif($module==='plans'&&$action==='delete_plan'){
   $id=(int)($_POST['id']??0);$q=$pdo->prepare("SELECT COUNT(*) FROM investments WHERE plan_id=? AND status IN ('active','pending')");$q->execute([$id]);if((int)$q->fetchColumn()>0)throw new RuntimeException('Plan has active/pending investments. Deactivate it instead.');$pdo->prepare("UPDATE investment_plans SET is_active=0,deleted_at=NOW(),updated_by=?,updated_at=NOW() WHERE id=?")->execute([$u['id'],$id]);flash('Plan archived; investment history retained.','success');
  }elseif($module==='kyc'&&in_array($action,['approve','reject'],true)){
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
  }elseif($module==='users'&&$action==='update_user_status'){
   $id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'active');if($id<1||!in_array($status,['active','inactive','suspended','blocked'],true))throw new RuntimeException('Invalid user status.');$pdo->prepare('UPDATE users SET status=?,updated_at=NOW() WHERE id=?')->execute([$status,$id]);flash('User status updated.','success');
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
 $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT id,name,email,mobile,city,state,status FROM users WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
 echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit user':'User management').'</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="save_user"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid">';
 foreach(['name'=>'Full name','email'=>'Email','mobile'=>'Mobile','city'=>'City','state'=>'State'] as $field=>$label)echo '<label>'.e($label).'<input name="'.e($field).'" value="'.e($edit[$field]??'').'" required></label>';
 echo '<label>Account status<select name="status">';foreach(['active','inactive','suspended','blocked'] as $st)echo '<option value="'.$st.'"'.(($edit['status']??'active')===$st?' selected':'').'>'.ucfirst($st).'</option>';echo '</select></label></div><button class="btn primary">Save user</button> '.($edit?'<a class="btn" href="/admin/users">Cancel</a>':'').'</form></div>';
 $rows=$pdo->query("SELECT id,name,email,mobile,city,kyc_status,status,created_at FROM users WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>All users</h2><div class="table-wrap"><table><tr><th>User</th><th>Mobile</th><th>City</th><th>KYC</th><th>Status</th><th>Joined</th><th>Actions</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['mobile']).'</td><td>'.e($r['city']).'</td><td>'.e($r['kyc_status']).'</td><td>'.e($r['status']).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td><a class="btn" href="/admin/users?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="status" value="'.($r['status']==='active'?'suspended':'active').'"><button class="btn" name="action" value="update_user_status">'.($r['status']==='active'?'Suspend':'Activate').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive this user?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete_user">Archive</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="7">No users.</td></tr>';echo '</table></div></div>';
}elseif($module==='kyc'){
 $rows=$pdo->query("SELECT d.id,d.user_id,d.document_type,d.original_name,d.status,d.rejection_reason,d.created_at,u.name,u.email FROM user_kyc_documents d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>KYC document review</h2><div class="table-wrap"><table><tr><th>User</th><th>Document</th><th>File</th><th>Status</th><th>Decision</th></tr>';foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br>'.e($r['email']).'</td><td>'.e($r['document_type']).'</td><td>'.e($r['original_name']).'</td><td>'.e($r['status']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="text" name="reason" placeholder="Reason if rejecting"><button class="btn" name="action" value="approve">Approve</button> <button class="btn" name="action" value="reject">Reject</button></form></td></tr>';}echo '</table></div></div>';
}elseif($module==='plans'){
 $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM investment_plans WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
 $v=static fn($k,$d='')=>e($edit[$k]??$d);
 echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit plan':'Create plan').'</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>Name<input name="name" value="'.$v('name').'" required></label><label>Slug<input name="slug" pattern="[a-z0-9-]+" value="'.$v('slug').'" required></label><label>Plan type<select name="plan_type">';foreach(['fixed_return','monthly_income','land_development','rental_income','lockin','flexible','government_project'] as $x)echo '<option'.(($edit['plan_type']??'fixed_return')===$x?' selected':'').'>'.$x.'</option>';echo '</select></label><label>Annual ROI % (legally approved only)<input type="number" step=".0001" min="0" name="roi_percentage" value="'.$v('roi_percentage','0').'" required></label><label>Minimum amount<input type="number" step=".01" min=".01" name="min_amount" value="'.$v('min_amount').'" required></label><label>Maximum amount<input type="number" step=".01" name="max_amount" value="'.$v('max_amount').'"></label><label>Minimum months<input type="number" min="1" name="min_duration_months" value="'.$v('min_duration_months','1').'"></label><label>Maximum months<input type="number" min="1" name="max_duration_months" value="'.$v('max_duration_months').'"></label><label>Payout<select name="payout_frequency">';foreach(['monthly','quarterly','yearly','on_maturity','weekly'] as $x)echo '<option'.(($edit['payout_frequency']??'monthly')===$x?' selected':'').'>'.$x.'</option>';echo '</select></label><label>Risk<select name="risk_level">';foreach(['low','medium','high'] as $x)echo '<option'.(($edit['risk_level']??'medium')===$x?' selected':'').'>'.$x.'</option>';echo '</select></label><label>City<input name="target_city" value="'.$v('target_city').'"></label><label>Short description<input name="short_description" value="'.$v('short_description').'"></label><label>Banner URL<input name="banner_image" value="'.$v('banner_image').'"></label><label>Active<select name="is_active"><option value="1">Active</option><option value="0"'.(isset($edit['is_active'])&&!$edit['is_active']?' selected':'').'>Inactive</option></select></label></div><label>Description<textarea name="description" rows="3">'.$v('description').'</textarea></label><label>Terms<textarea name="terms_conditions" rows="3">'.$v('terms_conditions').'</textarea></label><button class="btn primary">'.($edit?'Save changes':'Create plan').'</button> '.($edit?'<a class="btn" href="/admin/plans">Cancel</a>':'').'</form></div>';
 $rows=$pdo->query("SELECT id,name,slug,roi_percentage,min_amount,max_amount,is_active,is_featured FROM investment_plans WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>Plan catalogue</h2><div class="table-wrap"><table><tr><th>Plan</th><th>ROI</th><th>Minimum</th><th>Maximum</th><th>Status</th><th>Actions</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['slug']).'</small></td><td>'.e($r['roi_percentage']).'%</td><td>₹'.number_format((float)$r['min_amount'],2).'</td><td>'.e($r['max_amount']??'—').'</td><td>'.($r['is_active']?'Active':'Inactive').'</td><td><a class="btn" href="/admin/plans?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive plan?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete_plan">Archive</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="6">No plans.</td></tr>';echo '</table></div></div>';
}elseif($module==='videos'){
 $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM videos WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
 $cats=$pdo->query("SELECT id,name FROM video_categories WHERE is_active=1 ORDER BY sort_order,name")->fetchAll();
 $v=static fn($k,$d='')=>e($edit[$k]??$d);
 echo '<div class="card admin-edit-card"><div class="admin-panel-head"><div><h2>'.($edit?'Edit video':'Add a video').'</h2><p>Choose a video from your phone/computer gallery (MP4 or WebM, up to 200 MB). YouTube/Vimeo links are also supported.</p></div>'.($edit?'<a href="/admin/videos">Cancel edit</a>':'').'</div><form method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>Video title<input name="title" maxlength="400" value="'.$v('title').'" required></label><label>Slug<input name="slug" pattern="[a-z0-9-]+" value="'.$v('slug').'" placeholder="intro-to-vanguard" required></label><label>Video type<select name="video_type">';foreach(['youtube','vimeo','upload'] as $x)echo '<option value="'.$x.'"'.(($edit['video_type']??'youtube')===$x?' selected':'').'>'.ucfirst($x).'</option>';echo '</select></label><label>Choose video from gallery<input type="file" name="video_file" accept="video/mp4,video/webm,.mp4,.webm"><small>Required for Upload type. Leave empty when editing to keep current file.</small></label><label>Video URL<input type="url" name="video_url" value="'.$v('video_url').'" placeholder="https://youtu.be/..."></label><label>Video ID (optional if URL provided)<input name="video_id" value="'.$v('video_id').'"></label><label>Thumbnail image URL<input type="url" name="thumbnail_url" value="'.$v('thumbnail_url').'"></label><label>Category<select name="category_id"><option value="0">No category</option>';foreach($cats as $cat)echo '<option value="'.(int)$cat['id'].'"'.((int)($edit['category_id']??0)===(int)$cat['id']?' selected':'').'>'.e($cat['name']).'</option>';echo '</select></label><label>Duration in seconds<input type="number" min="0" name="duration_seconds" value="'.$v('duration_seconds','0').'"></label><label>Sort order<input type="number" min="0" name="sort_order" value="'.$v('sort_order','0').'"></label><label class="admin-check-label"><input type="checkbox" name="requires_kyc" value="1"'.(!empty($edit['requires_kyc'])?' checked':'').'> KYC approval required</label><label class="admin-check-label"><input type="checkbox" name="is_featured" value="1"'.(!empty($edit['is_featured'])?' checked':'').'> Featured video</label><label class="admin-check-label"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Visible to customers</label></div><label>Description<textarea name="description" rows="3">'.$v('description').'</textarea></label><button class="btn primary">'.($edit?'Save video':'Add video').'</button></form></div>';
 $rows=$pdo->query("SELECT v.id,v.title,v.slug,v.video_type,v.video_url,v.is_active,v.is_featured,v.requires_kyc,v.created_at,c.name category FROM videos v LEFT JOIN video_categories c ON c.id=v.category_id WHERE v.deleted_at IS NULL ORDER BY v.id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Video library</h2><div class="table-wrap"><table><tr><th>Video</th><th>Type / category</th><th>KYC</th><th>Featured</th><th>Visibility</th><th>Actions</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['title']).'<br><small>'.e($r['slug']).'</small></td><td>'.e($r['video_type']).' · '.e($r['category']??'Uncategorised').'</td><td>'.($r['requires_kyc']?'Required':'No').'</td><td>'.($r['is_featured']?'Yes':'No').'</td><td>'.($r['is_active']?'Active':'Hidden').'</td><td><a class="btn" href="/admin/videos?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">'.($r['is_active']?'Hide':'Show').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive this video?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Archive</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="6">No videos yet. Use Add a video above.</td></tr>';echo '</table></div></div>';
}elseif($module==='tickets'){}elseif($module==='deposits'){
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
