<?php
declare(strict_types=1);
$u=current_user();
if(!$u)redirect('/admin/login');
if(!is_admin($u)){flash('That account does not have administrator access. Sign in with an admin account.','error');redirect('/admin/login');}
ensure_schema();
require_once __DIR__.'/admin-extra.php';
$pdo=db();$path=trim(app_request_path(),'/');$module=basename($path);if($module==='admin'||$module==='')$module='dashboard';
verify_csrf();
/* Secure KYC document viewer (files live in storage/kyc, blocked from direct web access) */
if($module==='kyc'&&isset($_GET['file'])){
 $q=$pdo->prepare("SELECT file_path,mime_type FROM user_kyc_documents WHERE id=?");$q->execute([(int)$_GET['file']]);$doc=$q->fetch();
 $root=realpath(APP_ROOT.'/storage/kyc');$full=$doc?realpath(APP_ROOT.'/'.$doc['file_path']):false;
 if(!$doc||!$root||!$full||!str_starts_with($full,$root)||!is_file($full)){http_response_code(404);exit('Document not found.');}
 header('Content-Type: '.($doc['mime_type']?:'application/octet-stream'));header('Content-Length: '.filesize($full));header('X-Content-Type-Options: nosniff');header('Cache-Control: private,no-store');readfile($full);exit;
}
/* ── homepage content save ── */
if($_SERVER['REQUEST_METHOD']==='POST'&&$module==='homepage'){
 $action=(string)($_POST['action']??'');
 if($action==='save_homepage'){
  $fields=['hero_badge','hero_title_1','hero_title_2','hero_title_3','hero_subtitle','tagline_patience','tagline_patience_sub','tagline_patience_sub2','tagline_city','tagline_city_sub','kpi_investors','kpi_aum','kpi_return','kpi_payout','kpi_years','about_title','about_sub','cta_title','cta_sub','company_name','phone','whatsapp','email','address','cin'];
  foreach($fields as $k){
   $v=trim((string)($_POST[$k]??''));
   $grp=in_array($k,['company_name','phone','whatsapp','email','address','cin'],true)?'site':'homepage';
   $pdo->prepare("INSERT INTO settings(`group`,`key`,`value`,`type`,`label`,`updated_by`,`updated_at`) VALUES(?,?,?,'text',?,?,NOW()) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),`updated_by`=VALUES(`updated_by`),`updated_at`=NOW()")->execute([$grp,$k,$v,ucwords(str_replace('_',' ',$k)),$u['id']]);
  }
  flash('Homepage content saved. Changes are live immediately.','success');
 }
 redirect('/admin/homepage');
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=(string)($_POST['action']??'');
 try{
  if(admin_extra_post($module,$action,$pdo,$u)){
  }elseif($module==='videos'&&$action==='save'){
   $id=(int)($_POST['id']??0);$title=trim((string)($_POST['title']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));$type=(string)($_POST['video_type']??'upload');$url=trim((string)($_POST['video_url']??''));$videoId=trim((string)($_POST['video_id']??''));$description=trim((string)($_POST['description']??''));$thumb=trim((string)($_POST['thumbnail_url']??''));$category=(int)($_POST['category_id']??0);$duration=(int)($_POST['duration_seconds']??0);$sort=(int)($_POST['sort_order']??0);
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
   if($thumb!==''&&!filter_var($thumb,FILTER_VALIDATE_URL)&&!str_starts_with($thumb,'/'))throw new RuntimeException('Thumbnail must be a valid URL.');
   if($type==='youtube'&&$videoId===''&&$url!==''){if(preg_match('~(?:youtu\\.be/|youtube\\.com/(?:watch\\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~',$url,$m))$videoId=$m[1];}
   if($type==='vimeo'&&$videoId===''&&$url!==''&&preg_match('~vimeo\\.com/(?:video/)?([0-9]+)~',$url,$m))$videoId=$m[1];
   if(in_array($type,['youtube','vimeo'],true)&&$videoId==='')throw new RuntimeException('Could not detect the video ID. Paste a valid YouTube/Vimeo URL or enter the video ID.');
   if($category>0){$q=$pdo->prepare("SELECT COUNT(*) FROM video_categories WHERE id=? AND is_active=1");$q->execute([$category]);if(!(int)$q->fetchColumn())throw new RuntimeException('Selected video category is unavailable.');}else $category=null;
   if(!empty($_POST['thumb_data'])){$gen=save_data_jpeg((string)$_POST['thumb_data'],'videos','cover');if($gen)$thumb=$gen;}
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
    $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,narration,status,performed_by,ip_address,created_at,updated_at) VALUES(?,?,?,'main','credit','deposit',?,?,?,'deposit',?,?,?,'completed',?,?,NOW(),NOW())")->execute([$txn,$deposit['user_id'],$wallet['id'],number_format($amount,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$id,'Verified deposit '.$deposit['deposit_id'],'Deposit approved - '.$deposit['method'],$u['id'],$_SERVER['REMOTE_ADDR']??null]);
    $txnId=(int)$pdo->lastInsertId();
    $pdo->prepare("UPDATE deposits SET status='completed',wallet_credited=1,wallet_credit_txn_id=?,admin_note=?,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$txnId,$note!==''?$note:null,$u['id'],$id]);
    pay_referral_commission($pdo,(int)$deposit['user_id'],$amount,$id);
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
  }elseif($module==='projects'&&in_array($action,['save','toggle','delete'],true)){
   if($action==='toggle'){$id=(int)($_POST['id']??0);$pdo->prepare("UPDATE featured_projects SET is_active=IF(is_active=1,0,1),updated_at=NOW() WHERE id=?")->execute([$id]);flash('Project visibility updated.','success');}
   elseif($action==='delete'){$id=(int)($_POST['id']??0);$pdo->prepare("UPDATE featured_projects SET is_active=0,deleted_at=NOW() WHERE id=?")->execute([$id]);flash('Project archived.','success');}
   else{
    $id=(int)($_POST['id']??0);
    $name=trim((string)($_POST['name']??''));$slug=strtolower(preg_replace('/[^a-z0-9]+/','-',trim((string)($_POST['slug']??'')),''));$city=trim((string)($_POST['city']??'Nagpur'));$ptype=(string)($_POST['project_type']??'infrastructure');$desc=trim((string)($_POST['description']??''));$rMin=(float)($_POST['expected_roi_min']??0);$rMax=(float)($_POST['expected_roi_max']??0);$status=(string)($_POST['project_status']??'announced');$oLink=trim((string)($_POST['official_link']??''));$featured=isset($_POST['is_featured'])?1:0;$active=isset($_POST['is_active'])?1:0;
    if($name===''||$slug==='')throw new RuntimeException('Project name and slug are required.');
    if(!in_array($ptype,['sez','corridor','metro','smart_city','industrial_park','infrastructure','housing','agriculture','township','it_park','other'],true))$ptype='infrastructure';
    if(!in_array($status,['announced','approved','under_construction','completed','operational'],true))$status='announced';
    /* Handle banner image upload */
    $bannerPath=null;
    if(isset($_FILES['banner_image'])&&($_FILES['banner_image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
     $file=$_FILES['banner_image'];
     if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK)throw new RuntimeException('Image upload failed. Check hosting upload limits.');
     if((int)$file['size']<1||(int)$file['size']>5*1024*1024)throw new RuntimeException('Image must be under 5 MB.');
     $ext=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
     if(!in_array($ext,['jpg','jpeg','png','webp'],true))throw new RuntimeException('Image must be JPG, PNG, or WebP.');
     $mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
     if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('File is not a valid image.');
     $dir=APP_ROOT.'/uploads/projects';
     if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Cannot create uploads/projects. Check permissions.');
     if(!is_writable($dir))throw new RuntimeException('uploads/projects is not writable. Set folder permission to 755 in cPanel.');
     $stored='proj-'.bin2hex(random_bytes(8)).'.'.$ext;
     if(!move_uploaded_file((string)$file['tmp_name'],$dir.'/'.$stored))throw new RuntimeException('Could not save image. Check folder permissions.');
     $bannerPath=app_url('uploads/projects/'.$stored);
    }elseif($id>0&&is_null($bannerPath)){
     $q=$pdo->prepare("SELECT banner_image FROM featured_projects WHERE id=?");$q->execute([$id]);$bannerPath=$q->fetchColumn()?:null;
    }
    if($id>0){
     $pdo->prepare("UPDATE featured_projects SET name=?,slug=?,city=?,project_type=?,description=?,expected_roi_min=?,expected_roi_max=?,project_status=?,official_link=?,banner_image=?,is_featured=?,is_active=?,updated_by=?,updated_at=NOW() WHERE id=?")->execute([$name,$slug,$city,$ptype,$desc,$rMin,$rMax,$status,$oLink?:null,$bannerPath,$featured,$active,$u['id'],$id]);
    }else{
     $pdo->prepare("INSERT INTO featured_projects(name,slug,city,project_type,description,expected_roi_min,expected_roi_max,project_status,official_link,banner_image,is_featured,is_active,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())")->execute([$name,$slug,$city,$ptype,$desc,$rMin,$rMax,$status,$oLink?:null,$bannerPath,$featured,$active,$u['id'],$u['id']]);
    }
    flash('Project saved.','success');
   }
  }elseif($module==='testimonials'&&in_array($action,['save','toggle','delete'],true)){
   if($action==='toggle'){$id=(int)($_POST['id']??0);$pdo->prepare("UPDATE testimonials SET is_approved=IF(is_approved=1,0,1) WHERE id=?")->execute([$id]);flash('Testimonial updated.','success');}
   elseif($action==='delete'){$id=(int)($_POST['id']??0);$pdo->prepare("DELETE FROM testimonials WHERE id=?")->execute([$id]);flash('Testimonial deleted.','success');}
   else{
    $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$city=trim((string)($_POST['city']??'Nagpur'));$desig=trim((string)($_POST['designation']??''));$rating=max(1,min(5,(int)($_POST['rating']??5)));$review=trim((string)($_POST['review']??''));$sort=(int)($_POST['sort_order']??0);$featured=isset($_POST['is_featured'])?1:0;$approved=isset($_POST['is_approved'])?1:0;
    if($name===''||$review==='')throw new RuntimeException('Name and review are required.');
    /* Photo upload */
    $photo=null;
    if(isset($_FILES['photo'])&&($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
     $file=$_FILES['photo'];if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK)throw new RuntimeException('Photo upload failed.');
     if((int)$file['size']>2*1024*1024)throw new RuntimeException('Photo must be under 2 MB.');
     $ext=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
     if(!in_array($ext,['jpg','jpeg','png','webp'],true))throw new RuntimeException('Photo must be JPG, PNG, or WebP.');
     $mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
     if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Not a valid image.');
     $dir=APP_ROOT.'/uploads/testimonials';
     if(!is_dir($dir))mkdir($dir,0755,true);
     $stored='testi-'.bin2hex(random_bytes(6)).'.'.$ext;
     if(move_uploaded_file((string)$file['tmp_name'],$dir.'/'.$stored))$photo=app_url('uploads/testimonials/'.$stored);
    }elseif($id>0){$q=$pdo->prepare("SELECT photo FROM testimonials WHERE id=?");$q->execute([$id]);$photo=$q->fetchColumn()?:null;}
    if($id>0){$pdo->prepare("UPDATE testimonials SET name=?,city=?,designation=?,rating=?,review=?,photo=?,is_featured=?,is_approved=?,sort_order=? WHERE id=?")->execute([$name,$city,$desig,$rating,$review,$photo,$featured,$approved,$sort,$id]);}
    else{$pdo->prepare("INSERT INTO testimonials(name,city,designation,rating,review,photo,is_featured,is_approved,sort_order,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())")->execute([$name,$city,$desig,$rating,$review,$photo,$featured,$approved,$sort]);}
    flash('Testimonial saved.','success');
   }
  }elseif($module==='faqs'&&in_array($action,['save','toggle','delete'],true)){
   if($action==='toggle'){$id=(int)($_POST['id']??0);$pdo->prepare("UPDATE faqs SET is_active=IF(is_active=1,0,1),updated_at=NOW() WHERE id=?")->execute([$id]);flash('FAQ updated.','success');}
   elseif($action==='delete'){$id=(int)($_POST['id']??0);$pdo->prepare("DELETE FROM faqs WHERE id=?")->execute([$id]);flash('FAQ deleted.','success');}
   else{
    $id=(int)($_POST['id']??0);$cat=trim((string)($_POST['category']??'general'));$q=trim((string)($_POST['question']??''));$a=trim((string)($_POST['answer']??''));$sort=(int)($_POST['sort_order']??0);$active=isset($_POST['is_active'])?1:0;
    if($q===''||$a==='')throw new RuntimeException('Question and answer are required.');
    if($id>0){$pdo->prepare("UPDATE faqs SET category=?,question=?,answer=?,sort_order=?,is_active=?,updated_at=NOW() WHERE id=?")->execute([$cat,$q,$a,$sort,$active,$id]);}
    else{$pdo->prepare("INSERT INTO faqs(category,question,answer,sort_order,is_active,created_at,updated_at) VALUES(?,?,?,?,?,NOW(),NOW())")->execute([$cat,$q,$a,$sort,$active]);}
    flash('FAQ saved.','success');
   }
  }elseif($module==='withdrawals'&&in_array($action,['approve','reject'],true)){
   $id=(int)($_POST['id']??0);$utr=trim((string)($_POST['utr']??''));$reason=trim((string)($_POST['reason']??''));
   if($id<1)throw new RuntimeException('Invalid withdrawal request.');
   $pdo->beginTransaction();
   $q=$pdo->prepare("SELECT * FROM withdrawals WHERE id=? FOR UPDATE");$q->execute([$id]);$wd=$q->fetch();
   if(!$wd)throw new RuntimeException('Withdrawal not found.');
   if(!in_array($wd['status'],['pending','approved'],true))throw new RuntimeException('This withdrawal has already been processed.');
   if($action==='reject'){
    /* Return money to wallet */
    $q=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type=? FOR UPDATE");$q->execute([$wd['user_id'],$wd['wallet_type']]);$wallet=$q->fetch();
    if($wallet){$before=(float)$wallet['balance'];$after=round($before+(float)$wd['amount'],2);$pdo->prepare("UPDATE wallets SET balance=?,total_debited=GREATEST(0,total_debited-?),updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format((float)$wd['amount'],2,'.',''),$wallet['id']]);$txn='VG-TXN-'.strtoupper(bin2hex(random_bytes(5)));$pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,status,performed_by,created_at,updated_at) VALUES(?,?,?,?,'credit','refund',?,?,?,'withdrawal',?,'Withdrawal rejected - refunded','completed',?,NOW(),NOW())")->execute([$txn,$wd['user_id'],$wallet['id'],$wd['wallet_type'],number_format((float)$wd['amount'],2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$id,$u['id']]);}
    $pdo->prepare("UPDATE withdrawals SET status='rejected',rejection_reason=?,approved_by=?,approved_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$reason!==''?$reason:'Request rejected by admin',$u['id'],$id]);
    $pdo->commit();flash('Withdrawal rejected. Amount refunded to user wallet.','success');
   }else{
    if($utr==='')throw new RuntimeException('Enter the UTR/transaction reference number before approving.');
    $pdo->prepare("UPDATE withdrawals SET status='completed',utr_number=?,approved_by=?,approved_at=NOW(),completed_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$utr,$u['id'],$id]);
    $pdo->commit();flash('Withdrawal marked completed. UTR saved.','success');
   }
  }elseif($module==='payouts'&&$action==='process'){
   /* Manual ROI payout processing — admin clicks Process, wallets are credited */
   $ids=array_filter(array_map('intval',(array)($_POST['inv_ids']??[])));
   if(empty($ids))throw new RuntimeException('Select at least one investment to process.');
   $pdo->beginTransaction();$processed=0;$skipped=0;
   foreach($ids as $invId){
    $q=$pdo->prepare("SELECT i.*,u.name AS uname FROM investments i JOIN users u ON u.id=i.user_id WHERE i.id=? AND i.status='active' FOR UPDATE");$q->execute([$invId]);$inv=$q->fetch();
    if(!$inv){$skipped++;continue;}
    /* Calculate payout amount */
    $divs=['weekly'=>52,'monthly'=>12,'quarterly'=>4,'yearly'=>1,'on_maturity'=>1];$div=$divs[$inv['payout_frequency']]??12;
    $payAmt=round((float)$inv['amount']*(float)$inv['roi_percentage']/100/$div,2);
    if($payAmt<=0){$skipped++;continue;}
    /* Credit main wallet */
    $pdo->prepare("INSERT INTO wallets(user_id,wallet_type,balance,total_credited,currency,is_active,created_at,updated_at) VALUES(?,'main',0,0,'INR',1,NOW(),NOW()) ON DUPLICATE KEY UPDATE is_active=1")->execute([$inv['user_id']]);
    $wq=$pdo->prepare("SELECT id,balance FROM wallets WHERE user_id=? AND wallet_type='main' FOR UPDATE");$wq->execute([$inv['user_id']]);$wallet=$wq->fetch();
    if(!$wallet){$skipped++;continue;}
    $before=(float)$wallet['balance'];$after=round($before+$payAmt,2);
    $pdo->prepare("UPDATE wallets SET balance=?,total_credited=total_credited+?,updated_at=NOW() WHERE id=?")->execute([number_format($after,2,'.',''),number_format($payAmt,2,'.',''),$wallet['id']]);
    $txn='VG-TXN-'.strtoupper(bin2hex(random_bytes(5)));
    $description='ROI payout - '.$inv['investment_id'].' - '.ucfirst($inv['payout_frequency']);
    $pdo->prepare("INSERT INTO wallet_transactions(txn_id,user_id,wallet_id,wallet_type,type,category,amount,balance_before,balance_after,reference_type,reference_id,description,status,performed_by,created_at,updated_at) VALUES(?,?,?,'main','credit','roi_payout',?,?,?,'investment',?,?,'completed',?,NOW(),NOW())")->execute([$txn,$inv['user_id'],$wallet['id'],number_format($payAmt,2,'.',''),number_format($before,2,'.',''),number_format($after,2,'.',''),$invId,$description,$u['id']]);
    /* Record in investment_payouts */
    $pno=(int)($inv['payouts_count']??0)+1;
    $pdo->prepare("INSERT INTO investment_payouts(investment_id,user_id,payout_number,scheduled_date,amount,net_amount,status,paid_at,wallet_credited,created_at,updated_at) VALUES(?,?,?,CURDATE(),?,?,'paid',NOW(),1,NOW(),NOW())")->execute([$invId,$inv['user_id'],$pno,number_format($payAmt,2,'.',''),number_format($payAmt,2,'.','')]);;
    /* Update investment: increment payouts_count, total_earned, next_payout_date */
    $freqAdd=['weekly'=>'7 DAY','monthly'=>'1 MONTH','quarterly'=>'3 MONTH','yearly'=>'1 YEAR','on_maturity'=>'1 YEAR'];$addInt=$freqAdd[$inv['payout_frequency']]??'1 MONTH';
    $pdo->prepare("UPDATE investments SET total_earned=total_earned+?,payouts_count=payouts_count+1,next_payout_date=DATE_ADD(IFNULL(next_payout_date,CURDATE()),INTERVAL ".$addInt."),updated_at=NOW() WHERE id=?")->execute([number_format($payAmt,2,'.',''),$invId]);
    $processed++;
   }
   $pdo->commit();flash('Processed '.$processed.' payouts. '.$skipped.' skipped (already paid or inactive).','success');
  }elseif($module==='investments'&&in_array($action,['activate','cancel'],true)){
   $id=(int)($_POST['id']??0);
   $pdo->beginTransaction();
   $q=$pdo->prepare("SELECT * FROM investments WHERE id=? FOR UPDATE");$q->execute([$id]);$inv=$q->fetch();
   if(!$inv)throw new RuntimeException('Investment not found.');
   if($inv['status']!=='pending')throw new RuntimeException('Only pending investments can be reviewed.');
   if($action==='cancel'){
    $pdo->prepare("UPDATE investments SET status='cancelled',payment_status='failed',notes=?,updated_at=NOW() WHERE id=?")->execute([trim((string)($_POST['note']??''))?:'Cancelled by admin',$id]);
    $pdo->commit();flash('Investment request cancelled.','success');
   }else{
    wallet_debit((int)$inv['user_id'],'main',(float)$inv['amount'],'investment','Investment '.$inv['investment_id'],(int)$inv['id'],'investment',(int)$u['id']);
    $adds=['weekly'=>'7 DAY','monthly'=>'1 MONTH','quarterly'=>'3 MONTH','yearly'=>'1 YEAR'];
    $nextSql=isset($adds[$inv['payout_frequency']])?"DATE_ADD(CURDATE(),INTERVAL ".$adds[$inv['payout_frequency']].")":"DATE_ADD(CURDATE(),INTERVAL ".(int)$inv['duration_months']." MONTH)";
    $pdo->prepare("UPDATE investments SET status='active',payment_method='wallet',payment_status='confirmed',payment_confirmed_at=NOW(),approved_by=?,approved_at=NOW(),start_date=CURDATE(),maturity_date=DATE_ADD(CURDATE(),INTERVAL duration_months MONTH),next_payout_date=$nextSql,updated_at=NOW() WHERE id=?")->execute([$u['id'],$id]);
    $pdo->commit();flash('Investment activated.','success');
   }
  }elseif($module==='tickets'&&$action==='status_x'){
  }elseif($module==='settings'&&$action==='save_payment'){
   foreach(['company_account_name','company_account_number','company_ifsc','company_bank_name','company_upi','usdt_trc20','usdt_erc20','support_whatsapp','support_phone'] as $k){
    $v=trim((string)($_POST[$k]??''));
    $pdo->prepare("INSERT INTO settings(`group`,`key`,`value`,`type`,`label`,`updated_by`,`updated_at`) VALUES('payment',?,?,'text',?,?,NOW()) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),`updated_by`=VALUES(`updated_by`),`updated_at`=NOW()")->execute([$k,$v,ucwords(str_replace('_',' ',$k)),$u['id']]);
   }
   flash('Payment & support details saved. Customers see them immediately.','success');
  }elseif($module==='leads'&&$action==='lead_status'){
   $id=(int)($_POST['id']??0);$st=(string)($_POST['status']??'');if(!in_array($st,['new','contacted','converted','not_interested','invalid'],true))throw new RuntimeException('Invalid lead status.');
   $pdo->prepare("UPDATE leads SET status=?,updated_at=NOW() WHERE id=?")->execute([$st,$id]);flash('Lead updated.','success');
  }else throw new RuntimeException('This action is not available.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getMessage(),'error');}
 redirect('/admin/'.$module);
}
page_start('Admin - '.ucfirst($module));

if(admin_extra_view($module,$pdo,$u)){
}elseif($module==='dashboard'){
 $one=static function(string $sql,array $p=[])use($pdo){try{$q=$pdo->prepare($sql);$q->execute($p);return $q->fetchColumn();}catch(Throwable $e){return 0;}};
 $rows=static function(string $sql)use($pdo):array{try{return $pdo->query($sql)->fetchAll();}catch(Throwable $e){return [];}};
 $money=static function($n):string{$n=(float)$n;if($n>=10000000)return '₹'.rtrim(rtrim(number_format($n/10000000,2),'0'),'.').'Cr';if($n>=100000)return '₹'.rtrim(rtrim(number_format($n/100000,2),'0'),'.').'L';return '₹'.number_format($n,0);};
 $aum=(float)$one("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status='active'");
 $aumMonth=(float)$one("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status='active' AND start_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 $investors=(int)$one("SELECT COUNT(DISTINCT user_id) FROM investments WHERE status='active'");
 $newUsersMonth=(int)$one("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 $divs=['weekly'=>52,'monthly'=>12,'quarterly'=>4,'yearly'=>1,'on_maturity'=>1];$pendingPay=0.0;$dueCount=0;
 foreach($rows("SELECT amount,roi_percentage,payout_frequency,next_payout_date FROM investments WHERE status='active' AND next_payout_date IS NOT NULL AND next_payout_date<=LAST_DAY(CURDATE())") as $r){$pendingPay+=(float)$r['amount']*(float)$r['roi_percentage']/100/($divs[$r['payout_frequency']]??12);$dueCount++;}
 $depMonth=(float)$one("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='completed' AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 $depPrev=(float)$one("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='completed' AND created_at>=DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 1 MONTH),'%Y-%m-01') AND created_at<DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 $pctChange=$depPrev>0?round(($depMonth-$depPrev)/$depPrev*100):null;
 $kycPending=(int)$one("SELECT COUNT(*) FROM users WHERE kyc_status='submitted' AND deleted_at IS NULL");
 $depPending=(int)$one("SELECT COUNT(*) FROM deposits WHERE status IN ('pending','processing')");
 $wdPending=(int)$one("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','approved')");
 $invPending=(int)$one("SELECT COUNT(*) FROM investments WHERE status='pending'");
 $leadsNew=(int)$one("SELECT COUNT(*) FROM leads WHERE status='new'");
 $oldestWd=$one("SELECT MIN(created_at) FROM withdrawals WHERE status IN ('pending','approved')");
 $recentDep=$rows("SELECT d.id,d.amount,d.method,d.status,u.name FROM deposits d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 5");
 $recentUsers=$rows("SELECT name,mobile,city,kyc_status,status,created_at FROM users WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 6");
 $badgeFor=static function(string $s):string{$m=['approved'=>'green','completed'=>'green','active'=>'green','verified'=>'green','pending'=>'warn','processing'=>'warn','submitted'=>'blue','rejected'=>'red','failed'=>'red','suspended'=>'red','blocked'=>'red'];return '<span class="badge badge-'.($m[$s]??'muted').'">'.e(ucfirst($s)).'</span>';};
 $ago=static function(string $d):string{$t=strtotime($d);$days=(int)floor((time()-$t)/86400);return $days<=0?'Today':($days===1?'Yesterday':($days<7?$days.' days ago':date('d M Y',$t)));};
 echo '<div class="stat-row">';
 echo '<div class="stat-card gold-border"><div class="label">Total AUM <span class="ico">💰</span></div><div class="value gold">'.e($money($aum)).'</div><div class="change up">▲ +'.e($money($aumMonth)).' this month</div></div>';
 echo '<div class="stat-card"><div class="label">Active Investors <span class="ico">👥</span></div><div class="value">'.number_format($investors).'</div><div class="change up">▲ +'.(int)$newUsersMonth.' new sign-ups this month</div></div>';
 echo '<div class="stat-card"><div class="label">Pending Payouts <span class="ico">📤</span></div><div class="value" style="color:var(--warn)">'.e($money($pendingPay)).'</div><div class="change muted">Due by '.e(date('t M')).'</div></div>';
 echo '<div class="stat-card"><div class="label">This Month Deposits <span class="ico">📈</span></div><div class="value green">'.e($money($depMonth)).'</div><div class="change '.($pctChange!==null&&$pctChange<0?'down':'up').'">'.($pctChange===null?'Verified deposits this month':(($pctChange<0?'▼ ':'▲ +').$pctChange.'% vs last month')).'</div></div>';
 echo '</div>';
 echo '<div class="kpi-mini"><div class="kpi-m"><div class="n">'.$kycPending.'</div><div class="l">KYC Pending</div></div><div class="kpi-m"><div class="n">'.$depPending.'</div><div class="l">Deposits Pending</div></div><div class="kpi-m"><div class="n">'.$wdPending.'</div><div class="l">Withdrawals Pending</div></div></div>';
 echo '<div class="grid-3"><div class="panel"><div class="panel-head"><h3>Recent Deposits</h3><a class="view-all" href="/admin/deposits">View All →</a></div><div class="tbl-scroll"><table class="tbl"><thead><tr><th>Investor</th><th>Amount</th><th>Method</th><th>Status</th><th>Action</th></tr></thead><tbody>';
 foreach($recentDep as $d){$st=$d['status'];$btn=in_array($st,['pending','processing'],true)?'<a class="action-btn action-approve" href="/admin/deposits">Review</a>':'<a class="action-btn action-view" href="/admin/deposits">View</a>';echo '<tr><td><div class="user-cell"><div class="mini-av">'.e(strtoupper(mb_substr($d['name'],0,1))).'</div>'.e($d['name']).'</div></td><td>₹'.number_format((float)$d['amount']).'</td><td>'.e(strtoupper(str_replace('_',' ',$d['method']))).'</td><td>'.$badgeFor($st==='completed'?'approved':$st).'</td><td>'.$btn.'</td></tr>';}
 if(!$recentDep)echo '<tr><td colspan="5" style="text-align:center;color:var(--muted)">No deposits yet.</td></tr>';
 echo '</tbody></table></div></div><div style="display:flex;flex-direction:column;gap:1.25rem">';
 echo '<div class="panel"><div class="panel-head"><h3>Quick Actions</h3></div><div class="panel-body"><div class="quick-grid">';
 foreach([['kyc','✓','Review KYC ('.$kycPending.')'],['deposits','↓','Deposits ('.$depPending.')'],['homepage','✏','Edit Homepage'],['withdrawals','↑','Withdrawals ('.$wdPending.')'],['projects','▤','Add Project'],['leads','⌁','New Leads ('.$leadsNew.')']] as $qa)echo '<a class="quick-btn" href="/admin/'.$qa[0].'"><div class="qi">'.$qa[1].'</div> '.e($qa[2]).'</a>';
 echo '</div></div></div><div class="panel"><div class="panel-head"><h3>Alerts</h3></div><div class="panel-body"><div class="alert-list">';
 echo '<div class="alert-item"><div class="at">'.$kycPending.' KYC submission'.($kycPending===1?'':'s').' awaiting review<span>Investors cannot invest until approved</span></div></div>';
 echo '<div class="alert-item red"><div class="at">'.$wdPending.' withdrawal'.($wdPending===1?'':'s').' pending approval<span>'.($oldestWd?'Oldest: '.e($ago((string)$oldestWd)):'Nothing waiting').'</span></div></div>';
 echo '<div class="alert-item"><div class="at">'.$invPending.' investment request'.($invPending===1?'':'s').' to activate<span><a href="/admin/investments" style="color:var(--gold)">Open investments →</a></span></div></div>';
 echo '<div class="alert-item green"><div class="at">ROI payout due this month<span>'.e($money($pendingPay)).' across '.$dueCount.' investment'.($dueCount===1?'':'s').'</span></div></div>';
 echo '</div></div></div></div></div>';
 echo '<div class="panel" style="margin-bottom:1.25rem"><div class="panel-head"><h3>Recent Registrations</h3><a class="view-all" href="/admin/users">View All →</a></div><div class="tbl-scroll"><table class="tbl"><thead><tr><th>Name</th><th>Mobile</th><th>City</th><th>KYC</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead><tbody>';
 foreach($recentUsers as $r){echo '<tr><td><div class="user-cell"><div class="mini-av">'.e(strtoupper(mb_substr($r['name'],0,1))).'</div>'.e($r['name']).'</div></td><td>'.e($r['mobile']).'</td><td>'.e($r['city']??'—').'</td><td>'.$badgeFor((string)$r['kyc_status']).'</td><td>'.e($ago((string)$r['created_at'])).'</td><td>'.$badgeFor((string)$r['status']).'</td><td><a class="action-btn '.($r['kyc_status']==='submitted'?'action-approve':'action-view').'" href="/admin/'.($r['kyc_status']==='submitted'?'kyc':'users').'">'.($r['kyc_status']==='submitted'?'Approve KYC':'View').'</a></td></tr>';}
 if(!$recentUsers)echo '<tr><td colspan="7" style="text-align:center;color:var(--muted)">No users registered yet.</td></tr>';
 echo '</tbody></table></div></div>';
}elseif($module==='homepage'){
 /* Load current homepage & site settings */
 $hs=[];
 try{foreach($pdo->query("SELECT `key`,`value` FROM `settings` WHERE `group` IN ('homepage','site') LIMIT 500")->fetchAll() as $r)$hs[$r['key']]=$r['value'];}catch(Throwable $e){}
 $hv=static fn(string $k,string $d=''):string=>e((string)($hs[$k]??$d));
 echo '<section class="admin-welcome"><div><span class="admin-kicker">VANGUARD / HOMEPAGE</span><h1>Homepage content editor</h1><p>All changes appear live on the public homepage immediately after saving.</p></div></section>';
 echo '<form method="post" class="card admin-edit-card">'.csrf_field().'<input type="hidden" name="action" value="save_homepage">';
 echo '<div class="admin-panel-head"><div><h2>Hero section</h2><p>Top banner text &amp; tagline</p></div></div><div class="admin-form-grid">';
 foreach(['hero_badge'=>'Hero badge / chip text','hero_title_1'=>'Hero title line 1','hero_title_2'=>'Hero title line 2','hero_title_3'=>'Hero title line 3 (gold)'] as $k=>$lbl)echo '<label>'.e($lbl).'<input name="'.e($k).'" value="'.$hv($k).'" required></label>';
 echo '</div><label>Hero subtitle<textarea name="hero_subtitle" rows="2">'.$hv('hero_subtitle','Vanguard Group pools retail investment into government-backed infrastructure &amp; real estate across India — starting with Nagpur. Earn <strong>up to 18% per annum</strong>, paid monthly, with zero hidden charges.').'</textarea></label>';
 echo '<hr style="border-color:var(--line);margin:24px 0"><div class="admin-panel-head"><div><h2>Key messages</h2><p>The two featured taglines shown prominently on the homepage</p></div></div>';
 echo '<label style="border-left:3px solid var(--gold);padding-left:12px">Patience tagline heading<input name="tagline_patience" value="'.$hv('tagline_patience','Genuine Investment Takes Time.').'"></label>';
 echo '<label>Patience tagline paragraph 1<textarea name="tagline_patience_sub" rows="3">'.$hv('tagline_patience_sub','Real wealth is built on patience, not promises. We invest in solid, government-approved assets that grow steadily — not overnight schemes that vanish. The investors who win are the ones who stay invested. Your money is working in projects that will still matter 20 years from now.').'</textarea></label>';
 echo '<label>Patience tagline paragraph 2 (highlight)<textarea name="tagline_patience_sub2" rows="2">'.$hv('tagline_patience_sub2','Consistency beats timing. ₹5,000 invested every month in a 15% plan grows to ₹1 lakh+ in just 12 months — without any market risk.').'</textarea></label>';
 echo '<label style="margin-top:16px;border-left:3px solid var(--gold);padding-left:12px">City growth tagline heading<input name="tagline_city" value="'.$hv('tagline_city',"Your City Is Growing. Now It's Your Turn To Grow With It.").'"></label>';
 echo '<label>City growth paragraph<textarea name="tagline_city_sub" rows="3">'.$hv('tagline_city_sub','Nagpur is transforming into one of India\'s fastest-growing cities. MIHAN, Metro Phase 2, Samruddhi Corridor, Smart City Mission — ₹1 lakh crore+ in infrastructure is being invested right here. Every rupee you invest today grows with the city you call home.').'</textarea></label>';
 echo '<hr style="border-color:var(--line);margin:24px 0"><div class="admin-panel-head"><div><h2>KPI numbers strip</h2><p>The five stat numbers below the hero</p></div></div><div class="admin-form-grid">';
 foreach(['kpi_investors'=>'Active investors (e.g. 4,800+)','kpi_aum'=>'Assets managed (e.g. ₹84Cr+)','kpi_return'=>'Max return (e.g. 18%)','kpi_payout'=>'On-time payout (e.g. 99.8%)','kpi_years'=>'Track record (e.g. 5yr+)'] as $k=>$lbl)echo '<label>'.e($lbl).'<input name="'.e($k).'" value="'.$hv($k).'" required></label>';
 echo '</div>';
 echo '<hr style="border-color:var(--line);margin:24px 0"><div class="admin-panel-head"><div><h2>About section</h2></div></div><div class="admin-form-grid"><label>Section heading<input name="about_title" value="'.$hv('about_title','We Find. We Invest. You Earn.').'"></label><label>Sub-heading<input name="about_sub" value="'.$hv('about_sub','Not stocks. Not crypto. Real projects with real returns.').'"></label></div>';
 echo '<hr style="border-color:var(--line);margin:24px 0"><div class="admin-panel-head"><div><h2>CTA banner</h2><p>Bottom call-to-action section</p></div></div><div class="admin-form-grid"><label>CTA heading<input name="cta_title" value="'.$hv('cta_title','₹5,000 is All You Need to Start').'"></label><label>CTA sub-text<input name="cta_sub" value="'.$hv('cta_sub','Join 4,800+ investors already earning monthly passive income with Vanguard Group. Registration takes 2 minutes.').'"></label></div>';
 echo '<hr style="border-color:var(--line);margin:24px 0"><div class="admin-panel-head"><div><h2>Company / contact details</h2><p>Shown in footer and contact section</p></div></div><div class="admin-form-grid">';
 foreach(['company_name'=>'Company name','phone'=>'Phone number','whatsapp'=>'WhatsApp number (digits only, no +)','email'=>'Email address','address'=>'Office address','cin'=>'CIN number'] as $k=>$lbl)echo '<label>'.e($lbl).'<input name="'.e($k).'" value="'.$hv($k).'"></label>';
 echo '</div>';
 echo '<div style="margin-top:24px"><button class="btn primary" style="min-width:200px">💾 Save all homepage content</button> <a href="/" target="_blank" class="btn">↗ View homepage</a></div></form>';
}elseif($module==='users'){
 $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT id,name,email,mobile,city,state,status FROM users WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
 echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit user':'User management').'</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="save_user"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid">';
 foreach(['name'=>'Full name','email'=>'Email','mobile'=>'Mobile','city'=>'City','state'=>'State'] as $field=>$label)echo '<label>'.e($label).'<input name="'.e($field).'" value="'.e($edit[$field]??'').'" required></label>';
 echo '<label>Account status<select name="status">';foreach(['active','inactive','suspended','blocked'] as $st)echo '<option value="'.$st.'"'.(($edit['status']??'active')===$st?' selected':'').'>'.ucfirst($st).'</option>';echo '</select></label></div><button class="btn primary">Save user</button> '.($edit?'<a class="btn" href="/admin/users">Cancel</a>':'').'</form></div>';
 $rows=$pdo->query("SELECT id,name,email,mobile,city,kyc_status,status,crypto_wallet_address,crypto_wallet_type,created_at FROM users WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>All users</h2><div class="table-wrap"><table><tr><th>User</th><th>Mobile</th><th>City</th><th>KYC</th><th>Wallet linked</th><th>Status</th><th>Joined</th><th>Actions</th></tr>';
 foreach($rows as $r){$walletBadge=$r['crypto_wallet_address']?('<span style="color:#059669;font-weight:700" title="'.e($r['crypto_wallet_address']).'">🔗 '.e(ucfirst(str_replace('_',' ',$r['crypto_wallet_type']??''))).' '.mb_substr((string)$r['crypto_wallet_address'],0,8).'…</span>'):'<span style="color:#94a3b8">— None</span>';echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['mobile']).'</td><td>'.e($r['city']).'</td><td>'.e($r['kyc_status']).'</td><td>'.$walletBadge.'</td><td>'.e($r['status']).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td><a class="btn" href="/admin/users?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="status" value="'.($r['status']==='active'?'suspended':'active').'"><button class="btn" name="action" value="update_user_status">'.($r['status']==='active'?'Suspend':'Activate').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive this user?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete_user">Archive</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="8">No users.</td></tr>';echo '</table></div></div>';
}elseif($module==='kyc'){
 $rows=$pdo->query("SELECT d.id,d.user_id,d.document_type,d.original_name,d.status,d.rejection_reason,d.created_at,u.name,u.email FROM user_kyc_documents d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();echo '<div class="card"><h2>KYC document review</h2><div class="table-wrap"><table><tr><th>User</th><th>Document</th><th>File</th><th>Status</th><th>Decision</th></tr>';foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br>'.e($r['email']).'</td><td>'.e($r['document_type']).'</td><td>'.e($r['original_name']).' <a class="action-btn action-view" target="_blank" rel="noopener" href="/admin/kyc?file='.(int)$r['id'].'">View</a></td><td>'.e($r['status']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="text" name="reason" placeholder="Reason if rejecting"><button class="btn" name="action" value="approve">Approve</button> <button class="btn" name="action" value="reject">Reject</button></form></td></tr>';}echo '</table></div></div>';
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
echo '<details class="card admin-edit-card"><summary style="cursor:pointer;font-weight:700">＋ Add a video</summary><div style="padding-top:16px"><div class="admin-panel-head"><div><h2>'.($edit?'Edit video':'Add a video').'</h2><p>Upload an MP4/WebM directly from your phone or computer. No YouTube/Vimeo link is needed for uploaded videos.</p></div>'.($edit?'<a href="/admin/videos">Cancel edit</a>':'').'</div><form method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>Video title<input name="title" maxlength="400" value="'.$v('title').'" required></label><label>Slug<input name="slug" pattern="[a-z0-9-]+" value="'.$v('slug').'" placeholder="intro-to-vanguard" required></label><label>Video type<select name="video_type">';foreach(['youtube','vimeo','upload'] as $x)echo '<option value="'.$x.'"'.(($edit['video_type']??'upload')===$x?' selected':'').'>'.ucfirst($x).'</option>';echo '</select></label><label>Choose video from gallery<input type="file" name="video_file" accept="video/mp4,video/webm,.mp4,.webm"><small>Required for Upload type. Leave empty when editing to keep current file.</small></label><label>Video URL (YouTube/Vimeo only)<input type="url" name="video_url" value="'.$v('video_url').'" placeholder="Leave empty for gallery uploads"><small>Not required when Video type is Upload.</small></label><label>Video ID (optional if URL provided)<input name="video_id" value="'.$v('video_id').'"></label><label>Cover image (taken automatically from the video)<input type="hidden" name="thumb_data" id="thumbData"><img id="thumbPrev" alt="" src="'.$v('thumbnail_url').'" style="display:'.($edit&&!empty($edit['thumbnail_url'])?'block':'none').';max-height:130px;border-radius:8px;margin-top:6px"><small>Choose a video file and a frame is captured as its cover. You can still paste a custom image URL below.</small></label><label>Custom cover URL (optional)<input name="thumbnail_url" value="'.$v('thumbnail_url').'"></label><label>Category<select name="category_id"><option value="0">No category</option>';foreach($cats as $cat)echo '<option value="'.(int)$cat['id'].'"'.((int)($edit['category_id']??0)===(int)$cat['id']?' selected':'').'>'.e($cat['name']).'</option>';echo '</select></label><label>Duration in seconds<input type="number" min="0" name="duration_seconds" value="'.$v('duration_seconds','0').'"></label><label>Sort order<input type="number" min="0" name="sort_order" value="'.$v('sort_order','0').'"></label><label class="admin-check-label"><input type="checkbox" name="requires_kyc" value="1"'.(!empty($edit['requires_kyc'])?' checked':'').'> KYC approval required</label><label class="admin-check-label"><input type="checkbox" name="is_featured" value="1"'.(!empty($edit['is_featured'])?' checked':'').'> Featured video</label><label class="admin-check-label"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Visible to customers</label></div><label>Description<textarea name="description" rows="3">'.$v('description').'</textarea></label><button class="btn primary">'.($edit?'Save video':'Add video').'</button></form><script>(function(){var f=document.querySelector(\'input[name=video_file]\');if(!f)return;f.addEventListener(\'change\',function(){var file=f.files[0];if(!file)return;var v=document.createElement(\'video\');v.muted=true;v.playsInline=true;v.preload=\'metadata\';v.src=URL.createObjectURL(file);v.addEventListener(\'loadeddata\',function(){v.currentTime=Math.min(1.5,(v.duration||2)/3)});v.addEventListener(\'seeked\',function(){var c=document.createElement(\'canvas\');var w=Math.min(960,v.videoWidth||960);c.width=w;c.height=Math.round(w*(v.videoHeight||540)/(v.videoWidth||960));c.getContext(\'2d\').drawImage(v,0,0,c.width,c.height);var d=c.toDataURL(\'image/jpeg\',.82);document.getElementById(\'thumbData\').value=d;var p=document.getElementById(\'thumbPrev\');p.src=d;p.style.display=\'block\';URL.revokeObjectURL(v.src)},{once:true})})})();</script></div></details>';
 $vrows=$pdo->query("SELECT v.id,v.title,v.video_type,v.is_active,v.is_featured,v.requires_kyc,v.created_at,c.name cat FROM videos v LEFT JOIN video_categories c ON c.id=v.category_id WHERE v.deleted_at IS NULL ORDER BY v.id DESC LIMIT 200")->fetchAll();
 echo '<div class="card"><h2>All videos</h2><div class="table-wrap"><table><tr><th>Title</th><th>Category</th><th>Type</th><th>Featured</th><th>KYC</th><th>Visible</th><th>Actions</th></tr>';
 foreach($vrows as $r){echo '<tr><td>'.e($r['title']).'</td><td>'.e($r['cat']??'—').'</td><td>'.e($r['video_type']).'</td><td>'.($r['is_featured']?'★':'—').'</td><td>'.($r['requires_kyc']?'Yes':'No').'</td><td>'.($r['is_active']?'✓':'✗').'</td><td><a class="btn" href="/admin/videos?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive this video?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Archive</button></form></td></tr>';}
 if(!$vrows)echo '<tr><td colspan="7">No videos yet. Add the first one above.</td></tr>';
 echo '</table></div></div>';
}elseif($module==='tickets'){
 $rows=$pdo->query("SELECT t.id,t.ticket_id,t.subject,t.category,t.status,t.created_at,u.name,u.email,(SELECT message FROM support_ticket_replies r WHERE r.ticket_id=t.id ORDER BY r.id ASC LIMIT 1) AS first_msg FROM support_tickets t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Support tickets</h2><div class="table-wrap"><table><tr><th>Ticket</th><th>User</th><th>Subject</th><th>Category</th><th>Date</th><th>Status</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['ticket_id']).'</td><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td><strong>'.e($r['subject']).'</strong><br><small>'.e(mb_substr((string)$r['first_msg'],0,120)).'</small></td><td>'.e($r['category']).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><select name="status">';foreach(['open','in_progress','waiting_user','resolved','closed'] as $st)echo '<option value="'.$st.'"'.($r['status']===$st?' selected':'').'>'.ucfirst(str_replace('_',' ',$st)).'</option>';echo '</select><button class="btn" name="action" value="status">Update</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="6">No support tickets.</td></tr>';
 echo '</table></div></div>';
}elseif($module==='investments'){
 $rows=$pdo->query("SELECT i.id,i.investment_id,i.amount,i.roi_percentage,i.payout_frequency,i.duration_months,i.status,i.payment_status,i.created_at,i.start_date,p.name plan_name,u.name,u.email FROM investments i JOIN users u ON u.id=i.user_id LEFT JOIN investment_plans p ON p.id=i.plan_id ORDER BY FIELD(i.status,'pending','active') ,i.id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Investment requests</h2><p>Customers request an investment from their dashboard and fund their wallet by bank/UPI (approve their deposit under Deposits). <strong>Activate</strong> debits the investment amount from the investor&rsquo;s main wallet, starts the payout schedule.</p><div class="table-wrap"><table><tr><th>Reference</th><th>Investor</th><th>Plan</th><th>Amount</th><th>ROI</th><th>Payout</th><th>Term</th><th>Status</th><th>Decision</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['investment_id']).'<br><small>'.e(date('d M Y',strtotime($r['created_at']))).'</small></td><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['plan_name']??'—').'</td><td>₹'.number_format((float)$r['amount'],2).'</td><td>'.e($r['roi_percentage']).'%</td><td>'.e(ucfirst($r['payout_frequency'])).'</td><td>'.(int)$r['duration_months'].' mo</td><td>'.e(ucfirst($r['status'])).'</td><td>';
  if($r['status']==='pending')echo '<form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn primary" name="action" value="activate" onclick="return confirm(\'Confirm the payment was received and activate this investment?\')">Activate</button><button class="btn danger" name="action" value="cancel" onclick="return confirm(\'Cancel this request?\')">Cancel</button></form>';else echo '—';
  echo '</td></tr>';}
 if(!$rows)echo '<tr><td colspan="9">No investment requests yet.</td></tr>';
 echo '</table></div></div>';
}elseif($module==='settings'){
 $pv=static fn(string $k):string=>e(setting('payment',$k));
 echo '<div class="card admin-edit-card"><h2>Payment &amp; support details</h2><p>These are shown to customers on the Wallet → Add Money screen. Only enter accounts that belong to Vanguard.</p><form method="post">'.csrf_field().'<input type="hidden" name="action" value="save_payment"><div class="admin-form-grid">';
 foreach(['company_account_name'=>'Account holder name','company_bank_name'=>'Bank name','company_account_number'=>'Account number','company_ifsc'=>'IFSC code','company_upi'=>'UPI ID','usdt_trc20'=>'USDT (TRC20) address','usdt_erc20'=>'ETH / USDT (ERC20) address','support_whatsapp'=>'Support WhatsApp (digits, with country code)','support_phone'=>'Support phone (display)'] as $k=>$lbl)echo '<label>'.e($lbl).'<input name="'.e($k).'" value="'.$pv($k).'"></label>';
 echo '</div><button class="btn primary" style="margin-top:14px">Save details</button></form></div>';
 $rows=$pdo->query("SELECT `group`,`key`,label,type FROM settings ORDER BY `group`,`key` LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>All stored settings</h2><div class="table-wrap"><table><tr><th>group</th><th>key</th><th>label</th><th>type</th></tr>';foreach($rows as $r)echo '<tr><td>'.e($r['group']).'</td><td>'.e($r['key']).'</td><td>'.e($r['label']).'</td><td>'.e($r['type']).'</td></tr>';if(!$rows)echo '<tr><td colspan="4">No settings stored.</td></tr>';echo '</table></div></div>';
}elseif($module==='leads'){
 $rows=$pdo->query("SELECT id,name,email,mobile,city,type,message,plan_interest,status,created_at FROM leads ORDER BY id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Enquiries / leads</h2><div class="table-wrap"><table><tr><th>Name</th><th>Contact</th><th>City</th><th>Type</th><th>Message</th><th>Date</th><th>Status</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['name']).'</td><td>'.e($r['mobile']).'<br><small>'.e($r['email']??'').'</small></td><td>'.e($r['city']).'</td><td>'.e($r['type']).'</td><td>'.e(mb_substr((string)($r['message']??$r['plan_interest']??''),0,100)).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><select name="status">';foreach(['new','contacted','converted','not_interested','invalid'] as $st)echo '<option value="'.$st.'"'.($r['status']===$st?' selected':'').'>'.ucfirst(str_replace('_',' ',$st)).'</option>';echo '</select><button class="btn" name="action" value="lead_status">Save</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="7">No leads yet.</td></tr>';
 echo '</table></div></div>';
}elseif($module==='deposits'){
 $rows=$pdo->query("SELECT d.id,d.deposit_id,d.amount,d.method,d.utr_number,d.status,d.created_at,u.name,u.email FROM deposits d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();
 echo '<div class="card"><h2>Deposit requests</h2><p>Verify the payment in the receiving bank / UPI account before approving. Approval credits the user wallet once.</p><div class="table-wrap"><table><tr><th>User</th><th>Reference</th><th>Amount</th><th>Method</th><th>UTR</th><th>Status</th><th>Decision</th></tr>';
 foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['deposit_id']).'</td><td>₹'.number_format((float)$r['amount'],2).'</td><td>'.e($r['method']).'</td><td>'.e($r['utr_number']??'—').'</td><td>'.e($r['status']).'</td><td>';
 if(in_array($r['status'],['pending','processing'],true)){echo '<form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input name="note" placeholder="Optional admin note"><button class="btn primary" name="action" value="approve" onclick="return confirm(\'Verify payment and credit this wallet?\')">Approve & credit</button> <button class="btn" name="action" value="reject" onclick="return confirm(\'Reject this deposit request?\')">Reject</button></form>';}else{echo '—';}
 echo '</td></tr>';}
 if(!$rows)echo '<tr><td colspan="7">No deposit requests.</td></tr>';
 echo '</table></div></div>';
}else{
 if($module==='projects'){
  $editId=(int)($_GET['edit']??0);$edit=null;
  if($editId){$q=$pdo->prepare("SELECT * FROM featured_projects WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
  $v=static fn(string $k,string $d=''):string=>e($edit[$k]??$d);
  $ptypes=['sez'=>'SEZ','corridor'=>'Corridor','metro'=>'Metro','smart_city'=>'Smart City','industrial_park'=>'Industrial Park','infrastructure'=>'Infrastructure','housing'=>'Housing','agriculture'=>'Agriculture','township'=>'Township','it_park'=>'IT Park','other'=>'Other'];
  echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit project':'Add project').'</h2>';
  echo '<form method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">';
  echo '<div class="admin-form-grid">';
  echo '<label>Project name<input name="name" value="'.$v('name').'" required></label>';
  echo '<label>Slug (URL-safe)<input name="slug" pattern="[a-z0-9-]+" value="'.$v('slug').'" required></label>';
  echo '<label>City<input name="city" value="'.$v('city','Nagpur').'"></label>';
  echo '<label>Project type<select name="project_type">';foreach($ptypes as $k=>$lbl)echo '<option value="'.$k.'"'.(($edit['project_type']??'infrastructure')===$k?' selected':'').'>'.e($lbl).'</option>';echo '</select></label>';
  echo '<label>Expected ROI min (%)<input type="number" step=".01" name="expected_roi_min" value="'.$v('expected_roi_min','12').'"></label>';
  echo '<label>Expected ROI max (%)<input type="number" step=".01" name="expected_roi_max" value="'.$v('expected_roi_max','18').'"></label>';
  echo '<label>Status<select name="project_status">';foreach(['announced','approved','under_construction','completed','operational'] as $s)echo '<option'.(($edit['project_status']??'announced')===$s?' selected':'').'>'.e($s).'</option>';echo '</select></label>';
  echo '<label>Official link (URL)<input type="url" name="official_link" value="'.$v('official_link').'"></label>';
  echo '</div>';
  echo '<label>Description<textarea name="description" rows="4">'.$v('description').'</textarea></label>';
  echo '<div class="admin-form-grid" style="margin-top:14px">';
  if($edit&&!empty($edit['banner_image']))echo '<div><label>Current image</label><img src="'.e($edit['banner_image']).'" style="max-height:120px;border-radius:8px;margin-top:4px"></div>';
  echo '<label>Banner image (JPG/PNG/WebP · max 5 MB)<input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"><small>Upload from your device gallery or file manager.</small></label>';
  echo '<label class="admin-check-label"><input type="checkbox" name="is_featured" value="1"'.(!empty($edit['is_featured'])?' checked':'').'> Featured on homepage</label>';
  echo '<label class="admin-check-label"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Visible to public</label>';
  echo '</div>';
  echo '<button class="btn primary" style="margin-top:16px">'.($edit?'Save changes':'Add project').'</button> '.($edit?'<a class="btn" href="/admin/projects">Cancel</a>':'').'</form></div>';
  $rows=$pdo->query("SELECT id,name,city,project_type,project_status,is_featured,is_active,banner_image FROM featured_projects WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 200")->fetchAll();
  echo '<div class="card"><h2>All projects</h2><div class="table-wrap"><table><tr><th>Project</th><th>City</th><th>Type</th><th>Status</th><th>Featured</th><th>Visible</th><th>Actions</th></tr>';
  foreach($rows as $r){echo '<tr><td>'.e($r['name']).'</td><td>'.e($r['city']).'</td><td>'.e($r['project_type']).'</td><td>'.e($r['project_status']).'</td><td>'.($r['is_featured']?'★ Yes':'—').'</td><td>'.($r['is_active']?'✓':'✗').'</td><td><a class="btn" href="/admin/projects?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive project?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Archive</button></form></td></tr>';}
  if(!$rows)echo '<tr><td colspan="7">No projects. Add your first one above.</td></tr>';echo '</table></div></div>';
 }elseif($module==='testimonials'){
  $editId=(int)($_GET['edit']??0);$edit=null;
  if($editId){$q=$pdo->prepare("SELECT * FROM testimonials WHERE id=?");$q->execute([$editId]);$edit=$q->fetch();}
  $v=static fn(string $k,string $d=''):string=>e($edit[$k]??$d);
  echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit testimonial':'Add testimonial').'</h2>';
  echo '<form method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">';
  echo '<div class="admin-form-grid">';
  echo '<label>Investor name<input name="name" value="'.$v('name').'" required></label>';
  echo '<label>City<input name="city" value="'.$v('city','Nagpur').'"></label>';
  echo '<label>Designation / occupation<input name="designation" value="'.$v('designation').'"></label>';
  echo '<label>Rating (1–5)<input type="number" min="1" max="5" name="rating" value="'.$v('rating','5').'"></label>';
  echo '<label>Sort order<input type="number" name="sort_order" value="'.$v('sort_order','0').'"></label>';
  echo '</div>';
  echo '<label>Review / quote<textarea name="review" rows="4" required>'.$v('review').'</textarea></label>';
  echo '<div class="admin-form-grid" style="margin-top:14px">';
  if($edit&&!empty($edit['photo']))echo '<div><label>Current photo</label><img src="'.e($edit['photo']).'" style="max-height:80px;border-radius:50%;margin-top:4px"></div>';
  echo '<label>Photo (JPG/PNG · max 2 MB)<input type="file" name="photo" accept="image/jpeg,image/png,.jpg,.jpeg,.png"><small>Optional — investor avatar.</small></label>';
  echo '<label class="admin-check-label"><input type="checkbox" name="is_featured" value="1"'.(!empty($edit['is_featured'])?' checked':'').'> Featured</label>';
  echo '<label class="admin-check-label"><input type="checkbox" name="is_approved" value="1"'.(!isset($edit['is_approved'])||!empty($edit['is_approved'])?' checked':'').'> Approved / visible</label>';
  echo '</div>';
  echo '<button class="btn primary" style="margin-top:16px">'.($edit?'Save changes':'Add testimonial').'</button> '.($edit?'<a class="btn" href="/admin/testimonials">Cancel</a>':'').'</form></div>';
  $rows=$pdo->query("SELECT id,name,city,designation,rating,is_approved,is_featured FROM testimonials ORDER BY sort_order,id LIMIT 200")->fetchAll();
  echo '<div class="card"><h2>All testimonials</h2><div class="table-wrap"><table><tr><th>Name</th><th>City</th><th>Rating</th><th>Approved</th><th>Featured</th><th>Actions</th></tr>';
  foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['designation']).'</small></td><td>'.e($r['city']).'</td><td>'.str_repeat('★',(int)$r['rating']).'</td><td>'.($r['is_approved']?'✓ Yes':'✗ No').'</td><td>'.($r['is_featured']?'★':'—').'</td><td><a class="btn" href="/admin/testimonials?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">'.($r['is_approved']?'Unapprove':'Approve').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Delete this testimonial?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Delete</button></form></td></tr>';}
  if(!$rows)echo '<tr><td colspan="6">No testimonials yet.</td></tr>';echo '</table></div></div>';
 }elseif($module==='faqs'){
  $editId=(int)($_GET['edit']??0);$edit=null;
  if($editId){$q=$pdo->prepare("SELECT * FROM faqs WHERE id=?");$q->execute([$editId]);$edit=$q->fetch();}
  $v=static fn(string $k,string $d=''):string=>e($edit[$k]??$d);
  echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit FAQ':'Add FAQ').'</h2>';
  echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">';
  echo '<div class="admin-form-grid">';
  echo '<label>Category<input name="category" value="'.$v('category','general').'"></label>';
  echo '<label>Sort order<input type="number" name="sort_order" value="'.$v('sort_order','0').'"></label>';
  echo '</div>';
  echo '<label>Question<input name="question" value="'.$v('question').'" required style="margin-top:12px"></label>';
  echo '<label>Answer<textarea name="answer" rows="5" required>'.$v('answer').'</textarea></label>';
  echo '<label class="admin-check-label" style="margin-top:8px"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Active / visible</label>';
  echo '<button class="btn primary" style="margin-top:16px">'.($edit?'Save FAQ':'Add FAQ').'</button> '.($edit?'<a class="btn" href="/admin/faqs">Cancel</a>':'').'</form></div>';
  $rows=$pdo->query("SELECT id,category,question,is_active,sort_order FROM faqs ORDER BY sort_order,id LIMIT 200")->fetchAll();
  echo '<div class="card"><h2>All FAQs</h2><div class="table-wrap"><table><tr><th>Category</th><th>Question</th><th>Sort</th><th>Active</th><th>Actions</th></tr>';
  foreach($rows as $r){echo '<tr><td>'.e($r['category']).'</td><td>'.e(mb_substr($r['question'],0,70)).(mb_strlen($r['question'])>70?'…':'').'</td><td>'.e($r['sort_order']).'</td><td>'.($r['is_active']?'✓':'✗').'</td><td><a class="btn" href="/admin/faqs?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Delete FAQ?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Delete</button></form></td></tr>';}
  if(!$rows)echo '<tr><td colspan="5">No FAQs yet.</td></tr>';echo '</table></div></div>';
 }else{
  if($module==='withdrawals'){
  $rows=$pdo->query("SELECT w.id,w.withdrawal_id,w.amount,w.net_amount,w.wallet_type,w.type,w.status,w.utr_number,w.rejection_reason,w.created_at,u.name,u.email,b.account_number,b.bank_name,b.ifsc_code,b.account_holder_name FROM withdrawals w JOIN users u ON u.id=w.user_id JOIN user_bank_accounts b ON b.id=w.bank_account_id ORDER BY w.id DESC LIMIT 300")->fetchAll();
  echo '<div class="card"><h2>Withdrawal requests</h2><p>Approve only after transferring to the user\'s bank account. Enter the bank UTR before approving.</p><div class="table-wrap"><table><tr><th>User</th><th>Bank</th><th>Amount</th><th>Net (after TDS)</th><th>Wallet</th><th>Status</th><th>Action</th></tr>';
  foreach($rows as $r){echo '<tr><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['bank_name']).' ****'.mb_substr((string)$r['account_number'],-4).'<br><small>'.e($r['account_holder_name']).' · '.e($r['ifsc_code']).'</small></td><td>₹'.number_format((float)$r['amount'],2).'</td><td>₹'.number_format((float)$r['net_amount'],2).'</td><td>'.e($r['wallet_type']).'</td><td>'.e($r['status']).($r['utr_number']?'<br><small>UTR: '.e($r['utr_number']).'</small>':'').($r['rejection_reason']?'<br><small>'.e($r['rejection_reason']).'</small>':'').'</td><td>';
  if(in_array($r['status'],['pending','approved'],true)){echo '<form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input name="utr" placeholder="UTR / Ref No." required><button class="btn primary" name="action" value="approve" onclick="return confirm(\'Mark this withdrawal as completed?\')">Paid ✓</button> <input name="reason" placeholder="Reject reason"><button class="btn" name="action" value="reject">Reject</button></form>';}else{echo '—';}
  echo '</td></tr>';}
  if(!$rows)echo '<tr><td colspan="7">No withdrawal requests.</td></tr>';
  echo '</table></div></div>';
 }elseif($module==='payouts'){
  /* Show all active investments — admin selects and processes payouts */
  $due=$pdo->query("SELECT i.id,i.investment_id,i.amount,i.roi_percentage,i.payout_frequency,i.next_payout_date,i.total_earned,i.payouts_count,i.start_date,i.maturity_date,u.name,u.email FROM investments i JOIN users u ON u.id=i.user_id WHERE i.status='active' ORDER BY i.next_payout_date ASC,i.id ASC LIMIT 500")->fetchAll();
  $fmtP=static function(array $inv):string{$divs=['weekly'=>52,'monthly'=>12,'quarterly'=>4,'yearly'=>1,'on_maturity'=>1];$div=$divs[$inv['payout_frequency']]??12;return '₹'.number_format(round((float)$inv['amount']*(float)$inv['roi_percentage']/100/$div,2),2);};
  echo '<div class="card"><h2>ROI Payout Processing</h2>';
  echo '<p style="margin-bottom:12px;color:var(--muted)">Select investments to process now. The script calculates each payout amount, credits the user wallet, and records the transaction. <strong>No cron job needed — you run this whenever you want to pay out.</strong></p>';
  echo '<form method="post" id="payoutForm"><input type="hidden" name="action" value="process">'.csrf_field();
  echo '<div style="margin-bottom:12px;display:flex;gap:8px"><button type="button" class="btn" onclick="document.querySelectorAll(\'.payout-cb\').forEach(c=>c.checked=true)">Select all due today</button><button type="button" class="btn" onclick="document.querySelectorAll(\'.payout-cb\').forEach(c=>c.checked=false)">Deselect all</button><button class="btn primary" onclick="return confirm(\'Process selected payouts? Wallets will be credited immediately.\')">▶ Process selected payouts</button></div>';
  echo '<div class="table-wrap"><table><tr><th><input type="checkbox" onchange="document.querySelectorAll(\'.payout-cb\').forEach(c=>c.checked=this.checked)"></th><th>Investor</th><th>Investment</th><th>Amount</th><th>ROI</th><th>Frequency</th><th>Payout due</th><th>This payout</th><th>Total paid so far</th></tr>';
  foreach($due as $r){$isDue=$r['next_payout_date']&&$r['next_payout_date']<=date('Y-m-d');echo '<tr'.($isDue?' style="background:rgba(5,150,105,.04)"':'').'><td><input class="payout-cb" type="checkbox" name="inv_ids[]" value="'.(int)$r['id'].'"'.($isDue?' checked':'').'></td><td>'.e($r['name']).'<br><small>'.e($r['email']).'</small></td><td>'.e($r['investment_id']).'</td><td>₹'.number_format((float)$r['amount'],2).'</td><td>'.e($r['roi_percentage']).'%</td><td>'.e($r['payout_frequency']).'</td><td>'.($r['next_payout_date']?e($r['next_payout_date']):'<em>Not set</em>').($isDue?'  <strong style="color:#059669">● DUE</strong>':'').'</td><td><strong>'.$fmtP($r).'</strong></td><td>₹'.number_format((float)$r['total_earned'],2).' ('.(int)$r['payouts_count'].' payouts)</td></tr>';}
  if(!$due)echo '<tr><td colspan="9">No active investments yet.</td></tr>';
  echo '</table></div></form></div>';
 }else{
  $tables=['leads'=>['title'=>'Enquiries / leads','sql'=>"SELECT name,email,mobile,city,type,status,created_at FROM leads ORDER BY id DESC LIMIT 200"],'settings'=>['title'=>'Settings (read only)','sql'=>"SELECT `group`,`key`,label,type FROM settings ORDER BY `group`,`key` LIMIT 300"]];
  if(isset($tables[$module])){$spec=$tables[$module];$rows=$pdo->query($spec['sql'])->fetchAll();echo '<div class="card"><h2>'.e($spec['title']).'</h2><div class="table-wrap"><table>';if($rows){echo '<tr>';foreach(array_keys($rows[0]) as $h)echo '<th>'.e($h).'</th>';echo '</tr>';foreach($rows as $r){echo '<tr>';foreach($r as $v2)echo '<td>'.e($v2).'</td>';echo '</tr>';}}else echo '<tr><td>No records.</td></tr>';echo '</table></div></div>';}else echo '<div class="card">Unknown admin module.</div>';
 }
 }
}
page_end();
