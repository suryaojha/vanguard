<?php
declare(strict_types=1);
$pdo=db();$slug=trim((string)($_GET['slug']??''));
if($slug!==''){
 $q=$pdo->prepare("SELECT * FROM investment_plans WHERE slug=? AND is_active=1 AND deleted_at IS NULL LIMIT 1");$q->execute([$slug]);$p=$q->fetch();
 if(!$p){
  $catalog = [
   'mihan-sez-development-plan'=>['MIHAN SEZ Development Plan','Infrastructure-linked development opportunity around the MIHAN SEZ zone in Nagpur.',18,50000,24,24,'monthly','high','Nagpur Airport Zone, Maharashtra'],
   'nagpur-metro-tod-plan'=>['Nagpur Metro TOD Plan','Transit-oriented development concept around Nagpur Metro corridors.',16,100000,36,36,'quarterly','high','Nagpur City Metro Corridors'],
   'samruddhi-corridor-plan'=>['Samruddhi Corridor Plan','Corridor-linked development concept along the Samruddhi Mahamarg.',15,25000,24,36,'monthly','high','Nagpur–Mumbai Corridor'],
   'butibori-industrial-plan'=>['Butibori Industrial Plan','Industrial development concept in the Butibori MIDC area.',13,20000,24,36,'quarterly','high','Butibori, Nagpur'],
   'fixed-return-plan'=>['Fixed Return Plan','Entry-level fixed-return concept. Review the contract, issuer and regulatory status.',14,10000,12,12,'monthly','high','Pan India'],
   'flexible-monthly-plan'=>['Flexible Monthly Plan','Flexible entry-level plan concept. Review withdrawal rules, fees and offering documents.',12,5000,12,36,'monthly','high','Pan India']
  ];
  if(isset($catalog[$slug])){
   [$name,$description,$rate,$minimum,$minDuration,$maxDuration,$frequency,$risk,$location]=$catalog[$slug];
   page_start($name);
   echo '<article class="card"><div class="dash-eyebrow">PLAN OVERVIEW · '.e($location).'</div><h1>'.e($name).'</h1><p>'.e($description).'</p><div class="plan-rate"><strong>'.e((string)$rate).'%</strong><span>Advertised rate · '.e($frequency).' payout</span></div><p><b>Minimum amount:</b> ₹'.number_format((float)$minimum,2).'</p><p><b>Duration:</b> '.e((string)$minDuration).'–'.e((string)$maxDuration).' months</p><p><b>Risk label:</b> '.e(ucfirst($risk)).'</p><div class="alert warning">The displayed rate is promotional information, not a guaranteed return or a verified offer. Do not transfer funds until official offering documents, issuer identity, legal approvals and risks have been independently checked.</div><a class="btn" href="/dashboard#available-plans">Back to all plans</a></article>';
   page_end();exit;
  }
  http_response_code(404);page_start('Plan not found');echo '<div class="card"><h1>Plan not found</h1></div>';page_end();exit;
 }
 page_start($p['name']);echo '<article class="card"><h1>'.e($p['name']).'</h1><p>'.nl2br(e($p['description']?:$p['short_description'])).'</p><p><b>Published annual rate:</b> '.e($p['roi_percentage']).'% ('.e($p['roi_type']).')</p><p><b>Minimum amount:</b> ₹'.number_format((float)$p['min_amount'],2).'</p><p><b>Maximum amount:</b> '.($p['max_amount']!==null?'₹'.number_format((float)$p['max_amount'],2):'Not specified').'</p><p><b>Duration:</b> '.e($p['min_duration_months']).'–'.e($p['max_duration_months']??'—').' months</p><p><b>Payout frequency:</b> '.e($p['payout_frequency']).' · <b>Risk:</b> '.e($p['risk_level']).'</p><p>Past or stated rates are not guarantees. Review the legally approved offering documents and risk disclosures.</p><a class="btn primary" href="/register">Register</a></article>';page_end();exit;
}
$plans=$pdo->query("SELECT id,name,slug,short_description,description,roi_percentage,roi_type,payout_frequency,min_amount,max_amount,min_duration_months,max_duration_months,risk_level,target_city,is_featured FROM investment_plans WHERE is_active=1 AND deleted_at IS NULL ORDER BY is_featured DESC,sort_order ASC,id DESC")->fetchAll();
page_start('Investment plans');echo '<h1>Investment plans</h1><p class="muted">Review the full terms, risks and legal disclosures before considering any plan. Displayed rates are not guaranteed returns.</p><div class="grid">';
foreach($plans as $p){echo '<article class="card"><div class="muted">'.e($p['target_city']?:'India').'</div><h2>'.e($p['name']).'</h2><p>'.e($p['short_description']?:$p['description']).'</p><p><b>Published annual rate:</b> '.e($p['roi_percentage']).'% ('.e($p['roi_type']).')</p><p><b>Minimum:</b> ₹'.number_format((float)$p['min_amount'],2).'</p><p><b>Maximum:</b> '.($p['max_amount']!==null?'₹'.number_format((float)$p['max_amount'],2):'Not specified').'</p><p><b>Duration:</b> '.e($p['min_duration_months']).'–'.e($p['max_duration_months']??'—').' months</p><p><b>Payout:</b> '.e($p['payout_frequency']).' · <b>Risk:</b> '.e($p['risk_level']).'</p><a class="btn" href="/plans/'.rawurlencode($p['slug']).'">View details</a></article>';}
if(!$plans)echo '<div class="card">No active plans have been published yet.</div>';echo '</div>';page_end();
