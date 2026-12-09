<?php
declare(strict_types=1);
if (!function_exists('db')) { require __DIR__ . '/bootstrap.php'; }
require __DIR__ . '/layout.php';

try { $pdo = db(); } catch (Throwable) { $pdo = null; }

$slug = trim((string)($_GET['slug'] ?? ''));

/* ── SINGLE PLAN ── */
if ($slug !== '') {
    $p = null;
    if ($pdo) try { $q = $pdo->prepare("SELECT * FROM investment_plans WHERE slug=? AND is_active=1 AND deleted_at IS NULL LIMIT 1"); $q->execute([$slug]); $p = $q->fetch() ?: null; } catch (Throwable) {}

    vg_layout_start($p ? (string)$p['name'] : 'Plan Details', 'plans');
    if ($p): ?>
    <div class="page-hero">
      <div class="wrap">
        <div style="font-size:.75rem;font-weight:700;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem"><?= htmlspecialchars((string)($p['target_city']?:'Pan India'),ENT_QUOTES,'UTF-8') ?></div>
        <div class="sh"><?= htmlspecialchars((string)$p['name'],ENT_QUOTES,'UTF-8') ?></div>
        <p class="sh-sub"><?= htmlspecialchars((string)($p['short_description']??''),ENT_QUOTES,'UTF-8') ?></p>
      </div>
    </div>
    <div class="section">
      <div class="wrap" style="max-width:720px">
        <div class="card">
          <div style="font-size:4rem;font-weight:900;color:var(--gold);line-height:1;margin-bottom:.5rem"><?= htmlspecialchars((string)$p['roi_percentage'],ENT_QUOTES,'UTF-8') ?><span style="font-size:1.2rem;color:var(--muted)">% p.a.</span></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin:1.5rem 0">
            <div><div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700">Minimum</div><div style="font-weight:800;font-size:1.1rem">₹<?= number_format((float)$p['min_amount']) ?></div></div>
            <div><div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700">Duration</div><div style="font-weight:800;font-size:1.1rem"><?= htmlspecialchars((string)$p['min_duration_months'],ENT_QUOTES,'UTF-8') ?>–<?= htmlspecialchars((string)($p['max_duration_months']??'open'),ENT_QUOTES,'UTF-8') ?> months</div></div>
            <div><div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700">Payout</div><div style="font-weight:800;font-size:1.1rem"><?= htmlspecialchars(ucfirst((string)$p['payout_frequency']),ENT_QUOTES,'UTF-8') ?></div></div>
            <div><div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700">Risk Level</div><div style="font-weight:800;font-size:1.1rem"><?= htmlspecialchars(ucfirst((string)$p['risk_level']),ENT_QUOTES,'UTF-8') ?></div></div>
          </div>
          <?php if (!empty($p['description'])): ?><p style="color:var(--muted);line-height:1.75;margin-bottom:1.5rem"><?= nl2br(htmlspecialchars((string)$p['description'],ENT_QUOTES,'UTF-8')) ?></p><?php endif; ?>
          <div style="display:flex;gap:1rem;flex-wrap:wrap">
            <a href="<?= app_url('/register') ?>" class="btn btn-gold" style="padding:14px 28px;font-size:1rem;border-radius:12px">Start Investing →</a>
            <a href="<?= app_url('/plans') ?>" class="btn btn-ghost">← All Plans</a>
          </div>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="page-hero"><div class="wrap"><div class="sh">Plan Not Found</div></div></div>
    <div class="section"><div class="wrap"><div class="card"><p>This plan does not exist or has been closed.</p><a href="<?= app_url('/plans') ?>" class="btn btn-gold" style="margin-top:1rem">View All Plans →</a></div></div></div>
    <?php endif;
    vg_layout_end();
    exit;
}

/* ── ALL PLANS ── */
$plans = [];
if ($pdo) try { $plans = $pdo->query("SELECT id,name,slug,short_description,roi_percentage,plan_type,payout_frequency,min_amount,max_amount,min_duration_months,max_duration_months,risk_level,target_city,is_featured FROM investment_plans WHERE is_active=1 AND deleted_at IS NULL ORDER BY is_featured DESC,sort_order,id")->fetchAll(); } catch (Throwable) {}

