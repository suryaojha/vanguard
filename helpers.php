<?php
declare(strict_types=1);
/* Shared helpers: uploads, notifications, Telegram, SMTP, Razorpay, extra schema. */

function pct1($n):string { return number_format((float)$n,1,'.',''); }

/* Save an uploaded file to uploads/<sub>/ and return its public URL (or null if none was sent). */
function save_upload(string $field,string $sub,array $exts,int $maxMb=5,string $prefix='f'):?string {
    if(empty($_FILES[$field])||($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
    $f=$_FILES[$field];
    if($f['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Upload failed (check PHP upload limits).');
    if($f['size']>$maxMb*1048576)throw new RuntimeException('File is larger than '.$maxMb.' MB.');
    $ext=strtolower(pathinfo((string)$f['name'],PATHINFO_EXTENSION));
    if(!in_array($ext,$exts,true))throw new RuntimeException('Allowed file types: '.implode(', ',$exts).'.');
    if(in_array($ext,['jpg','jpeg','png','webp','gif'],true)&&!@getimagesize($f['tmp_name']))throw new RuntimeException('That file is not a valid image.');
    $dir=APP_ROOT.'/uploads/'.$sub;
    if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Cannot create uploads/'.$sub.'.');
    $name=$prefix.'-'.bin2hex(random_bytes(8)).'.'.$ext;
    if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Could not save the uploaded file.');
    return app_url('uploads/'.$sub.'/'.$name);
}
/* Save a canvas-generated JPEG data URL (video cover) */
function save_data_jpeg(string $dataUrl,string $sub,string $prefix='cover'):?string {
    if(!preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#',$dataUrl,$m))return null;
    $bin=base64_decode($m[1],true);
    if(!$bin||strlen($bin)>3000000||!@getimagesizefromstring($bin))return null;
    $dir=APP_ROOT.'/uploads/'.$sub;if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))return null;
    $name=$prefix.'-'.bin2hex(random_bytes(8)).'.jpg';
    return file_put_contents($dir.'/'.$name,$bin)?app_url('uploads/'.$sub.'/'.$name):null;
}

function http_post(string $url,string $body,array $headers,int $timeout=15):string {
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>implode("\r\n",$headers),'content'=>$body,'timeout'=>$timeout,'ignore_errors'=>true]]);
    $r=@file_get_contents($url,false,$ctx);return $r===false?'':$r;
}

/* ── Telegram ── */
function telegram_send(string $chatId,string $text):bool {
    $t=setting('telegram','telegram_bot_token');if($t===''||$chatId==='')return false;
    $r=http_post('https://api.telegram.org/bot'.$t.'/sendMessage',http_build_query(['chat_id'=>$chatId,'text'=>$text]),['Content-Type: application/x-www-form-urlencoded'],8);
    $j=json_decode($r,true);return !empty($j['ok']);
}

