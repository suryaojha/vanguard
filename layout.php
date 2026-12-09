<?php
declare(strict_types=1);
if (!function_exists('db')) { require __DIR__ . '/bootstrap.php'; }

function vg_layout_start(string $title, string $activePage = ''): void {
    $loggedIn = !empty($_SESSION['user_id']);
    $f = take_flash();
    $siteName = 'Vanguard';
    function ulu(string $p): string { return app_url($p); }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#080d19">
<title><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?> | Vanguard Group</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:15px;line-height:1.6;background:#080d19;color:#f1f5ff;min-height:100vh}
img{max-width:100%;display:block}a{color:inherit;text-decoration:none}button{font-family:inherit;cursor:pointer}
:root{--gold:#f0c66b;--gold2:#dba83e;--navy:#080d19;--panel:#111c30;--border:rgba(255,255,255,.08);--muted:#9aaac4;--text:#f1f5ff;--success:#10b981;--w:min(1200px,calc(100% - 40px))}
/* NAV */
.vg-nav{position:sticky;top:0;z-index:999;background:rgba(8,13,25,.95);border-bottom:1px solid var(--border);backdrop-filter:blur(18px)}
.vg-nav-inner{max-width:var(--w);margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:68px;padding:0 20px}
.vg-brand{font-size:22px;font-weight:900;letter-spacing:-.6px;display:flex;align-items:center;gap:6px;color:var(--text)}
.vg-brand em{color:var(--gold);font-style:normal;font-size:9px;letter-spacing:2.5px;margin-left:4px}
.vg-links{display:flex;align-items:center;gap:4px}
.vg-links a{padding:8px 12px;border-radius:8px;color:var(--muted);font-size:13px;font-weight:600;transition:.2s}
.vg-links a:hover,.vg-links a.active{background:rgba(255,255,255,.07);color:var(--text)}
.vg-ctas{display:flex;align-items:center;gap:8px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 18px;border-radius:9px;font-size:13px;font-weight:700;border:1px solid var(--border);transition:all .2s;cursor:pointer;white-space:nowrap}
.btn-gold{background:var(--gold);color:#0a0a0a;border-color:var(--gold)}
.btn-gold:hover{background:#f9d87a;transform:translateY(-1px);box-shadow:0 6px 20px rgba(240,198,107,.3)}
.btn-ghost{background:rgba(255,255,255,.05);color:var(--text)}
.btn-ghost:hover{background:rgba(255,255,255,.1);border-color:var(--gold)}
.theme-tog{background:none;border:none;color:var(--text);font-size:18px;padding:6px 8px;border-radius:8px;cursor:pointer;transition:.2s}
.theme-tog:hover{background:rgba(255,255,255,.07)}
.mob-toggle{display:none;background:none;border:none;color:var(--text);font-size:22px;padding:8px}
.mob-menu{display:none}
/* CONTENT */
.wrap{max-width:var(--w);margin:0 auto;padding:0 20px}
.page-hero{padding:60px 0 40px;border-bottom:1px solid var(--border);background:linear-gradient(180deg,rgba(240,198,107,.03) 0%,transparent 100%)}
.page-hero h1{font-size:clamp(2rem,5vw,3.2rem);font-weight:900;letter-spacing:-.03em;margin-bottom:.6rem}
.page-hero p{color:var(--muted);font-size:1rem;max-width:560px}
.gold{color:var(--gold)}
.section{padding:4rem 0}
.sh{font-size:clamp(1.5rem,3.5vw,2.2rem);font-weight:900;letter-spacing:-.03em;line-height:1.15;color:var(--text)}
.sh-sub{color:var(--muted);font-size:.95rem;margin-top:.6rem}
/* CARDS */
.card{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:2rem}
.card h1,.card h2{font-weight:800;margin-bottom:1rem;letter-spacing:-.02em}
.card p{color:var(--muted);line-height:1.75;margin-bottom:1rem}
.card label{display:block;font-size:.72rem;font-weight:700;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:.4rem;margin-top:1rem}
.card input,.card textarea,.card select{width:100%;padding:.7rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none}
.card input:focus,.card textarea:focus{border-color:rgba(240,198,107,.4)}
.card textarea{resize:vertical}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start}
/* FAQ */
.faq-list{display:flex;flex-direction:column;gap:.5rem;max-width:780px;margin:0 auto}
.faq-item{background:var(--panel);border:1px solid var(--border);border-radius:10px;overflow:hidden}
.faq-q{width:100%;text-align:left;padding:1.1rem 1.25rem;background:none;border:none;color:var(--text);font-size:.9rem;font-weight:600;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:1rem;font-family:inherit}
.faq-q .arrow{transition:transform .25s;color:var(--gold);flex-shrink:0}
.faq-item.open .faq-q .arrow{transform:rotate(180deg)}
.faq-a{max-height:0;overflow:hidden;transition:max-height .35s ease}
.faq-a-inner{padding:0 1.25rem 1.1rem;font-size:.85rem;color:var(--muted);line-height:1.75}
/* PLANS GRID */
.plans-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem}
.plan-card{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:2rem;position:relative;transition:transform .2s,box-shadow .2s}
.plan-card:hover{transform:translateY(-4px);box-shadow:0 12px 36px rgba(0,0,0,.35)}
.plan-card.featured{border-color:var(--gold);box-shadow:0 0 0 1px rgba(240,198,107,.3)}
.plan-badge{position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:var(--gold);color:#0a0a0a;font-size:.65rem;font-weight:800;letter-spacing:.1em;padding:.25rem .9rem;border-radius:30px}
.plan-roi{font-size:3rem;font-weight:900;color:var(--gold);line-height:1}
.plan-roi sup{font-size:1.1rem;vertical-align:top;margin-top:.4rem}
.plan-roi sub{font-size:.8rem;color:var(--muted)}
.plan-name{font-size:1.1rem;font-weight:800;margin:.5rem 0 .25rem}
.plan-dur{font-size:.78rem;color:var(--muted);margin-bottom:.75rem}
.plan-desc{font-size:.85rem;color:var(--muted);line-height:1.6;margin-bottom:1.5rem}
.plan-btn{display:block;text-align:center;padding:.85rem;border-radius:10px;font-weight:700;font-size:.88rem;transition:all .2s}
.plan-btn-gold{background:var(--gold);color:#0a0a0a}
.plan-btn-gold:hover{background:#f9d87a}
.plan-btn-out{background:transparent;border:1px solid var(--border);color:var(--text)}
.plan-btn-out:hover{border-color:var(--gold);color:var(--gold)}
/* ALERT */
.alert{padding:1rem 1.25rem;border-radius:10px;margin-bottom:1.5rem;font-size:.88rem;font-weight:600}
.alert.success{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#10b981}
.alert.error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#ef4444}
.alert.warning{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.25);color:#f59e0b}
/* FOOTER */
.vg-foot{background:var(--panel);border-top:1px solid var(--border);padding:2.5rem 0;text-align:center;color:var(--muted);font-size:.82rem;margin-top:4rem}
.vg-foot a{color:var(--muted);transition:color .2s;margin:0 .75rem}
.vg-foot a:hover{color:var(--gold)}
/* LIGHT MODE */
html.light{--navy:#f8fafc;--panel:#ffffff;--border:rgba(0,0,0,.09);--muted:#4b5a73;--text:#0f172a}
html.light body{background:#f1f5fc;color:#0f172a}
html.light .vg-nav{background:rgba(241,245,252,.97)}
html.light .vg-brand{color:#0f172a}
html.light .mob-menu{border-top-color:rgba(0,0,0,.08)}
html.light .mob-menu a{color:#4b5a73;border-bottom-color:rgba(0,0,0,.06)}
html.light .vg-foot{background:#fff;border-top-color:rgba(0,0,0,.09)}
html.light .card input,html.light .card textarea{background:rgba(0,0,0,.02);border-color:rgba(0,0,0,.12);color:#0f172a}
/* MOBILE */
@media(max-width:768px){.plans-grid{grid-template-columns:repeat(2,1fr)}.grid-2{grid-template-columns:1fr}}
@media(max-width:640px){
  .vg-links{display:none}
  .vg-ctas .btn{display:none!important}
  .mob-toggle{display:flex}
  .mob-menu{display:none;flex-direction:column;padding:1rem 0;border-top:1px solid var(--border)}
  .mob-menu.open{display:flex}
  .mob-menu a{padding:12px 20px;color:var(--muted);font-size:14px;font-weight:600;border-bottom:1px solid var(--border)}
  .mob-menu a:hover{color:var(--gold)}
  .mob-menu .btn{margin:12px 20px;text-align:center}
  .plans-grid{grid-template-columns:1fr}
}
</style>
<script>
(function(){const s=localStorage.getItem('vg_theme');if(s==='light')document.documentElement.classList.add('light');})();
</script>
</head>
<body>
<header class="vg-nav">
  <div class="vg-nav-inner">
    <a href="<?= app_url('/') ?>" class="vg-brand">Vanguard<em>GROUP</em></a>
    <nav class="vg-links">
      <a href="<?= app_url('/') ?>" <?= $activePage===''?'class="active"':'' ?>>Home</a>
      <a href="<?= app_url('/plans') ?>" <?= $activePage==='plans'?'class="active"':'' ?>>Plans</a>
      <a href="<?= app_url('/nagpur') ?>" <?= $activePage==='nagpur'?'class="active"':'' ?>>Why Nagpur</a>
      <a href="<?= app_url('/faq') ?>" <?= $activePage==='faq'?'class="active"':'' ?>>FAQ</a>
      <a href="<?= app_url('/contact') ?>" <?= $activePage==='contact'?'class="active"':'' ?>>Contact</a>
    </nav>
    <div class="vg-ctas">
      <button class="theme-tog" id="themeToggle" onclick="toggleVgTheme()" title="Toggle light / dark">🌙</button>
      <?php if ($loggedIn): ?>
        <a href="<?= app_url('/dashboard') ?>" class="btn btn-gold">My Dashboard</a>
      <?php else: ?>
        <a href="<?= app_url('/login') ?>" class="btn btn-ghost">Login</a>
        <a href="<?= app_url('/register') ?>" class="btn btn-gold">Register Free</a>
      <?php endif; ?>
    </div>
    <button class="mob-toggle" onclick="document.getElementById('vgMob').classList.toggle('open')" aria-label="Menu">☰</button>
  </div>
  <nav class="mob-menu" id="vgMob">
    <a href="<?= app_url('/') ?>">Home</a>
    <a href="<?= app_url('/plans') ?>">Investment Plans</a>
    <a href="<?= app_url('/nagpur') ?>">Why Nagpur</a>
    <a href="<?= app_url('/faq') ?>">FAQ</a>
    <a href="<?= app_url('/contact') ?>">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="<?= app_url('/dashboard') ?>" class="btn btn-gold">My Dashboard</a>
    <?php else: ?>
      <a href="<?= app_url('/login') ?>" class="btn btn-ghost">Login</a>
      <a href="<?= app_url('/register') ?>" class="btn btn-gold">Register Free →</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($f): ?><div class="wrap"><div class="alert <?= htmlspecialchars($f['type'],ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($f['message'],ENT_QUOTES,'UTF-8') ?></div></div><?php endif; ?>
<?php
}

function vg_layout_end(): void {
?>
</main>
<footer class="vg-foot">
  <div class="wrap">
    <div style="margin-bottom:.75rem">
      <strong style="color:var(--gold)">Vanguard Group</strong> &mdash; Nagpur's #1 Investment Platform
    </div>
    <div>
      <a href="<?= app_url('/') ?>">Home</a>
      <a href="<?= app_url('/plans') ?>">Plans</a>
      <a href="<?= app_url('/nagpur') ?>">Why Nagpur</a>
      <a href="<?= app_url('/contact') ?>">Contact</a>
      <a href="<?= app_url('/faq') ?>">FAQ</a>
    </div>
    <div style="margin-top:1rem">&copy; <?= date('Y') ?> Vanguard Group. All rights reserved. | Dharampeth, Nagpur 440010</div>
  </div>
</footer>
<script>
function toggleVgTheme(){
  const l=document.documentElement.classList.toggle('light');
  const b=document.getElementById('themeToggle');
  if(b)b.textContent=l?'☀':'🌙';
  localStorage.setItem('vg_theme',l?'light':'dark');
}
(function(){const b=document.getElementById('themeToggle');if(b&&document.documentElement.classList.contains('light'))b.textContent='☀';})();
</script>
</body>
</html>
<?php
}
