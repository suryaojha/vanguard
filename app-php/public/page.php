<?php
declare(strict_types=1);
$slug=ltrim(app_request_path(),'/');
if($slug===''||$slug==='home')$slug='home';
$titleMap=['about'=>'About Vanguard','nagpur'=>'Nagpur growth','featured-projects'=>'Featured projects','blog'=>'News and articles','contact'=>'Contact Vanguard','faq'=>'Frequently asked questions'];
$title=$titleMap[$slug]??'Vanguard';
try{$pdo=db();}catch(Throwable){page_start($title);echo '<div class="card"><p>Service temporarily unavailable. Please try again shortly.</p><p><a href="/">Go home</a></p></div>';page_end();exit;}
if($slug==='contact' && $_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$name=trim((string)($_POST['name']??''));$mobile=preg_replace('/\\D+/','',(string)($_POST['mobile']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
 if($name===''||!preg_match('/^[0-9]{10,15}$/',$mobile)||strlen($message)<5){flash('Enter your name, valid mobile and message.','error');redirect('/contact');}
 $q=$pdo->prepare("INSERT INTO leads(name,email,mobile,city,type,message,created_at,updated_at) VALUES(?,?,?,?, 'inquiry',?,NOW(),NOW())");$q->execute([$name,filter_var($email,FILTER_VALIDATE_EMAIL)?$email:null,$mobile,'Nagpur',$message]);flash('Your enquiry has been submitted.','success');redirect('/contact');
}
page_start($title);
if($slug==='blog'){
 $rows=$pdo->query("SELECT title,slug,excerpt,type,published_at FROM blogs WHERE is_published=1 ORDER BY published_at DESC LIMIT 30")->fetchAll();
 echo '<h1>News and articles</h1><div class="grid">';foreach($rows as $r)echo '<article class="card"><small>'.e($r['type']).'</small><h2>'.e($r['title']).'</h2><p>'.e($r['excerpt']).'</p><small>'.e($r['published_at']).'</small></article>';if(!$rows)echo '<div class="card">No articles have been published.</div>';echo '</div>';
}elseif($slug==='featured-projects'||$slug==='nagpur'){
 $q=$pdo->query("SELECT name,city,location,description,project_status,banner_image,official_link FROM featured_projects WHERE is_active=1 ORDER BY is_featured DESC,created_at DESC LIMIT 50");$rows=$q->fetchAll();echo '<h1>'.e($title).'</h1><div class="grid">';foreach($rows as $r){echo '<article class="card">';if($r['banner_image'])echo '<img src="'.e($r['banner_image']).'" alt="" style="width:100%;max-height:190px;object-fit:cover;border-radius:12px">';echo '<h2>'.e($r['name']).'</h2><p>'.e($r['location']?:$r['city']).' · '.e($r['project_status']).'</p><p>'.e($r['description']).'</p>';if($r['official_link']&&filter_var($r['official_link'],FILTER_VALIDATE_URL))echo '<a target="_blank" rel="noopener" href="'.e($r['official_link']).'">Official information</a>';echo '</article>';}if(!$rows)echo '<div class="card">Project information will appear here when published by the administrator.</div>';echo '</div>';
}elseif($slug==='faq'){
 $rows=$pdo->query("SELECT question,answer FROM faqs WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();echo '<h1>Frequently asked questions</h1>';foreach($rows as $r)echo '<details class="card"><summary>'.e($r['question']).'</summary><p>'.nl2br(e($r['answer'])).'</p></details>';if(!$rows)echo '<div class="card">FAQs will be published here.</div>';
}elseif($slug==='contact'){
 echo '<div class="card"><h1>Contact us</h1><form method="post">'.csrf_field().'<label>Name</label><input name="name" required maxlength="150"><label>Mobile</label><input name="mobile" required inputmode="numeric" maxlength="15"><label>Email (optional)</label><input name="email" type="email"><label>Message</label><textarea name="message" rows="5" required></textarea><button class="btn primary">Send enquiry</button></form></div>';
}else{
 echo '<section class="card"><h1>'.e($title).'</h1><p>Vanguard Group information and service details are managed by the website administrator. Please review the published plan terms, project sources and risk disclosures before making any financial decision.</p><p><a class="btn" href="/plans">View plans</a> <a class="btn" href="/contact">Contact us</a></p></section>';
}
page_end();