function telegram_api(string $method,array $params=[]):array {
    $t=setting('telegram','telegram_bot_token');if($t==='')return ['ok'=>false,'description'=>'Bot token not set'];
    $r=http_post('https://api.telegram.org/bot'.$t.'/'.$method,http_build_query($params),['Content-Type: application/x-www-form-urlencoded'],10);
    return json_decode($r,true)?:['ok'=>false,'description'=>'No response from Telegram'];
}
function telegram_bot_username():string {
    $u=setting('telegram','telegram_bot_username');if($u!=='')return ltrim($u,'@');
    $r=telegram_api('getMe');$u=(string)($r['result']['username']??'');
    if($u!==''){try{db()->prepare("INSERT INTO settings(`group`,`key`,`value`,`type`,`label`,`updated_at`) VALUES('telegram','telegram_bot_username',?,'text','Telegram Bot Username',NOW()) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$u]);}catch(Throwable $e){}}
    return $u;
}
/* Look for "/start <code>" sent to the bot and return the chat id */
function telegram_find_bind(string $code):?string {
    $r=telegram_api('getUpdates',['limit'=>100,'timeout'=>0,'allowed_updates'=>json_encode(['message'])]);
    if(empty($r['ok']))throw new RuntimeException('Telegram said: '.($r['description']??'error').'.');
    foreach(array_reverse($r['result']??[]) as $up){$m=$up['message']??null;if($m&&trim((string)($m['text']??''))==='/start '.$code&&isset($m['chat']['id']))return (string)$m['chat']['id'];}
    return null;
}
/* L1 referral commission — paid when the referred user's deposit succeeds. Call inside a DB transaction. */
function pay_referral_commission(PDO $pdo,int $userId,float $amount,int $depositId):void {
    $q=$pdo->prepare("SELECT referred_by FROM users WHERE id=?");$q->execute([$userId]);$ref=(int)$q->fetchColumn();if($ref<1)return;
    try{if(!(int)$pdo->query("SELECT is_active FROM referral_settings ORDER BY id LIMIT 1")->fetchColumn())return;}catch(Throwable $e){}
    $cfg=$pdo->query("SELECT commission_percentage,min_investment_amount FROM referral_level_configs WHERE level=1 AND is_active=1")->fetch();
    if(!$cfg||$amount<(float)$cfg['min_investment_amount'])return;
    $q=$pdo->prepare("SELECT 1 FROM wallet_transactions WHERE user_id=? AND category='referral_commission' AND reference_type='deposit' AND reference_id=?");$q->execute([$ref,$depositId]);if($q->fetchColumn())return;
    if(setting('referral','referral_first_deposit_only','0')==='1'){$q=$pdo->prepare("SELECT 1 FROM referrals WHERE referrer_id=? AND referred_id=? AND status IN ('earned','paid') LIMIT 1");$q->execute([$ref,$userId]);if($q->fetchColumn())return;}
    $rate=(float)$cfg['commission_percentage'];$comm=round($amount*$rate/100,2);if($comm<=0)return;
    wallet_credit($ref,'referral',$comm,'referral_commission','Referral commission on deposit #'.$depositId,$depositId,'deposit',null);
    $q=$pdo->prepare("SELECT id FROM referrals WHERE referrer_id=? AND referred_id=? AND level=1 AND investment_id IS NULL AND status='pending' LIMIT 1");$q->execute([$ref,$userId]);$rid=$q->fetchColumn();
    if($rid)$pdo->prepare("UPDATE referrals SET commission_rate=?,commission_amount=?,investment_amount=?,status='earned',wallet_credited=1,earned_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$rate,$comm,$amount,$rid]);
    else $pdo->prepare("INSERT INTO referrals(referrer_id,referred_id,level,commission_rate,commission_amount,investment_amount,status,wallet_credited,earned_at,created_at,updated_at) VALUES(?,?,1,?,?,?,'earned',1,NOW(),NOW(),NOW())")->execute([$ref,$userId,$rate,$comm,$amount]);
}
/* ── In-app notification (+Telegram if linked) ── */
function notify_user(int $uid,string $title,string $body):void {
    try{
        $pdo=db();
        $pdo->prepare("INSERT INTO notifications(user_id,type,title,body,channel,sent_at,created_at) VALUES(?,'info',?,?,'in_app',NOW(),NOW())")->execute([$uid,$title,$body]);
        $q=$pdo->prepare("SELECT telegram_chat_id FROM users WHERE id=?");$q->execute([$uid]);$c=(string)$q->fetchColumn();
        if($c!=='')telegram_send($c,$title."\n".$body);
    }catch(Throwable $e){error_log('notify_user: '.$e->getMessage());}
}

/* ── SMTP mail (no external library) → [ok,message] ── */
function send_mail(string $to,string $subject,string $html):array {
    $host=setting('smtp','smtp_host');$port=(int)setting('smtp','smtp_port','587');$enc=strtolower(setting('smtp','smtp_encryption','tls'));
    $user=setting('smtp','smtp_username');$pass=setting('smtp','smtp_password');
    $from=setting('smtp','smtp_from_email',$user);$fromName=setting('smtp','smtp_from_name','Vanguard Group');
    if($host===''||$from==='')return [false,'SMTP is not configured (host / from email missing).'];
    $fp=@stream_socket_client(($enc==='ssl'?'ssl://':'').$host.':'.$port,$en,$es,15);
    if(!$fp)return [false,'Could not connect to '.$host.':'.$port.' — '.$es];
    stream_set_timeout($fp,15);
    $read=static function()use($fp):string{$r='';while(($l=fgets($fp,515))!==false){$r.=$l;if(strlen($l)<4||$l[3]===' ')break;}return $r;};
    $cmd=static function(string $c,string $ok)use($fp,$read):?string{if($c!=='')fwrite($fp,$c."\r\n");$r=$read();return str_starts_with($r,$ok)?null:trim($r);};
    $steps=[];
    try{
        if($e=$cmd('','220'))throw new RuntimeException($e);
        $ehlo=gethostname()?:'localhost';
        if($e=$cmd('EHLO '.$ehlo,'250'))throw new RuntimeException($e);
        if($enc==='tls'){
            if($e=$cmd('STARTTLS','220'))throw new RuntimeException($e);
            if(!stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new RuntimeException('TLS handshake failed.');
            if($e=$cmd('EHLO '.$ehlo,'250'))throw new RuntimeException($e);
        }
        if($user!==''){
            if($e=$cmd('AUTH LOGIN','334'))throw new RuntimeException($e);
            if($e=$cmd(base64_encode($user),'334'))throw new RuntimeException($e);
            if($e=$cmd(base64_encode($pass),'235'))throw new RuntimeException('Authentication failed: '.$e);
        }
        if($e=$cmd('MAIL FROM:<'.$from.'>','250'))throw new RuntimeException($e);
        if($e=$cmd('RCPT TO:<'.$to.'>','25'))throw new RuntimeException($e);
        if($e=$cmd('DATA','354'))throw new RuntimeException($e);
        $msg="From: =?UTF-8?B?".base64_encode($fromName)."?= <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\nDate: ".date('r')."\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html));
        fwrite($fp,$msg."\r\n.\r\n");
        $r=$read();if(!str_starts_with($r,'250'))throw new RuntimeException(trim($r));
        fwrite($fp,"QUIT\r\n");fclose($fp);
        return [true,'Email sent to '.$to.'.'];
    }catch(Throwable $e){@fclose($fp);return [false,$e->getMessage()];}
}

/* ── Razorpay ── */
function rzp_enabled():bool { return setting('razorpay','razorpay_enabled','0')==='1'&&setting('razorpay','razorpay_key_id')!==''&&setting('razorpay','razorpay_key_secret')!==''; }
function rzp_create_order(float $rupees,string $receipt):array {
    $auth=base64_encode(setting('razorpay','razorpay_key_id').':'.setting('razorpay','razorpay_key_secret'));
    $r=http_post('https://api.razorpay.com/v1/orders',json_encode(['amount'=>(int)round($rupees*100),'currency'=>'INR','receipt'=>$receipt]),['Content-Type: application/json','Authorization: Basic '.$auth]);
    $j=json_decode($r,true);if(empty($j['id']))throw new RuntimeException('Razorpay error: '.($j['error']['description']??'could not create order'));
    return $j;
}

/* ── Extra schema for features added later (idempotent) ── */
function ensure_schema_extra(PDO $pdo,callable $has):void {
    if(!$has('user_bank_accounts','deleted_at'))$pdo->exec("ALTER TABLE user_bank_accounts ADD COLUMN deleted_at TIMESTAMP NULL");
    if(!$has('users','telegram_bind_code'))$pdo->exec("ALTER TABLE users ADD COLUMN telegram_bind_code VARCHAR(40) NULL");
    if(!$has('users','allowed_payouts'))$pdo->exec("ALTER TABLE users ADD COLUMN allowed_payouts VARCHAR(60) NULL");
    if(!$has('users','telegram_chat_id'))$pdo->exec("ALTER TABLE users ADD COLUMN telegram_chat_id VARCHAR(50) NULL");
    $pdo->exec("CREATE TABLE IF NOT EXISTS reports (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,title VARCHAR(300) NOT NULL,description TEXT NULL,file_url VARCHAR(500) NULL,report_date DATE NULL,is_published TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS blogs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,title VARCHAR(400) NOT NULL,slug VARCHAR(400) UNIQUE NOT NULL,excerpt TEXT NULL,content LONGTEXT NOT NULL,featured_image VARCHAR(500) NULL,type ENUM('blog','news','announcement') DEFAULT 'blog',author_id BIGINT UNSIGNED NULL,is_featured TINYINT(1) DEFAULT 0,is_published TINYINT(1) DEFAULT 0,published_at TIMESTAMP NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach(['query'=>"VARCHAR(200) NULL",'description'=>"VARCHAR(300) NULL"] as $c=>$d)if(!$has('cities','map_'.$c))$pdo->exec("ALTER TABLE cities ADD COLUMN map_$c $d");
    if(!$has('videos','thumbnail_url'))$pdo->exec("ALTER TABLE videos ADD COLUMN thumbnail_url VARCHAR(500) NULL");
}