if (!$plans) $plans = [
    ['name'=>'Starter','slug'=>'starter','roi_percentage'=>10,'min_amount'=>5000,'min_duration_months'=>3,'max_duration_months'=>12,'payout_frequency'=>'monthly','short_description'=>'Perfect for first-time investors. Start small, earn monthly.','is_featured'=>0,'target_city'=>'Pan India'],
    ['name'=>'Growth','slug'=>'growth','roi_percentage'=>12,'min_amount'=>50000,'min_duration_months'=>6,'max_duration_months'=>24,'payout_frequency'=>'monthly','short_description'=>'Build your investment portfolio steadily with steady monthly ROI.','is_featured'=>1,'target_city'=>'Nagpur'],
    ['name'=>'Premium','slug'=>'premium','roi_percentage'=>15,'min_amount'=>200000,'min_duration_months'=>12,'max_duration_months'=>36,'payout_frequency'=>'monthly','short_description'=>'Accelerate your wealth creation with our most popular plan.','is_featured'=>0,'target_city'=>'Nagpur'],
    ['name'=>'Elite 24M','slug'=>'elite-24m','roi_percentage'=>17,'min_amount'=>500000,'min_duration_months'=>24,'max_duration_months'=>24,'payout_frequency'=>'monthly','short_description'=>'High-yield long-term investment for serious wealth building.','is_featured'=>0,'target_city'=>'Nagpur'],
    ['name'=>'Ultra 36M','slug'=>'ultra-36m','roi_percentage'=>18,'min_amount'=>1000000,'min_duration_months'=>36,'max_duration_months'=>36,'payout_frequency'=>'monthly','short_description'=>'Maximum return plan — VIP support, dedicated relationship manager.','is_featured'=>0,'target_city'=>'Nagpur'],
];

vg_layout_start('Investment Plans', 'plans');
?>
<div class="page-hero">
  <div class="wrap">
    <div class="sh">Investment <span class="gold">Plans</span></div>
    <p class="sh-sub">Start from ₹5,000 · Monthly payouts · Zero hidden charges · Withdraw ROI anytime</p>
  </div>
</div>
<div class="section">
  <div class="wrap">
    <div class="plans-grid">
      <?php foreach ($plans as $i => $p):
        $featured = !empty($p['is_featured']) || $i === 1; ?>
      <div class="plan-card <?= $featured ? 'featured' : '' ?>">
        <?php if ($featured): ?><div class="plan-badge">POPULAR</div><?php endif; ?>
        <div class="plan-roi"><sup>%</sup><?= htmlspecialchars((string)$p['roi_percentage'],ENT_QUOTES,'UTF-8') ?><sub> p.a.</sub></div>
        <div class="plan-name"><?= htmlspecialchars((string)$p['name'],ENT_QUOTES,'UTF-8') ?></div>
        <div class="plan-dur"><?= (int)($p['min_duration_months']??12) ?> months · Min ₹<?= number_format((float)($p['min_amount']??5000)) ?></div>
        <div class="plan-desc"><?= htmlspecialchars((string)($p['short_description']??'Monthly ROI paid to your wallet.'),ENT_QUOTES,'UTF-8') ?></div>
        <div style="display:flex;flex-direction:column;gap:.6rem;margin-bottom:1.5rem;font-size:.82rem;color:var(--muted)">
          <div>📆 Payout: <strong style="color:var(--text)"><?= htmlspecialchars(ucfirst((string)($p['payout_frequency']??'monthly')),ENT_QUOTES,'UTF-8') ?></strong></div>
          <div>📍 City: <strong style="color:var(--text)"><?= htmlspecialchars((string)($p['target_city']??'Pan India'),ENT_QUOTES,'UTF-8') ?></strong></div>
        </div>
        <a href="<?= app_url('/register') ?>" class="plan-btn <?= $featured ? 'plan-btn-gold' : 'plan-btn-out' ?>">Invest Now →</a>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:3rem;padding:2rem;background:rgba(240,198,107,.04);border:1px solid rgba(240,198,107,.15);border-radius:16px">
      <div style="font-size:1.1rem;font-weight:700;margin-bottom:.5rem">Not sure which plan is right for you?</div>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:1.25rem">Our advisors will help you choose based on your investment goals and timeline.</p>
      <a href="<?= app_url('/contact') ?>" class="btn btn-gold" style="padding:12px 24px">Talk to an Advisor →</a>
    </div>
  </div>
</div>
<?php
vg_layout_end();
