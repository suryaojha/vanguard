<?php
declare(strict_types=1);
/* Extra admin modules: kyc (grouped), users (payout rules), plans (cover), posts, reports, notifications, cities, settings. */

function admin_settings_spec():array {
    return [
     'payment'=>['title'=>'Payment details & QR','group'=>'payment','fields'=>[
        'company_account_name'=>['Account holder name'],'company_bank_name'=>['Bank name'],'company_account_number'=>['Account number'],'company_ifsc'=>['IFSC code'],'company_upi'=>['UPI ID'],
        'payment_qr'=>['Payment QR code image (JPG/PNG/WebP)','file'],'usdt_trc20'=>['USDT (TRC20) address'],'usdt_erc20'=>['ETH / USDT (ERC20) address']]],
     'contact'=>['title'=>'Contact & social','group'=>'site','fields'=>[
        'company_name'=>['Company name'],'phone'=>['Phone number'],'whatsapp'=>['WhatsApp (digits with country code)'],'email'=>['Email address'],'address'=>['Office address'],
        'working_hours'=>['Working hours (e.g. Mon–Sat, 10am–7pm)'],'map_query'=>['Office map search (e.g. Dharampeth, Nagpur)'],
        'facebook'=>['Facebook URL'],'instagram'=>['Instagram URL'],'youtube'=>['YouTube URL'],'twitter'=>['X / Twitter URL'],'linkedin'=>['LinkedIn URL'],'telegram_link'=>['Telegram channel / group link']]],
     'smtp'=>['title'=>'SMTP email','group'=>'smtp','fields'=>[
        'smtp_host'=>['SMTP host (e.g. smtp.gmail.com)'],'smtp_port'=>['Port (587 for TLS, 465 for SSL)'],'smtp_encryption'=>['Encryption','select',['tls'=>'TLS (STARTTLS)','ssl'=>'SSL','none'=>'None']],
        'smtp_username'=>['Username'],'smtp_password'=>['Password / app password','password'],'smtp_from_email'=>['From email'],'smtp_from_name'=>['From name']]],
     'razorpay'=>['title'=>'Razorpay','group'=>'razorpay','fields'=>[
        'razorpay_enabled'=>['Online payments','select',['0'=>'Disabled','1'=>'Enabled']],'razorpay_key_id'=>['Key ID'],'razorpay_key_secret'=>['Key secret','password']]],
     'telegram'=>['title'=>'Telegram bot','group'=>'telegram','fields'=>[
        'telegram_bot_token'=>['Bot token (from @BotFather)','password'],'telegram_bot_username'=>['Bot username (auto-detected, optional)']]],
    ];
}
function ax_input(string $name,array $def,string $val):string {
    $label=e($def[0]);$type=$def[1]??'text';
    if($type==='select'){$o='';foreach($def[2] as $k=>$l)$o.='<option value="'.e((string)$k).'"'.((string)$k===$val?' selected':'').'>'.e($l).'</option>';return '<label>'.$label.'<select name="'.e($name).'">'.$o.'</select></label>';}
    if($type==='password')return '<label>'.$label.'<input type="password" name="'.e($name).'" value="" placeholder="'.($val!==''?'•••••••• (saved — leave blank to keep)':'Not set').'" autocomplete="new-password"></label>';
    if($type==='file')return '<label>'.$label.($val!==''?'<img src="'.e($val).'" alt="" style="display:block;max-height:140px;border-radius:10px;margin:.4rem 0;border:1px solid var(--border)">':'').'<input type="file" name="'.e($name).'" accept="image/jpeg,image/png,image/webp"></label>';
    return '<label>'.$label.'<input name="'.e($name).'" value="'.e($val).'"></label>';
}
function ax_upsert(PDO $pdo,string $group,string $key,string $value,int $by):void {
    $pdo->prepare("INSERT INTO settings(`group`,`key`,`value`,`type`,`label`,`updated_by`,`updated_at`) VALUES(?,?,?,'text',?,?,NOW()) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),`updated_by`=VALUES(`updated_by`),`updated_at`=NOW()")->execute([$group,$key,$value,ucwords(str_replace('_',' ',$key)),$by]);
}
function ax_slug(string $s):string { $s=strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/','-',$s),'-'));return $s!==''?$s:'item-'.bin2hex(random_bytes(3)); }

/* ───────────────────────── POST ───────────────────────── */
function admin_extra_post(string $module,string $action,PDO $pdo,array $u):bool {
    $uid=(int)$u['id'];
    /* ---- KYC (per user) ---- */
    if($module==='kyc'&&in_array($action,['approve_user','reject_user'],true)){
        $id=(int)($_POST['user_id']??0);$reason=trim((string)($_POST['reason']??''));
        if($id<1)throw new RuntimeException('Invalid user.');
        $pdo->beginTransaction();
        if($action==='approve_user'){
            $pdo->prepare("UPDATE user_kyc_documents SET status='verified',rejection_reason=NULL,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE user_id=?")->execute([$uid,$id]);
            $pdo->prepare("UPDATE users SET kyc_status='approved',kyc_approved_at=NOW(),kyc_approved_by=?,updated_at=NOW() WHERE id=?")->execute([$uid,$id]);
            $pdo->commit();notify_user($id,'KYC approved ✅','Your KYC has been approved. You can now invest and withdraw.');flash('KYC approved.','success');
        }else{
            if($reason==='')throw new RuntimeException('Enter a reason so the user knows what to fix.');
            $pdo->prepare("UPDATE user_kyc_documents SET status='rejected',rejection_reason=?,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE user_id=?")->execute([$reason,$uid,$id]);
            $pdo->prepare("UPDATE users SET kyc_status='rejected',updated_at=NOW() WHERE id=?")->execute([$id]);
            $pdo->commit();notify_user($id,'KYC needs attention','Your KYC was rejected: '.$reason.'. Please resubmit your documents.');flash('KYC rejected and the user was notified.','success');
        }
        return true;
    }
    /* ---- bank accounts ---- */
    if($module==='banks'&&in_array($action,['approve_bank','delete_bank'],true)){
        $id=(int)($_POST['id']??0);$q=$pdo->prepare("SELECT * FROM user_bank_accounts WHERE id=? AND deleted_at IS NULL");$q->execute([$id]);$b=$q->fetch();
        if(!$b)throw new RuntimeException('Bank account not found.');
        if($action==='approve_bank'){
            $pdo->prepare("UPDATE user_bank_accounts SET is_verified=1,verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$uid,$id]);
            notify_user((int)$b['user_id'],'Bank account approved ✅',($b['bank_name']??'Bank').' account ending '.substr((string)$b['account_number'],-4).' is approved for withdrawals.');flash('Bank account approved.','success');
        }else{
            $q=$pdo->prepare("SELECT COUNT(*) FROM withdrawals WHERE bank_account_id=? AND status IN ('pending','approved')");$q->execute([$id]);
            if((int)$q->fetchColumn()>0)throw new RuntimeException('This account has a pending withdrawal. Reject or complete it first.');
            $pdo->prepare("UPDATE user_bank_accounts SET deleted_at=NOW(),is_primary=0,updated_at=NOW() WHERE id=?")->execute([$id]);
            notify_user((int)$b['user_id'],'Bank account removed','Your bank account ending '.substr((string)$b['account_number'],-4).' was removed by an admin. Add a new one in Profile.');flash('Bank account deleted. The user can add a new one.','success');
        }
        return true;
    }
    /* ---- users: payout permissions ---- */
    if($module==='users'&&$action==='set_payouts'){
        $id=(int)($_POST['id']??0);$ok=array_values(array_intersect(['weekly','monthly','yearly'],(array)($_POST['payouts']??[])));
        if($id<1)throw new RuntimeException('Invalid user.');
        $pdo->prepare("UPDATE users SET allowed_payouts=?,updated_at=NOW() WHERE id=?")->execute([$ok?implode(',',$ok):null,$id]);
        flash($ok?'Payout options saved: '.implode(', ',$ok).'.':'Payout restriction cleared — user can choose any option.','success');
        return true;
    }
    /* ---- plans (with cover) ---- */
    if($module==='plans'&&$action==='save'){
        $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));
        if($slug==='')$slug=ax_slug($name);
        $type=(string)($_POST['plan_type']??'fixed_return');$roi=round((float)($_POST['roi_percentage']??0),1);$min=(float)($_POST['min_amount']??0);
        $max=($_POST['max_amount']??'')!==''?(float)$_POST['max_amount']:null;$dur=max(1,(int)($_POST['min_duration_months']??1));$freq=(string)($_POST['payout_frequency']??'monthly');
        $risk=(string)($_POST['risk_level']??'medium');$sort=(int)($_POST['sort_order']??0);$city=trim((string)($_POST['target_city']??''));$short=trim((string)($_POST['short_description']??''));$desc=trim((string)($_POST['description']??''));
        if($name===''||!preg_match('/^[a-z0-9-]+$/',$slug)||$roi<0||$min<=0||!in_array($type,['fixed_return','monthly_income','land_development','rental_income','lockin','flexible','government_project'],true)||!in_array($freq,['monthly','quarterly','yearly','on_maturity','weekly'],true)||!in_array($risk,['low','medium','high'],true))throw new RuntimeException('Check the plan fields.');
        $cover=save_upload('banner_image','plans',['jpg','jpeg','png','webp'],5,'plan');
        $feat=isset($_POST['is_featured'])?1:0;$act=isset($_POST['is_active'])?1:0;
        if($id){
            $pdo->prepare("UPDATE investment_plans SET name=?,slug=?,plan_type=?,roi_percentage=?,min_amount=?,max_amount=?,min_duration_months=?,payout_frequency=?,risk_level=?,target_city=?,short_description=?,description=?,sort_order=?,is_featured=?,is_active=?,updated_by=?,updated_at=NOW() WHERE id=?")->execute([$name,$slug,$type,$roi,$min,$max,$dur,$freq,$risk,$city?:null,$short?:null,$desc?:null,$sort,$feat,$act,$uid,$id]);
            if($cover)$pdo->prepare("UPDATE investment_plans SET banner_image=? WHERE id=?")->execute([$cover,$id]);
        }else{
            $pdo->prepare("INSERT INTO investment_plans(name,slug,plan_type,roi_percentage,min_amount,max_amount,min_duration_months,payout_frequency,risk_level,target_city,short_description,description,banner_image,sort_order,is_featured,is_active,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())")->execute([$name,$slug,$type,$roi,$min,$max,$dur,$freq,$risk,$city?:null,$short?:null,$desc?:null,$cover,$sort,$feat,$act,$uid,$uid]);
        }
        flash('Plan saved. It is live on the homepage and in customer dashboards.','success');return true;
    }
    /* ---- posts (blogs table) ---- */
    if($module==='posts'){
        if($action==='save'){
            $id=(int)($_POST['id']??0);$title=trim((string)($_POST['title']??''));$slug=ax_slug((string)($_POST['slug']??'')!==''?(string)$_POST['slug']:$title);
            $type=in_array($_POST['type']??'',['blog','news','announcement'],true)?$_POST['type']:'blog';$excerpt=trim((string)($_POST['excerpt']??''));$content=trim((string)($_POST['content']??''));$pub=isset($_POST['is_published'])?1:0;
            if($title===''||$content==='')throw new RuntimeException('Title and content are required.');
            $img=save_upload('featured_image','posts',['jpg','jpeg','png','webp'],5,'post');
            if($id){
                $pdo->prepare("UPDATE blogs SET title=?,slug=?,type=?,excerpt=?,content=?,is_published=?,published_at=IF(?=1,COALESCE(published_at,NOW()),published_at),updated_at=NOW() WHERE id=?")->execute([$title,$slug,$type,$excerpt?:null,$content,$pub,$pub,$id]);
                if($img)$pdo->prepare("UPDATE blogs SET featured_image=? WHERE id=?")->execute([$img,$id]);
            }else{
                $pdo->prepare("INSERT INTO blogs(title,slug,type,excerpt,content,featured_image,author_id,is_published,published_at,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,IF(?=1,NOW(),NULL),NOW(),NOW())")->execute([$title,$slug,$type,$excerpt?:null,$content,$img,$uid,$pub,$pub]);
            }
            flash('Post saved.','success');return true;
        }
        if($action==='toggle'){$pdo->prepare("UPDATE blogs SET is_published=IF(is_published=1,0,1),published_at=COALESCE(published_at,NOW()) WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('Post visibility updated.','success');return true;}
        if($action==='delete'){$pdo->prepare("DELETE FROM blogs WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('Post deleted.','success');return true;}
    }
    /* ---- reports ---- */
    if($module==='reports'){
        if($action==='save'){
            $id=(int)($_POST['id']??0);$title=trim((string)($_POST['title']??''));$desc=trim((string)($_POST['description']??''));$date=trim((string)($_POST['report_date']??''));$link=trim((string)($_POST['file_link']??''));
            if($title==='')throw new RuntimeException('Report title is required.');
            $file=save_upload('report_file','reports',['pdf','jpg','jpeg','png','xlsx','docx'],20,'report');
            if(!$file&&$link!==''){if(!filter_var($link,FILTER_VALIDATE_URL))throw new RuntimeException('Enter a valid report link.');$file=$link;}
            $pub=isset($_POST['is_published'])?1:0;
            if($id){$pdo->prepare("UPDATE reports SET title=?,description=?,report_date=?,is_published=?,updated_at=NOW() WHERE id=?")->execute([$title,$desc?:null,$date?:null,$pub,$id]);if($file)$pdo->prepare("UPDATE reports SET file_url=? WHERE id=?")->execute([$file,$id]);}
            else{if(!$file)throw new RuntimeException('Upload a file or paste a link.');$pdo->prepare("INSERT INTO reports(title,description,file_url,report_date,is_published,created_at,updated_at) VALUES(?,?,?,?,?,NOW(),NOW())")->execute([$title,$desc?:null,$file,$date?:null,$pub]);}
            flash('Report saved.','success');return true;
        }
        if($action==='toggle'){$pdo->prepare("UPDATE reports SET is_published=IF(is_published=1,0,1) WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('Report visibility updated.','success');return true;}
        if($action==='delete'){$pdo->prepare("DELETE FROM reports WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('Report deleted.','success');return true;}
    }
    /* ---- broadcast notification ---- */
    if($module==='notifications'&&$action==='send'){
        $title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));
        if($title===''||$body==='')throw new RuntimeException('Enter a title and message.');
        $st=$pdo->prepare("INSERT INTO notifications(user_id,type,title,body,channel,sent_at,created_at) SELECT id,'broadcast',?,?,'in_app',NOW(),NOW() FROM users WHERE status='active' AND deleted_at IS NULL");$st->execute([$title,$body]);$n=$st->rowCount();
        $tg=0;$mail=0;
        if(isset($_POST['via_telegram'])){foreach($pdo->query("SELECT telegram_chat_id FROM users WHERE status='active' AND deleted_at IS NULL AND telegram_chat_id IS NOT NULL AND telegram_chat_id<>'' LIMIT 500")->fetchAll() as $r)if(telegram_send((string)$r['telegram_chat_id'],$title."\n".$body))$tg++;}
        if(isset($_POST['via_email'])){foreach($pdo->query("SELECT email FROM users WHERE status='active' AND deleted_at IS NULL LIMIT 150")->fetchAll() as $r){[$ok]=send_mail((string)$r['email'],$title,'<div style="font-family:Arial,sans-serif"><h2>'.e($title).'</h2><p>'.nl2br(e($body)).'</p><p style="color:#888">— Vanguard Group</p></div>');if($ok)$mail++;}}
        flash('Notification pushed to '.$n.' users'.(isset($_POST['via_telegram'])?', '.$tg.' on Telegram':'').(isset($_POST['via_email'])?', '.$mail.' by email':'').'.','success');return true;
    }
    /* ---- cities ---- */
    if($module==='cities'){
        if($action==='save'){
            $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));if($name==='')throw new RuntimeException('City name is required.');
            $vals=[$name,trim((string)($_POST['state']??'Maharashtra')),trim((string)($_POST['map_query']??''))?:null,isset($_POST['is_primary'])?1:0,isset($_POST['is_active'])?1:0,(int)($_POST['sort_order']??0)];
            if($vals[3])$pdo->exec("UPDATE cities SET is_primary=0");
            if($id){$vals[]=$id;$pdo->prepare("UPDATE cities SET name=?,state=?,map_query=?,is_primary=?,is_active=?,sort_order=? WHERE id=?")->execute($vals);}
            else $pdo->prepare("INSERT INTO cities(name,state,map_query,is_primary,is_active,sort_order,created_at) VALUES(?,?,?,?,?,?,NOW())")->execute($vals);
            flash('City saved.','success');return true;
        }
        if($action==='delete'){$pdo->prepare("DELETE FROM cities WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('City removed.','success');return true;}
    }
    /* ---- settings ---- */
    if($module==='settings'){
        $spec=admin_settings_spec();
        if($action==='save_group'){
            $g=(string)($_POST['spec']??'');if(!isset($spec[$g]))throw new RuntimeException('Unknown settings group.');
            foreach($spec[$g]['fields'] as $k=>$def){
                $type=$def[1]??'text';
                if($type==='file'){$f=save_upload($k,'settings',['jpg','jpeg','png','webp'],5,'qr');if($f)ax_upsert($pdo,$spec[$g]['group'],$k,$f,$uid);if(!empty($_POST['remove_'.$k]))ax_upsert($pdo,$spec[$g]['group'],$k,'',$uid);continue;}
                $v=trim((string)($_POST[$k]??''));
                if($type==='password'&&$v==='')continue;
                ax_upsert($pdo,$spec[$g]['group'],$k,$v,$uid);
            }
            flash($spec[$g]['title'].' saved.','success');return true;
        }
        if($action==='test_mail'){[$ok,$m]=send_mail((string)$u['email'],'Vanguard SMTP test','<p>Your SMTP settings work. 🎉</p>');flash($m,$ok?'success':'error');return true;}
        if($action==='test_telegram'){$c=trim((string)($_POST['chat_id']??''));$ok=telegram_send($c,'Vanguard bot test ✅');flash($ok?'Telegram test message sent.':'Telegram send failed — check bot token and chat ID.',$ok?'success':'error');return true;}
        if($action==='save_rules'){
            $pdo->prepare("UPDATE withdrawal_settings SET is_enabled=?,min_amount=?,max_amount_per_day=?,tds_percentage=? ORDER BY id LIMIT 1")->execute([isset($_POST['is_enabled'])?1:0,(float)$_POST['min_amount'],(float)$_POST['max_amount_per_day'],(float)$_POST['tds_percentage']]);
            $pdo->prepare("UPDATE referral_level_configs SET commission_percentage=?,min_investment_amount=?,is_active=? WHERE level=1")->execute([(float)$_POST['ref_commission'],(float)$_POST['ref_min'],isset($_POST['ref_active'])?1:0]);
            ax_upsert($pdo,'referral','referral_first_deposit_only',isset($_POST['ref_first'])?'1':'0',$uid);flash('Withdrawal & referral rules saved.','success');return true;
        }
        if($action==='save_all'){foreach((array)($_POST['s']??[]) as $sid=>$val)$pdo->prepare("UPDATE settings SET `value`=?,updated_by=?,updated_at=NOW() WHERE id=?")->execute([trim((string)$val),$uid,(int)$sid]);flash('All settings updated.','success');return true;}
        if($action==='add_setting'){$g=trim((string)($_POST['g']??''));$k=trim((string)($_POST['k']??''));if($g===''||!preg_match('/^[a-z0-9_]+$/',$k))throw new RuntimeException('Group and a key (a-z, 0-9, _) are required.');ax_upsert($pdo,$g,$k,trim((string)($_POST['v']??'')),$uid);flash('Setting added.','success');return true;}
        if($action==='delete_setting'){$pdo->prepare("DELETE FROM settings WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('Setting deleted.','success');return true;}
    }
    return false;
}

/* ───────────────────────── VIEWS ───────────────────────── */
function admin_extra_view(string $module,PDO $pdo,array $u):bool {
    $badge=static function(string $s):string{$m=['approved'=>'green','verified'=>'green','active'=>'green','submitted'=>'blue','pending'=>'warn','rejected'=>'red','suspended'=>'red','blocked'=>'red'];return '<span class="badge badge-'.($m[$s]??'muted').'">'.e(ucfirst($s)).'</span>';};
    $csrf=csrf_field();

    /* ---- KYC ---- */
    if($module==='kyc'){
        $users=$pdo->query("SELECT u.id,u.name,u.email,u.mobile,u.pan_number,u.aadhaar_number,u.kyc_status FROM users u WHERE EXISTS(SELECT 1 FROM user_kyc_documents d WHERE d.user_id=u.id) ORDER BY FIELD(u.kyc_status,'submitted','pending','rejected','approved'),u.id DESC LIMIT 200")->fetchAll();
        $docs=[];foreach($pdo->query("SELECT id,user_id,document_type,original_name,mime_type,status,rejection_reason FROM user_kyc_documents")->fetchAll() as $d)$docs[$d['user_id']][$d['document_type']]=$d;
        echo '<div class="card"><h2>KYC review</h2><p>One row per investor — all submitted documents side by side. Click an image to open it full-size.</p><div class="table-wrap"><table><tr><th>Investor</th><th>PAN / Aadhaar</th><th>PAN card</th><th>Aadhaar front</th><th>Aadhaar back</th><th>Status</th><th>Decision</th></tr>';
        foreach($users as $r){
            echo '<tr><td><strong>'.e($r['name']).'</strong><br><small>'.e($r['email']).'<br>'.e($r['mobile']).'</small></td><td>'.e($r['pan_number']?:'—').'<br><small>'.e($r['aadhaar_number']?:'—').'</small></td>';
            foreach(['pan_card','aadhaar_front','aadhaar_back'] as $t){
                $d=$docs[$r['id']][$t]??null;
                if(!$d){echo '<td><small style="color:var(--muted)">Not uploaded</small></td>';continue;}
                $href='/admin/kyc?file='.(int)$d['id'];
                echo '<td>'.(str_starts_with((string)$d['mime_type'],'image/')?'<a href="'.$href.'" target="_blank" rel="noopener"><img src="'.$href.'" alt="'.e($t).'" loading="lazy" style="width:120px;height:84px;object-fit:cover;border-radius:8px;border:1px solid var(--border);display:block"></a>':'<a class="action-btn action-view" href="'.$href.'" target="_blank" rel="noopener">Open PDF</a>').'<small>'.$badge((string)$d['status']).'</small></td>';
            }
            echo '<td>'.$badge((string)$r['kyc_status']).'</td><td style="min-width:210px"><form method="post">'.$csrf.'<input type="hidden" name="user_id" value="'.(int)$r['id'].'"><input name="reason" placeholder="Reason (if rejecting)"><button class="btn primary" name="action" value="approve_user" onclick="return confirm(\'Approve this investor\\\'s KYC?\')">Approve</button><button class="btn danger" name="action" value="reject_user">Reject</button></form></td></tr>';
        }
        if(!$users)echo '<tr><td colspan="7">No KYC submissions yet.</td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- USERS ---- */
    if($module==='users'){
        $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT id,name,email,mobile,city,state,status FROM users WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
        if($edit){
            echo '<div class="card admin-edit-card"><h2>Edit user</h2><form method="post">'.$csrf.'<input type="hidden" name="action" value="save_user"><input type="hidden" name="id" value="'.(int)$edit['id'].'"><div class="admin-form-grid">';
            foreach(['name'=>'Full name','email'=>'Email','mobile'=>'Mobile','city'=>'City','state'=>'State'] as $f=>$l)echo '<label>'.e($l).'<input name="'.e($f).'" value="'.e($edit[$f]??'').'" required></label>';
            echo '<label>Account status<select name="status">';foreach(['active','inactive','suspended','blocked'] as $st)echo '<option value="'.$st.'"'.($edit['status']===$st?' selected':'').'>'.ucfirst($st).'</option>';
            echo '</select></label></div><button class="btn primary">Save user</button> <a class="btn" href="/admin/users">Cancel</a></form></div>';
        }
        $s=trim((string)($_GET['q']??''));$where="u.deleted_at IS NULL";$par=[];if($s!==''){$where.=" AND (u.name LIKE ? OR u.email LIKE ? OR u.mobile LIKE ?)";$par=["%$s%","%$s%","%$s%"];}
        $q=$pdo->prepare("SELECT u.id,u.name,u.email,u.mobile,u.city,u.kyc_status,u.status,u.allowed_payouts,u.crypto_wallet_address,u.telegram_chat_id,u.created_at,COALESCE((SELECT SUM(amount) FROM investments i WHERE i.user_id=u.id AND i.status='active'),0) invested FROM users u WHERE $where ORDER BY u.id DESC LIMIT 300");$q->execute($par);$rows=$q->fetchAll();
        echo '<div class="panel"><div class="panel-head"><h3>All investors ('.count($rows).')</h3><form method="get" style="display:flex;gap:.5rem"><input name="q" value="'.e($s).'" placeholder="Search name / email / mobile" style="min-width:220px"><button class="btn">Search</button></form></div><div class="tbl-scroll"><table class="tbl"><thead><tr><th>Investor</th><th>Invested</th><th>KYC</th><th>Payout options (interest only)</th><th>Links</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead><tbody>';
        foreach($rows as $r){
            $al=$r['allowed_payouts']?explode(',',$r['allowed_payouts']):[];
            $cb='';foreach(['weekly'=>'Weekly','monthly'=>'Monthly','yearly'=>'Yearly'] as $k=>$l)$cb.='<label class="admin-check-label" style="padding:.1rem .4rem .1rem 0;display:inline-flex!important"><input type="checkbox" name="payouts[]" value="'.$k.'"'.(in_array($k,$al,true)?' checked':'').'> '.$l.'</label>';
            echo '<tr><td><div class="user-cell"><div class="mini-av">'.e(strtoupper(mb_substr($r['name'],0,1))).'</div><div><div style="font-weight:700">'.e($r['name']).'</div><div style="font-size:.68rem;color:var(--muted)">'.e($r['email']).' · '.e($r['mobile']).'</div></div></div></td><td>₹'.number_format((float)$r['invested']).'</td><td>'.$badge((string)$r['kyc_status']).'</td>';
            echo '<td><form method="post">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'">'.$cb.'<button class="btn" name="action" value="set_payouts">Save</button></form>'.(!$al?'<small>Any option allowed</small>':'').'</td>';
            echo '<td>'.($r['crypto_wallet_address']?'<span title="'.e($r['crypto_wallet_address']).'">🔗 Wallet</span> ':'').($r['telegram_chat_id']?'✈ Telegram':'').(!$r['crypto_wallet_address']&&!$r['telegram_chat_id']?'—':'').'</td><td>'.$badge((string)$r['status']).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td>';
            echo '<td style="white-space:nowrap"><a class="btn" href="/admin/users?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="status" value="'.($r['status']==='active'?'suspended':'active').'"><button class="btn" name="action" value="update_user_status">'.($r['status']==='active'?'Suspend':'Activate').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive this user?\')">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete_user">Archive</button></form></td></tr>';
        }
        if(!$rows)echo '<tr><td colspan="8">No users found.</td></tr>';
        echo '</tbody></table></div></div>';return true;
    }

    /* ---- BANK ACCOUNTS ---- */
    if($module==='banks'){
        $rows=$pdo->query("SELECT b.*,u.name uname,u.email FROM user_bank_accounts b JOIN users u ON u.id=b.user_id WHERE b.deleted_at IS NULL AND b.account_number IS NOT NULL ORDER BY b.is_verified ASC,b.id DESC LIMIT 300")->fetchAll();
        echo '<div class="card"><h2>User bank accounts</h2><p>Users cannot edit or delete a saved account. New accounts stay <strong>pending</strong> until you approve them; withdrawals go only to approved accounts. You can delete any account here (history is kept).</p><div class="table-wrap"><table><tr><th>User</th><th>Account holder</th><th>Bank</th><th>Account no.</th><th>IFSC</th><th>Added</th><th>Status</th><th>Actions</th></tr>';
        foreach($rows as $r){$match=preg_replace('/\s+/',' ',strtolower(trim((string)$r['account_holder_name'])))===preg_replace('/\s+/',' ',strtolower(trim((string)$r['uname'])));
            echo '<tr><td><strong>'.e($r['uname']).'</strong><br><small>'.e($r['email']).'</small></td><td>'.e($r['account_holder_name']).($match?' <span class="badge badge-green">name matches</span>':' <span class="badge badge-red">name differs</span>').'</td><td>'.e($r['bank_name']).'</td><td>'.e($r['account_number']).'</td><td>'.e($r['ifsc_code']).'</td><td>'.e(date('d M Y',strtotime($r['created_at']))).'</td><td>'.($r['is_verified']?'<span class="badge badge-green">Approved</span>':'<span class="badge badge-warn">Pending</span>').'</td><td style="white-space:nowrap"><form method="post" class="admin-inline-form">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'">'.(!$r['is_verified']?'<button class="btn primary" name="action" value="approve_bank">Approve</button> ':'').'<button class="btn danger" name="action" value="delete_bank" onclick="return confirm(\'Delete this bank account?\')">Delete</button></form></td></tr>';}
        if(!$rows)echo '<tr><td colspan="8">No bank accounts yet.</td></tr>';
        echo '</table></div></div>';return true;
    }
    /* ---- PLANS ---- */
    if($module==='plans'){
        $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM investment_plans WHERE id=? AND deleted_at IS NULL");$q->execute([$editId]);$edit=$q->fetch();}
        $v=static fn($k,$d='')=>e($edit[$k]??$d);
        $sel=static function(string $name,array $opts,string $cur):string{$o='';foreach($opts as $k=>$l)$o.='<option value="'.e((string)$k).'"'.((string)$k===$cur?' selected':'').'>'.e($l).'</option>';return '<select name="'.$name.'">'.$o.'</select>';};
        echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit plan':'Create plan').'</h2><p>Everything here appears on the homepage and in customer dashboards — nothing is hard-coded. ROI is stored with one decimal.</p><form method="post" enctype="multipart/form-data">'.$csrf.'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid">';
        echo '<label>Name<input name="name" value="'.$v('name').'" required></label><label>Slug (auto if empty)<input name="slug" pattern="[a-z0-9-]*" value="'.$v('slug').'"></label>';
        echo '<label>Plan type'.$sel('plan_type',['fixed_return'=>'Fixed return','monthly_income'=>'Monthly income','land_development'=>'Land development','rental_income'=>'Rental income','lockin'=>'Lock-in','flexible'=>'Flexible','government_project'=>'Government project'],(string)($edit['plan_type']??'fixed_return')).'</label>';
        echo '<label>Annual ROI % (one decimal)<input type="number" step="0.1" min="0" name="roi_percentage" value="'.e(pct1($edit['roi_percentage']??12)).'" required></label>';
        echo '<label>Minimum amount (₹)<input type="number" step="1" min="1" name="min_amount" value="'.$v('min_amount','5000').'" required></label><label>Maximum amount (₹, optional)<input type="number" step="1" name="max_amount" value="'.$v('max_amount').'"></label>';
        echo '<label>Duration (months)<input type="number" min="1" name="min_duration_months" value="'.$v('min_duration_months','12').'" required></label>';
        echo '<label>Default payout'.$sel('payout_frequency',['monthly'=>'Monthly','weekly'=>'Weekly','yearly'=>'Yearly','quarterly'=>'Quarterly','on_maturity'=>'On maturity'],(string)($edit['payout_frequency']??'monthly')).'</label>';
        echo '<label>Risk label'.$sel('risk_level',['low'=>'Low','medium'=>'Medium','high'=>'High'],(string)($edit['risk_level']??'medium')).'</label><label>Target city<input name="target_city" value="'.$v('target_city','Nagpur').'"></label><label>Sort order<input type="number" name="sort_order" value="'.$v('sort_order','0').'"></label>';
        echo '<label>Cover image (JPG/PNG/WebP, max 5 MB)'.(!empty($edit['banner_image'])?'<img src="'.e($edit['banner_image']).'" alt="" style="display:block;max-height:110px;border-radius:10px;margin:.4rem 0">':'').'<input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp"></label>';
        echo '<label class="admin-check-label"><input type="checkbox" name="is_featured" value="1"'.(!empty($edit['is_featured'])?' checked':'').'> Featured / Popular</label><label class="admin-check-label"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Visible to public</label></div>';
        echo '<label>Short description<input name="short_description" maxlength="500" value="'.$v('short_description').'"></label><label>Full description<textarea name="description" rows="3">'.$v('description').'</textarea></label><button class="btn primary" style="margin-top:12px">'.($edit?'Save plan':'Create plan').'</button> '.($edit?'<a class="btn" href="/admin/plans">Cancel</a>':'').'</form></div>';
        $rows=$pdo->query("SELECT id,name,slug,roi_percentage,min_amount,max_amount,min_duration_months,payout_frequency,banner_image,is_active,is_featured FROM investment_plans WHERE deleted_at IS NULL ORDER BY sort_order,id LIMIT 300")->fetchAll();
        echo '<div class="card"><h2>Plan catalogue</h2><div class="table-wrap"><table><tr><th>Cover</th><th>Plan</th><th>ROI</th><th>Min</th><th>Max</th><th>Term</th><th>Status</th><th>Actions</th></tr>';
        foreach($rows as $r)echo '<tr><td>'.($r['banner_image']?'<img src="'.e($r['banner_image']).'" alt="" style="width:72px;height:48px;object-fit:cover;border-radius:6px">':'—').'</td><td><strong>'.e($r['name']).'</strong>'.($r['is_featured']?' ★':'').'<br><small>'.e($r['slug']).'</small></td><td>'.e(pct1($r['roi_percentage'])).'%</td><td>₹'.number_format((float)$r['min_amount']).'</td><td>'.($r['max_amount']!==null?'₹'.number_format((float)$r['max_amount']):'—').'</td><td>'.(int)$r['min_duration_months'].' mo</td><td>'.($r['is_active']?$badge('active'):'<span class="badge badge-muted">Hidden</span>').'</td><td style="white-space:nowrap"><a class="btn" href="/admin/plans?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Archive plan?\')">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete_plan">Archive</button></form></td></tr>';
        if(!$rows)echo '<tr><td colspan="8">No plans yet.</td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- POSTS ---- */
    if($module==='posts'){
        $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM blogs WHERE id=?");$q->execute([$editId]);$edit=$q->fetch();}
        $v=static fn($k,$d='')=>e($edit[$k]??$d);
        echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit post':'New post').'</h2><form method="post" enctype="multipart/form-data">'.$csrf.'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>Title<input name="title" value="'.$v('title').'" required></label><label>Type<select name="type">';
        foreach(['blog'=>'Article','news'=>'News','announcement'=>'Announcement'] as $k=>$l)echo '<option value="'.$k.'"'.(($edit['type']??'blog')===$k?' selected':'').'>'.$l.'</option>';
        echo '</select></label><label>Cover image'.(!empty($edit['featured_image'])?'<img src="'.e($edit['featured_image']).'" alt="" style="display:block;max-height:100px;border-radius:8px;margin:.4rem 0">':'').'<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp"></label><label class="admin-check-label"><input type="checkbox" name="is_published" value="1"'.(!isset($edit)||!empty($edit['is_published'])?' checked':'').'> Published</label></div>';
        echo '<label>Short excerpt<input name="excerpt" maxlength="300" value="'.$v('excerpt').'"></label><label>Content<textarea name="content" rows="9" required>'.$v('content').'</textarea></label><button class="btn primary" style="margin-top:12px">'.($edit?'Save post':'Publish post').'</button> '.($edit?'<a class="btn" href="/admin/posts">Cancel</a>':'').'</form></div>';
        $rows=$pdo->query("SELECT id,title,type,is_published,published_at,featured_image FROM blogs ORDER BY id DESC LIMIT 200")->fetchAll();
        echo '<div class="card"><h2>All posts</h2><div class="table-wrap"><table><tr><th>Cover</th><th>Title</th><th>Type</th><th>Status</th><th>Published</th><th>Actions</th></tr>';
        foreach($rows as $r)echo '<tr><td>'.($r['featured_image']?'<img src="'.e($r['featured_image']).'" alt="" style="width:72px;height:48px;object-fit:cover;border-radius:6px">':'—').'</td><td>'.e($r['title']).'</td><td>'.e($r['type']).'</td><td>'.($r['is_published']?$badge('active'):'<span class="badge badge-muted">Draft</span>').'</td><td>'.e($r['published_at']?date('d M Y',strtotime($r['published_at'])):'—').'</td><td style="white-space:nowrap"><a class="btn" href="/admin/posts?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">'.($r['is_published']?'Unpublish':'Publish').'</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Delete post?\')">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Delete</button></form></td></tr>';
        if(!$rows)echo '<tr><td colspan="6">No posts yet.</td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- REPORTS ---- */
    if($module==='reports'){
        $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM reports WHERE id=?");$q->execute([$editId]);$edit=$q->fetch();}
        $v=static fn($k,$d='')=>e($edit[$k]??$d);
        echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit report':'Publish a report').'</h2><p>Annual reports, audit statements, project updates — shown publicly in the homepage “Reports” section.</p><form method="post" enctype="multipart/form-data">'.$csrf.'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>Title<input name="title" value="'.$v('title').'" required></label><label>Report date<input type="date" name="report_date" value="'.$v('report_date').'"></label><label>Upload file (PDF / image / Excel / Word, max 20 MB)<input type="file" name="report_file"></label><label>…or paste a link<input type="url" name="file_link" placeholder="https://"></label><label class="admin-check-label"><input type="checkbox" name="is_published" value="1"'.(!isset($edit)||!empty($edit['is_published'])?' checked':'').'> Published</label></div><label>Description<textarea name="description" rows="3">'.$v('description').'</textarea></label><button class="btn primary" style="margin-top:12px">'.($edit?'Save report':'Publish report').'</button> '.($edit?'<a class="btn" href="/admin/reports">Cancel</a>':'').'</form></div>';
        $rows=$pdo->query("SELECT * FROM reports ORDER BY COALESCE(report_date,DATE(created_at)) DESC,id DESC LIMIT 200")->fetchAll();
        echo '<div class="card"><h2>All reports</h2><div class="table-wrap"><table><tr><th>Title</th><th>Date</th><th>File</th><th>Status</th><th>Actions</th></tr>';
        foreach($rows as $r)echo '<tr><td><strong>'.e($r['title']).'</strong><br><small>'.e(mb_substr((string)$r['description'],0,80)).'</small></td><td>'.e($r['report_date']?date('d M Y',strtotime($r['report_date'])):'—').'</td><td><a class="action-btn action-view" href="'.e($r['file_url']).'" target="_blank" rel="noopener">Open</a></td><td>'.($r['is_published']?$badge('active'):'<span class="badge badge-muted">Hidden</span>').'</td><td style="white-space:nowrap"><a class="btn" href="/admin/reports?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn" name="action" value="toggle">Toggle</button></form> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Delete report?\')">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Delete</button></form></td></tr>';
        if(!$rows)echo '<tr><td colspan="5">No reports yet.</td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- NOTIFICATIONS ---- */
    if($module==='notifications'){
        $tgc=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE telegram_chat_id IS NOT NULL AND telegram_chat_id<>'' AND deleted_at IS NULL")->fetchColumn();
        echo '<div class="card admin-edit-card"><h2>Push a notification to all users</h2><p>Appears in every active user\'s dashboard bell instantly. Optionally also send it to linked Telegram chats ('.$tgc.' linked) and by email (first 150 users; needs SMTP).</p><form method="post">'.$csrf.'<input type="hidden" name="action" value="send"><label>Title<input name="title" maxlength="300" required></label><label>Message<textarea name="body" rows="4" required></textarea></label><div class="admin-form-grid"><label class="admin-check-label"><input type="checkbox" name="via_telegram" value="1"> Also send on Telegram</label><label class="admin-check-label"><input type="checkbox" name="via_email" value="1"> Also send by email</label></div><button class="btn primary" style="margin-top:12px" onclick="return confirm(\'Send to ALL active users?\')">📣 Send to everyone</button></form></div>';
        $rows=$pdo->query("SELECT title,body,MIN(created_at) at,COUNT(*) n FROM notifications WHERE type='broadcast' GROUP BY title,body,DATE_FORMAT(created_at,'%Y-%m-%d %H:%i') ORDER BY at DESC LIMIT 15")->fetchAll();
        echo '<div class="card"><h2>Recent broadcasts</h2><div class="table-wrap"><table><tr><th>Sent</th><th>Title</th><th>Message</th><th>Recipients</th></tr>';
        foreach($rows as $r)echo '<tr><td>'.e(date('d M Y H:i',strtotime($r['at']))).'</td><td>'.e($r['title']).'</td><td>'.e(mb_substr($r['body'],0,120)).'</td><td>'.(int)$r['n'].'</td></tr>';
        if(!$rows)echo '<tr><td colspan="4">Nothing sent yet.</td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- CITIES ---- */
    if($module==='cities'){
        $editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare("SELECT * FROM cities WHERE id=?");$q->execute([$editId]);$edit=$q->fetch();}
        $v=static fn($k,$d='')=>e($edit[$k]??$d);
        echo '<div class="card admin-edit-card"><h2>'.($edit?'Edit city':'Add city').'</h2><p>Cities appear on the homepage map. The “Primary” city is always shown first (Nagpur by default).</p><form method="post">'.$csrf.'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'"><div class="admin-form-grid"><label>City<input name="name" value="'.$v('name').'" required></label><label>State<input name="state" value="'.$v('state','Maharashtra').'"></label><label>Map search text (optional)<input name="map_query" value="'.$v('map_query').'" placeholder="e.g. Nagpur, Maharashtra, India"></label><label>Sort order<input type="number" name="sort_order" value="'.$v('sort_order','0').'"></label><label class="admin-check-label"><input type="checkbox" name="is_primary" value="1"'.(!empty($edit['is_primary'])?' checked':'').'> Primary (first)</label><label class="admin-check-label"><input type="checkbox" name="is_active" value="1"'.(!isset($edit['is_active'])||!empty($edit['is_active'])?' checked':'').'> Active</label></div><button class="btn primary" style="margin-top:12px">'.($edit?'Save city':'Add city').'</button> '.($edit?'<a class="btn" href="/admin/cities">Cancel</a>':'').'</form></div>';
        $rows=$pdo->query("SELECT * FROM cities ORDER BY is_primary DESC,sort_order,name")->fetchAll();
        echo '<div class="card"><h2>Cities</h2><div class="table-wrap"><table><tr><th>City</th><th>State</th><th>Primary</th><th>Active</th><th>Order</th><th>Actions</th></tr>';
        foreach($rows as $r)echo '<tr><td><strong>'.e($r['name']).'</strong></td><td>'.e($r['state']).'</td><td>'.($r['is_primary']?'★':'—').'</td><td>'.($r['is_active']?'✓':'✗').'</td><td>'.(int)$r['sort_order'].'</td><td style="white-space:nowrap"><a class="btn" href="/admin/cities?edit='.(int)$r['id'].'">Edit</a> <form method="post" class="admin-inline-form" onsubmit="return confirm(\'Remove city?\')">'.$csrf.'<input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="btn danger" name="action" value="delete">Remove</button></form></td></tr>';
        echo '</table></div></div>';return true;
    }

    /* ---- SETTINGS ---- */
    if($module==='settings'){
        $spec=admin_settings_spec();$tab=(string)($_GET['tab']??'payment');$tabs=array_keys($spec);$tabs[]='rules';$tabs[]='all';if(!in_array($tab,$tabs,true))$tab='payment';
        $names=['rules'=>'Withdrawal & referral rules','all'=>'All stored settings'];foreach($spec as $k=>$s)$names[$k]=$s['title'];
        echo '<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1.25rem">';foreach($tabs as $t)echo '<a class="btn'.($t===$tab?' primary':'').'" href="/admin/settings?tab='.$t.'">'.e($names[$t]).'</a>';echo '</div>';
        if(isset($spec[$tab])){
            $g=$spec[$tab]['group'];$cur=[];$q=$pdo->prepare("SELECT `key`,`value` FROM settings WHERE `group`=?");$q->execute([$g]);foreach($q->fetchAll() as $r)$cur[$r['key']]=(string)$r['value'];
            echo '<div class="card admin-edit-card"><h2>'.e($spec[$tab]['title']).'</h2>';
            if($tab==='contact')echo '<p>These details update the homepage contact section, footer and contact page instantly.</p>';
            if($tab==='smtp')echo '<p>Used for broadcast emails. Gmail: host smtp.gmail.com, port 587, TLS, and an App Password.</p>';
            if($tab==='razorpay')echo '<p>When enabled, customers see a “Pay online” option on Wallet → Add Money. Wallet is credited automatically after the payment signature is verified. Get keys from the Razorpay dashboard.</p>';
            if($tab==='telegram')echo '<p>Create a bot with @BotFather and paste its token here — that is all. Users then see a “Bind Telegram” button in their profile (they press START in your bot and tap Verify). The bot username is detected automatically.</p>';
            echo '<form method="post" enctype="multipart/form-data">'.$csrf.'<input type="hidden" name="action" value="save_group"><input type="hidden" name="spec" value="'.e($tab).'"><div class="admin-form-grid">';
            foreach($spec[$tab]['fields'] as $k=>$def){
                $val=$cur[$k]??'';if($tab==='contact'&&$val==='')$val='';
                echo ax_input($k,$def,$val);
                if(($def[1]??'')==='file'&&$val!=='')echo '<label class="admin-check-label"><input type="checkbox" name="remove_'.e($k).'" value="1"> Remove current image</label>';
            }
            echo '</div><button class="btn primary" style="margin-top:14px">Save</button></form>';
            if($tab==='smtp')echo '<form method="post" style="margin-top:10px">'.$csrf.'<input type="hidden" name="action" value="test_mail"><button class="btn">✉ Send test email to '.e($u['email']).'</button></form>';
            if($tab==='telegram')echo '<form method="post" style="margin-top:10px;display:flex;gap:.5rem;flex-wrap:wrap">'.$csrf.'<input type="hidden" name="action" value="test_telegram"><input name="chat_id" placeholder="Your chat ID" style="max-width:220px"><button class="btn">✈ Send test message</button></form>';
            echo '</div>';return true;
        }
        if($tab==='rules'){
            $w=$pdo->query("SELECT * FROM withdrawal_settings ORDER BY id LIMIT 1")->fetch()?:['is_enabled'=>1,'min_amount'=>500,'max_amount_per_day'=>100000,'tds_percentage'=>0];
            $r=$pdo->query("SELECT * FROM referral_level_configs WHERE level=1")->fetch()?:['commission_percentage'=>5,'min_investment_amount'=>0,'is_active'=>1];
            echo '<div class="card admin-edit-card"><h2>Withdrawal &amp; referral rules</h2><form method="post">'.$csrf.'<input type="hidden" name="action" value="save_rules"><div class="admin-form-grid"><label class="admin-check-label"><input type="checkbox" name="is_enabled" value="1"'.($w['is_enabled']?' checked':'').'> Withdrawals enabled</label><label>Minimum withdrawal (₹)<input type="number" step="0.01" name="min_amount" value="'.e($w['min_amount']).'"></label><label>Daily limit per user (₹)<input type="number" step="0.01" name="max_amount_per_day" value="'.e($w['max_amount_per_day']).'"></label><label>TDS %<input type="number" step="0.01" name="tds_percentage" value="'.e($w['tds_percentage']).'"></label></div><div class="section-title">Referral (level 1 — paid when the referred user&rsquo;s deposit succeeds)</div><div class="admin-form-grid"><label class="admin-check-label"><input type="checkbox" name="ref_active" value="1"'.($r['is_active']?' checked':'').'> Referral rewards active</label><label>Commission %<input type="number" step="0.01" name="ref_commission" value="'.e($r['commission_percentage']).'"></label><label>Minimum referred deposit (₹)<input type="number" step="0.01" name="ref_min" value="'.e($r['min_investment_amount']).'"></label><label class="admin-check-label"><input type="checkbox" name="ref_first" value="1"'.(setting('referral','referral_first_deposit_only','0')==='1'?' checked':'').'> Pay only on the referred user\'s first deposit</label></div><button class="btn primary" style="margin-top:14px">Save rules</button></form></div>';return true;
        }
        /* all settings */
        $rows=$pdo->query("SELECT id,`group`,`key`,`value`,label FROM settings ORDER BY `group`,`key` LIMIT 600")->fetchAll();
        echo '<div class="card"><h2>All stored settings</h2><p>Every value in the settings table is editable here. Secrets (passwords, keys) are shown — keep this page private.</p><form method="post">'.$csrf.'<input type="hidden" name="action" value="save_all"><div class="table-wrap"><table><tr><th>Group</th><th>Key</th><th>Value</th><th></th></tr>';
        foreach($rows as $r){$long=mb_strlen((string)$r['value'])>70||str_contains((string)$r['value'],"\n");
            echo '<tr><td>'.e($r['group']).'</td><td><strong>'.e($r['key']).'</strong></td><td style="min-width:320px">'.($long?'<textarea name="s['.(int)$r['id'].']" rows="3">'.e($r['value']).'</textarea>':'<input name="s['.(int)$r['id'].']" value="'.e($r['value']).'" style="width:100%">').'</td><td><button class="btn danger" type="submit" form="del'.(int)$r['id'].'" onclick="return confirm(\'Delete this setting?\')">✕</button></td></tr>';}
        if(!$rows)echo '<tr><td colspan="4">No settings stored yet.</td></tr>';
        echo '</table></div><button class="btn primary" style="margin-top:12px">Save all changes</button></form>';
        foreach($rows as $r)echo '<form method="post" id="del'.(int)$r['id'].'" style="display:none">'.$csrf.'<input type="hidden" name="action" value="delete_setting"><input type="hidden" name="id" value="'.(int)$r['id'].'"></form>';
        echo '</div><div class="card admin-edit-card"><h2>Add a setting</h2><form method="post">'.$csrf.'<input type="hidden" name="action" value="add_setting"><div class="admin-form-grid"><label>Group<input name="g" placeholder="site" required></label><label>Key<input name="k" placeholder="my_key" pattern="[a-z0-9_]+" required></label><label>Value<input name="v"></label></div><button class="btn primary" style="margin-top:12px">Add</button></form></div>';
        return true;
    }
    return false;
}
