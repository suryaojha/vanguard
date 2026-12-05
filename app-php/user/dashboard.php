<?php
$u = require_login();
$pdo = db();

// One customer-facing wallet balance. Legacy wallet buckets remain behind the
// scenes so every credit/debit keeps its original audit trail and source.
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

$q = $pdo->prepare("SELECT i.*, p.name AS plan_name FROM investments i LEFT JOIN investment_plans p ON p.id=i.plan_id WHERE i.user_id=? ORDER BY i.created_at DESC LIMIT 5");
$q->execute([$u['id']]);
$recentInvestments = $q->fetchAll();

$q = $pdo->prepare("SELECT txn_id,type,category,amount,description,narration,status,created_at FROM wallet_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
$q->execute([$u['id']]);
$recentTransactions = $q->fetchAll();

$categoryLabels = [
 'deposit'=>'Deposit received','withdrawal'=>'Withdrawal','investment'=>'Investment',
 'roi_payout'=>'Payout received','referral_commission'=>'Referral reward','bonus'=>'Bonus',
 'transfer_in'=>'Wallet credit','transfer_out'=>'Wallet debit','refund'=>'Refund',
 'penalty'=>'Adjustment','admin_adjustment'=>'Admin adjustment'
];
page_start('My Dashboard');
?>
<section class="dash-welcome">
 <div><div class="dash-eyebrow">ACCOUNT OVERVIEW</div><h1>Welcome back, <?=e($u['name'])?></h1><p>Here’s what’s happening with your Vanguard account.</p></div>
 <a class="btn primary" href="/plans">Explore plans <span aria-hidden="true">→</span></a>
</section>
<?php if(($u['kyc_status'] ?? 'pending') !== 'approved'): ?>
 <div class="alert warning dash-alert"><div><strong>Identity verification pending</strong><div>Your KYC status is <?=e(ucfirst($u['kyc_status'] ?? 'pending'))?>. Complete verification before eligible account actions.</div></div><a class="btn" href="/dashboard/kyc">Complete KYC</a></div>
<?php endif; ?>
<section class="wallet-hero">
 <div class="wallet-hero-top"><div><span class="wallet-label">TOTAL WALLET BALANCE</span><div class="wallet-amount">₹<?=number_format((float)$wallet['balance'],2)?></div><span class="wallet-note">Available across your Vanguard wallet</span></div><div class="wallet-symbol" aria-hidden="true">₹</div></div>
 <div class="wallet-hero-bottom"><div><span>Locked balance</span><strong>₹<?=number_format((float)$wallet['locked'],2)?></strong></div><div class="wallet-actions"><a class="wallet-action" href="/dashboard/deposit">＋ Add funds</a><a class="wallet-action wallet-action-light" href="/dashboard/withdrawal">Withdraw</a><a class="wallet-action wallet-action-light" href="/dashboard/wallet">View wallet</a></div></div>
</section>
<section class="dash-stats">
 <article class="dash-stat"><span class="dash-stat-icon">↗</span><div><small>Active investments</small><strong>₹<?=number_format((float)$stats['invested'],2)?></strong></div></article>
 <article class="dash-stat"><span class="dash-stat-icon">◈</span><div><small>Total earnings recorded</small><strong>₹<?=number_format((float)$stats['earned'],2)?></strong></div></article>
 <article class="dash-stat"><span class="dash-stat-icon">♧</span><div><small>People referred</small><strong><?=number_format((int)$stats['referrals'])?></strong></div></article>
</section>
<section class="dash-section">
 <div class="dash-section-head"><div><h2>Quick actions</h2><p>Manage the main parts of your account</p></div></div>
 <div class="dash-actions">
  <a href="/dashboard/deposit"><span>＋</span><b>Add funds</b><small>Deposit history</small></a>
  <a href="/dashboard/withdrawal"><span>↗</span><b>Withdraw</b><small>Withdrawal requests</small></a>
  <a href="/dashboard/investments"><span>◫</span><b>Investments</b><small>Your active plans</small></a>
  <a href="/dashboard/transactions"><span>⇄</span><b>Transactions</b><small>Full wallet statement</small></a>
  <a href="/dashboard/referral"><span>♧</span><b>Referrals</b><small>Your referral activity</small></a>
  <a href="/dashboard/kyc"><span>✓</span><b>Verification</b><small>KYC and documents</small></a>
 </div>
</section>
<section class="dash-section">
 <div class="dash-section-head"><div><h2>Recent transactions</h2><p>Every entry keeps its category and recorded description.</p></div><a href="/dashboard/transactions">View all →</a></div>
 <div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Transaction</th><th>Source / description</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
 <?php foreach($recentTransactions as $t): $label=$categoryLabels[$t['category']]??ucwords(str_replace('_',' ',$t['category'])); $source=$t['narration'] ?: ($t['description'] ?: $label); ?>
 <tr><td><span class="txn-type <?=e($t['type'])?>"><?=e(ucfirst($t['type']))?></span><small><?=e($t['txn_id'])?></small></td><td><strong><?=e($label)?></strong><small><?=e($source)?></small></td><td class="txn-amount <?= $t['type']==='credit'?'credit':'debit'?>"><?= $t['type']==='credit'?'+':'−' ?>₹<?=number_format((float)$t['amount'],2)?></td><td><span class="status-pill status-<?=e($t['status'])?>"><?=e(ucfirst($t['status']))?></span></td><td><?=e(date('d M Y',strtotime($t['created_at'])))?></td></tr>
 <?php endforeach; ?>
 <?php if(!$recentTransactions): ?><tr><td colspan="5" class="empty-state">No wallet transactions yet.</td></tr><?php endif; ?>
 </tbody></table></div>
</section>
<section class="dash-section">
 <div class="dash-section-head"><div><h2>Your investments</h2><p>A quick look at your latest investment records</p></div><a href="/dashboard/investments">View all →</a></div>
 <div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Plan</th><th>Amount</th><th>ROI</th><th>Status</th><th>Started</th></tr></thead><tbody>
 <?php foreach($recentInvestments as $i): ?><tr><td><strong><?=e($i['plan_name']??'Investment plan')?></strong></td><td>₹<?=number_format((float)$i['amount'],2)?></td><td><?=e($i['roi_percentage'])?>%</td><td><span class="status-pill"><?=e(ucfirst($i['status']))?></span></td><td><?=e(date('d M Y',strtotime($i['created_at'])))?></td></tr><?php endforeach; ?>
 <?php if(!$recentInvestments): ?><tr><td colspan="5" class="empty-state">No investments recorded yet.</td></tr><?php endif; ?>
 </tbody></table></div>
</section>
<section class="referral-panel"><div><span class="dash-eyebrow">INVITE & CONNECT</span><h2>Your referral link</h2><p>Share your personal link. Referral rewards are subject to the platform’s configured rules.</p></div><div class="referral-copy"><input id="referralLink" readonly value="<?=e(((!empty($_SERVER['HTTPS'])?'https':'http').'://'.$_SERVER['HTTP_HOST'].app_url('/').'?ref='.$u['referral_code']))?>"><button class="btn primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('referralLink').value).then(()=>{this.textContent='Copied';setTimeout(()=>this.textContent='Copy link',1600)})">Copy link</button></div></section>
<?php page_end(); ?>
