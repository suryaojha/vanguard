<?php
declare(strict_types=1);
$u=require_login();$pdo=db();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  $pan=strtoupper(trim((string)($_POST['pan_number']??'')));
  $aadhaar=preg_replace('/\\D/','',(string)($_POST['aadhaar_number']??''));
  $dob=trim((string)($_POST['date_of_birth']??''));$gender=$_POST['gender']??'';
  $address=trim((string)($_POST['address']??''));$city=trim((string)($_POST['city']??''));$state=trim((string)($_POST['state']??''));$pin=trim((string)($_POST['pincode']??''));
  if(!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/',$pan))throw new RuntimeException('Enter a valid PAN number.');
  if($aadhaar!==''&&!preg_match('/^[0-9]{12}$/',$aadhaar))throw new RuntimeException('Aadhaar number must contain 12 digits.');
  if($dob!==''&&!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$dob))throw new RuntimeException('Enter a valid date of birth.');
  if($gender!==''&&!in_array($gender,['male','female','other'],true))throw new RuntimeException('Select a valid gender.');
  $pdo->beginTransaction();
  $pdo->prepare("UPDATE users SET pan_number=?,aadhaar_number=COALESCE(?,aadhaar_number),date_of_birth=COALESCE(?,date_of_birth),gender=COALESCE(?,gender),address=COALESCE(?,address),city=COALESCE(?,city),state=COALESCE(?,state),pincode=COALESCE(?,pincode),kyc_status=IF(kyc_status='approved','approved','submitted'),updated_at=NOW() WHERE id=?")
      ->execute([$pan,$aadhaar?:null,$dob?:null,$gender?:null,$address?:null,$city?:null,$state?:null,$pin?:null,$u['id']]);
  $dir=APP_ROOT.'/storage/kyc/'.(int)$u['id'];
  if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))throw new RuntimeException('Could not create secure document storage.');
  $allowed=['pan_card'=>'PAN card','aadhaar_front'=>'Aadhaar front','aadhaar_back'=>'Aadhaar back','bank_passbook'=>'Bank proof'];
  foreach($allowed as $field=>$label){
   if(empty($_FILES[$field])||($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
   $file=$_FILES[$field];
   if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Upload failed for '.$label.'.');
   if($file['size']>5*1024*1024)throw new RuntimeException($label.' must be 5 MB or smaller.');
   $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);
   $exts=['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'];
   if(!isset($exts[$mime]))throw new RuntimeException($label.' must be JPG, PNG or PDF.');
   $filename=$field.'-'.bin2hex(random_bytes(12)).'.'.$exts[$mime];
   if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename))throw new RuntimeException('Could not save '.$label.'.');
   $relative='storage/kyc/'.(int)$u['id'].'/'.$filename;
   $q=$pdo->prepare("SELECT id FROM user_kyc_documents WHERE user_id=? AND document_type=? ORDER BY id DESC LIMIT 1");$q->execute([$u['id'],$field]);$existing=$q->fetchColumn();
   if($existing)$pdo->prepare("UPDATE user_kyc_documents SET file_path=?,original_name=?,file_size=?,mime_type=?,status='pending',rejection_reason=NULL,verified_by=NULL,verified_at=NULL,updated_at=NOW() WHERE id=?")->execute([$relative,basename($file['name']),$file['size'],$mime,$existing]);
   else $pdo->prepare("INSERT INTO user_kyc_documents(user_id,document_type,file_path,original_name,file_size,mime_type,status,created_at,updated_at) VALUES(?,?,?,?,?,?,'pending',NOW(),NOW())")->execute([$u['id'],$field,$relative,basename($file['name']),$file['size'],$mime]);
  }
  $pdo->commit();flash('KYC submitted. Our team will review it within 24 hours.','success');redirect(back_url('/dashboard/kyc'));
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getMessage(),'error');redirect(back_url('/dashboard/kyc'));}
}
$q=$pdo->prepare("SELECT document_type,original_name,status,rejection_reason,created_at FROM user_kyc_documents WHERE user_id=? ORDER BY created_at DESC");$q->execute([$u['id']]);$docs=$q->fetchAll();
$u=current_user();page_start('KYC verification');
?>
<section class="card kyc-card">
 <div class="dash-eyebrow">ACCOUNT VERIFICATION</div><h1>Complete your KYC</h1>
 <p class="muted">Submit your identity and address details. Your information and documents will be reviewed by an administrator.</p>
 <div class="kyc-status-line"><strong>Current status</strong><span class="status-pill status-<?=e($u['kyc_status'])?>"><?=e(ucfirst($u['kyc_status']))?></span></div>
 <form method="post" enctype="multipart/form-data" class="kyc-form"><?=csrf_field()?>
  <h2>Personal information</h2>
  <div class="form-grid"><div><label>Full name (as per PAN)</label><input value="<?=e($u['name'])?>" disabled></div><div><label>PAN number *</label><input name="pan_number" value="<?=e($u['pan_number']??'')?>" maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" required placeholder="ABCDE1234F"></div><div><label>Aadhaar number (optional)</label><input name="aadhaar_number" value="<?=e($u['aadhaar_number']??'')?>" inputmode="numeric" maxlength="12" pattern="[0-9]{12}" placeholder="12-digit number"></div><div><label>Date of birth</label><input type="date" name="date_of_birth" value="<?=e($u['date_of_birth']??'')?>"></div><div><label>Gender</label><select name="gender"><option value="">Select</option><?php foreach(['male'=>'Male','female'=>'Female','other'=>'Other'] as $v=>$label):?><option value="<?=$v?>" <?=($u['gender']??'')===$v?'selected':''?>><?=$label?></option><?php endforeach;?></select></div></div>
  <h2>Address</h2>
  <label>Address</label><textarea name="address" rows="3"><?=e($u['address']??'')?></textarea>
  <div class="form-grid"><div><label>City</label><input name="city" value="<?=e($u['city']??'')?>"></div><div><label>State</label><input name="state" value="<?=e($u['state']??'')?>"></div><div><label>Pincode</label><input name="pincode" value="<?=e($u['pincode']??'')?>" maxlength="10"></div></div>
  <h2>Upload documents</h2><p class="muted small-note">Accepted formats: JPG, PNG or PDF. Maximum 5 MB each. Upload only your own documents.</p>
  <div class="form-grid"><?php foreach(['pan_card'=>'PAN card (required)','aadhaar_front'=>'Aadhaar front (optional)','aadhaar_back'=>'Aadhaar back (optional)','bank_passbook'=>'Bank passbook / cancelled cheque (optional)'] as $field=>$label):?><div class="upload-field"><label><?=e($label)?></label><input type="file" name="<?=e($field)?>" accept=".jpg,.jpeg,.png,.pdf"></div><?php endforeach;?></div>
  <button class="btn primary kyc-submit" type="submit">Submit KYC for review</button>
 </form>
</section>
<section class="card"><h2>Submitted documents</h2><div class="table-wrap"><table><tr><th>Document</th><th>File</th><th>Status</th><th>Submitted</th><th>Review note</th></tr><?php foreach($docs as $d):?><tr><td><?=e(ucwords(str_replace('_',' ',$d['document_type'])))?></td><td><?=e($d['original_name']??'Uploaded')?></td><td><span class="status-pill status-<?=e($d['status'])?>"><?=e(ucfirst($d['status']))?></span></td><td><?=e($d['created_at'])?></td><td><?=e($d['rejection_reason']??'—')?></td></tr><?php endforeach;?><?php if(!$docs):?><tr><td colspan="5">No documents uploaded yet.</td></tr><?php endif;?></table></div></section>
<?php page_end(); ?>
