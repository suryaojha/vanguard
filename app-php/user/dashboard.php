<?php
$u = require_login();
$pdo = db();

$q = $pdo->prepare("SELECT COALESCE(SUM(balance),0) balance, COALESCE(SUM(locked_balance),0) locked FROM wallets WHERE user_id=? AND is_active=1");
$q->execute([$u['id']]);
$wallet = $q->fetch() ?: ['balance'=>0,'locked'=>0];

$stats = ['invested'=>0,'earned'=>0,'referrals'=>0];
$q = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN status='active' THEN amount ELSE 0 END),0) invested, COALESCE(SUM(total_earned),0) earned FROM investments WHERE user_id=?");
$q->execute([$u['id']]);
$v = $q->fetch() ?: [];
$stats['invested'] = $v['invested'] ?? 0;
$stats['earned'] = $v['earned'] ?? 0;
$q = $pdo->prepare("SELECT COUNT(*) FROM referrals WHERE referrer_id=?");
$q->execute([$u['id']]);
$stats['referrals'] = (int)$q->fetchColumn();

$categories = $pdo->query("SELECT id,name,slug FROM investment_plan_categories WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();
$plans = $pdo->query("SELECT p.id,p.name,p.slug,p.short_description,p.description,p.roi_percentage,p.roi_type,p.payout_frequency,p.min_amount,p.max_amount,p.min_duration_months,p.max_duration_months,p.risk_level,p.target_city,p.is_featured,p.category_id,p.banner_image,c.name category_name FROM investment_plans p LEFT JOIN investment_plan_categories c ON c.id=p.category_id WHERE p.is_active=1 AND p.deleted_at IS NULL ORDER BY p.is_featured DESC,p.sort_order,p.id DESC")->fetchAll();

$catalogGroups = [];
if ($plans) {
    foreach ($plans as $plan) {
        $group = $plan['category_name'] ?: 'Other plans';
        $catalogGroups[$group][] = $plan;
    }
} else {
    // Same six catalogue entries shown on the public homepage. These are display-only
    // fallbacks until the administrator publishes the corresponding database records.
    $catalogGroups = [
      'Nagpur Infrastructure' => [
        ['name'=>'MIHAN SEZ Development Plan','slug'=>'mihan-sez-development-plan','short_description'=>'Infrastructure-linked development opportunity around the MIHAN SEZ zone in Nagpur. Review the offering documents and project status before proceeding.','roi_percentage'=>18,'roi_type'=>'projected','payout_frequency'=>'monthly','min_amount'=>50000,'min_duration_months'=>24,'max_duration_months'=>24,'risk_level'=>'high','target_city'=>'Nagpur Airport Zone, Maharashtra','is_featured'=>1,'banner_image'=>'https://images.unsplash.com/photo-1486325212027-8081e485255e?w=900&q=80&auto=format&fit=crop'],
        ['name'=>'Nagpur Metro TOD Plan','slug'=>'nagpur-metro-tod-plan','short_description'=>'Transit-oriented development concept around Nagpur Metro corridors. Review project documentation, eligibility and risks.','roi_percentage'=>16,'roi_type'=>'projected','payout_frequency'=>'quarterly','min_amount'=>100000,'min_duration_months'=>36,'max_duration_months'=>36,'risk_level'=>'high','target_city'=>'Nagpur City Metro Corridors','is_featured'=>0,'banner_image'=>'https://images.unsplash.com/photo-1570168007204-dfb528c6958f?w=900&q=80&auto=format&fit=crop'],
        ['name'=>'Samruddhi Corridor Plan','slug'=>'samruddhi-corridor-plan','short_description'=>'Corridor-linked development concept along the Samruddhi Mahamarg. Returns and project exposure require independent verification.','roi_percentage'=>15,'roi_type'=>'projected','payout_frequency'=>'monthly','min_amount'=>25000,'min_duration_months'=>24,'max_duration_months'=>36,'risk_level'=>'high','target_city'=>'Nagpur–Mumbai Corridor','is_featured'=>0,'banner_image'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=900&q=80&auto=format&fit=crop'],
        ['name'=>'Butibori Industrial Plan','slug'=>'butibori-industrial-plan','short_description'=>'Industrial development concept in the Butibori MIDC area. Read the full risk and legal disclosures before considering it.','roi_percentage'=>13,'roi_type'=>'projected','payout_frequency'=>'quarterly','min_amount'=>20000,'min_duration_months'=>24,'max_duration_months'=>36,'risk_level'=>'high','target_city'=>'Butibori, Nagpur','is_featured'=>0,'banner_image'=>'https://images.unsplash.com/photo-1560520653-9e0e4c89eb11?w=900&q=80&auto=format&fit=crop']
      ],
      'Income & Flexible Plans' => [
        ['name'=>'Fixed Return Plan','slug'=>'fixed-return-plan','short_description'=>'Entry-level fixed-return concept. The stated rate is not guaranteed; check the contract, issuer and regulatory status.','roi_percentage'=>14,'roi_type'=>'projected','payout_frequency'=>'monthly','min_amount'=>10000,'min_duration_months'=>12,'max_duration_months'=>12,'risk_level'=>'high','target_city'=>'Pan India','is_featured'=>0,'banner_image'=>'https://images.unsplash.com/photo-1560520653-9e0e4c89eb11?w=900&q=80&auto=format&fit=crop'],
        ['name'=>'Flexible Monthly Plan','slug'=>'flexible-monthly-plan','short_description'=>'Flexible entry-level plan concept. Review withdrawal rules, fees, counterparty risk and complete offering documents.','roi_percentage'=>12,'roi_type'=>'projected','payout_frequency'=>'monthly','min_amount'=>5000,'min_duration_months'=>12,'max_duration_months'=>36,'risk_level'=>'high','target_city'=>'Pan India','is_featured'=>0,'banner_image'=>'https://images.unsplash.com/photo-1486325212027-8081e485255e?w=900&q=80&auto=format&fit=crop']
      ]
    ];
}
$planCount = array_sum(array_map('count', $catalogGroups));

$q = $pdo->prepare("SELECT i.*, p.name AS plan_name FROM investments i LEFT JOIN investment_plans p ON p.id=i.plan_id WHERE i.user_id=? ORDER BY i.created_at DESC LIMIT 5");
$q->execute([$u['id']]);
$recentInvestments = $q->fetchAll();

$q = $pdo->prepare("SELECT txn_id,type,category,amount,description,narration,status,created_at FROM wallet_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 6");
$q->execute([$u['id']]);
$recentTransactions = $q->fetchAll();

$categoryLabels = ['deposit'=>'Deposit received','withdrawal'=>'Withdrawal','investment'=>'Investment','roi_payout'=>'Payout received','referral_commission'=>'Referral reward','bonus'=>'Bonus','transfer_in'=>'Wallet credit','transfer_out'=>'Wallet debit','refund'=>'Refund','penalty'=>'Adjustment','admin_adjustment'=>'Admin adjustment'];
page_start('My Dashboard');
?>
<section class="dash-welcome">
 <div><div class="dash-eyebrow">YOUR VANGUARD ACCOUNT</div><h1>Welcome back, <?=e($u['name'])?></h1><p>Explore available plans, review your wallet and manage your account.</p></div>
 <a class="btn primary" href="#available-plans">Explore all plans <span aria-hidden="true">→</span></a>
</section>
<?php if(($u['kyc_status'] ?? 'pending') !== 'approved'): ?>
 <div class="alert warning dash-alert"><div><strong>Identity verification <?=e(ucfirst($u['kyc_status'] ?? 'pending'))?></strong><div>Complete KYC and wait for approval before eligible account actions.</div></div><a class="btn" href="/dashboard/kyc">Complete KYC</a></div>
<?php endif; ?>
<section class="wallet-hero">
 <div class="wallet-hero-top"><div><span class="wallet-label">TOTAL WALLET BALANCE</span><div class="wallet-amount">₹<?=number_format((float)$wallet['balance'],2)?></div><span class="wallet-note">Combined available balance across your wallet</span></div><div class="wallet-symbol" aria-hidden="true">₹</div></div>
 <div class="wallet-hero-bottom"><div><span>Locked balance</span><strong>₹<?=number_format((float)$wallet['locked'],2)?></strong></div><div class="wallet-actions"><a class="wallet-action" href="/dashboard/deposit">＋ Add funds</a><a class="wallet-action wallet-action-light" href="/dashboard/withdrawal">Withdraw</a><a class="wallet-action wallet-action-light" href="/dashboard/wallet">Transactions</a></div></div>
</section>
<section class="dash-stats">
 <article class="dash-stat"><span class="dash-stat-icon">↗</span><div><small>Active investments</small><strong>₹<?=number_format((float)$stats['invested'],2)?></strong></div></article>
 <article class="dash-stat"><span class="dash-stat-icon">◈</span><div><small>Total earnings recorded</small><strong>₹<?=number_format((float)$stats['earned'],2)?></strong></div></article>
 <article class="dash-stat"><span class="dash-stat-icon">♧</span><div><small>People referred</small><strong><?=number_format((int)$stats['referrals'])?></strong></div></article>
</section>

<section class="plans-hub" id="available-plans">
 <div class="plans-hub-head"><div><div class="dash-eyebrow">DISCOVER OPPORTUNITIES</div><h2>Investment plans</h2><p>Explore the same six plans featured on our public homepage.</p></div><span class="plans-count"><?=number_format($planCount)?> plans</span></div>
 <nav class="plan-category-nav" aria-label="Plan categories">
 <?php foreach($catalogGroups as $groupName=>$groupPlans): $groupId='plan-group-'.substr(sha1($groupName),0,8); ?><a href="#<?=e($groupId)?>"><?=e($groupName)?> <span><?=count($groupPlans)?></span></a><?php endforeach; ?>
 </nav>
 <?php foreach($catalogGroups as $groupName=>$groupPlans): $groupId='plan-group-'.substr(sha1($groupName),0,8); ?>
 <div class="plan-category-block" id="<?=e($groupId)?>">
  <div class="plan-category-title"><h3><?=e($groupName)?></h3><span><?=count($groupPlans)?> plans</span></div>
  <div class="plan-cards">
  <?php foreach($groupPlans as $p): ?>
   <article class="plan-card">
    <?php if(!empty($p['banner_image'])): ?><div class="plan-card-image"><img src="<?=e($p['banner_image'])?>" alt="<?=e($p['name'])?>" loading="lazy"></div><?php endif; ?>
    <div class="plan-card-top"><span class="plan-location"><?=e($p['target_city']?:'India')?></span><?php if(!empty($p['is_featured'])): ?><span class="plan-featured">Featured</span><?php endif; ?></div>
    <h3><?=e($p['name'])?></h3><p class="plan-description"><?=e($p['short_description']?:$p['description']??'')?></p>
    <div class="plan-rate"><strong><?=e(rtrim(rtrim(number_format((float)$p['roi_percentage'],2,'.',''),'0'),'.'))?>%</strong><span>Advertised rate · <?=e($p['payout_frequency'])?> payout</span></div>
    <div class="plan-facts"><div><small>Minimum</small><b>₹<?=number_format((float)$p['min_amount'],0)?></b></div><div><small>Duration</small><b><?=e($p['min_duration_months'])?>–<?=e($p['max_duration_months']??'—')?> months</b></div><div><small>Risk label</small><b><?=e(ucfirst($p['risk_level']))?></b></div></div>
    <a class="plan-view-link" href="/plans/<?=rawurlencode($p['slug'])?>">View plan details <span>→</span></a>
   </article>
  <?php endforeach; ?>
  </div>
 </div>
 <?php endforeach; ?>
 <p class="plan-disclaimer">Important: The rates displayed on the public homepage are promotional figures, not guaranteed returns. The six fallback cards are for catalogue display only until verified database records and official offering documents are published. Do not transfer funds based on these figures alone.</p>
</section>

<section class="dash-section">
 <div class="dash-section-head"><div><h2>Recent activity</h2><p>Recent wallet entries with their recorded source.</p></div><a href="/dashboard/wallet">View all →</a></div>
 <div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Transaction</th><th>Source / description</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
 <?php foreach($recentTransactions as $t): $label=$categoryLabels[$t['category']]??ucwords(str_replace('_',' ',$t['category'])); $source=$t['narration'] ?: ($t['description'] ?: $label); ?>
 <tr><td><span class="txn-type <?=e($t['type'])?>"><?=e(ucfirst($t['type']))?></span><small><?=e($t['txn_id'])?></small></td><td><strong><?=e($label)?></strong><small><?=e($source)?></small></td><td class="txn-amount <?= $t['type']==='credit'?'credit':'debit'?>"><?= $t['type']==='credit'?'+':'−' ?>₹<?=number_format((float)$t['amount'],2)?></td><td><span class="status-pill status-<?=e($t['status'])?>"><?=e(ucfirst($t['status']))?></span></td><td><?=e(date('d M Y',strtotime($t['created_at'])))?></td></tr>
 <?php endforeach; ?><?php if(!$recentTransactions): ?><tr><td colspan="5" class="empty-state">No wallet transactions yet.</td></tr><?php endif; ?>
 </tbody></table></div>
</section>
<section class="dash-section"><div class="dash-section-head"><div><h2>Your investments</h2><p>Your latest investment records.</p></div><a href="/dashboard/investments">View all →</a></div><div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Plan</th><th>Amount</th><th>ROI</th><th>Status</th><th>Started</th></tr></thead><tbody>
 <?php foreach($recentInvestments as $i): ?><tr><td><strong><?=e($i['plan_name']??'Investment plan')?></strong></td><td>₹<?=number_format((float)$i['amount'],2)?></td><td><?=e($i['roi_percentage'])?>%</td><td><span class="status-pill"><?=e(ucfirst($i['status']))?></span></td><td><?=e(date('d M Y',strtotime($i['created_at'])))?></td></tr><?php endforeach; ?><?php if(!$recentInvestments): ?><tr><td colspan="5" class="empty-state">No investments recorded yet.</td></tr><?php endif; ?>
 </tbody></table></div></section>
<section class="referral-panel"><div><span class="dash-eyebrow">INVITE & CONNECT</span><h2>Your referral link</h2><p>Share your personal link. Referral rewards are subject to the platform’s configured rules.</p></div><div class="referral-copy"><input id="referralLink" readonly value="<?=e(((!empty($_SERVER['HTTPS'])?'https':'http').'://'.$_SERVER['HTTP_HOST'].app_url('/').'?ref='.$u['referral_code']))?>"><button class="btn primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('referralLink').value).then(()=>{this.textContent='Copied';setTimeout(()=>this.textContent='Copy link',1600)})">Copy link</button></div></section>
<?php page_end(); ?>
