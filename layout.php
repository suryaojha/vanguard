<?php
declare(strict_types=1);
if (!function_exists('db')) { require __DIR__ . '/bootstrap.php'; }

function vg_layout_start(string $title, string $activePage = ''): void {
    $loggedIn = !empty($_SESSION['user_id']);
    $f = take_flash();
    $siteName = 'Vanguard';
    function ulu(string $p): string { return app_url($p); }
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<script>(function(){var t=localStorage.getItem('vg_theme')||'light';document.documentElement.setAttribute('data-theme',t)})();</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#f7f9fc" id="metaThemeColor">
<title><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?> | Vanguard Group</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:15px;line-height:1.6;background:var(--bg);color:var(--text);min-height:100vh;padding-left:240px;transition:background .3s,color .3s}
img{max-width:100%;display:block}a{color:inherit;text-decoration:none}button{font-family:inherit;cursor:pointer}
:root{
  --bg:#f7f9fc;--bg2:#fff;--panel:#fff;--panel2:#f1f5fb;
  --text:#0f172a;--muted:#5a6a85;--subtle:#94a3b8;
  --border:rgba(0,0,0,.09);--border2:rgba(0,0,0,.05);
  --gold:#c8973a;--gold-light:rgba(200,151,58,.12);--gold-border:rgba(200,151,58,.3);
  --navy:#0f172a;--success:#059669;--error:#dc2626;--warn:#d97706;--blue:#2563eb;
  --shadow:0 2px 16px rgba(0,0,0,.08);--shadow-lg:0 8px 40px rgba(0,0,0,.12);
  --w:min(1200px,calc(100% - 40px));
}
[data-theme="dark"]{
  --bg:#080d19;--bg2:#0a1020;--panel:#111c30;--panel2:#0e1829;
  --text:#f1f5ff;--muted:#9aaac4;--subtle:#5a6a85;
  --border:rgba(255,255,255,.08);--border2:rgba(255,255,255,.04);
  --gold:#f0c66b;--gold-light:rgba(240,198,107,.1);--gold-border:rgba(240,198,107,.25);
  --shadow:0 2px 20px rgba(0,0,0,.4);--shadow-lg:0 8px 50px rgba(0,0,0,.5);
}
/* SIDEBAR */
.sidebar{position:fixed;left:0;top:0;height:100%;width:240px;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;z-index:1000;overflow-y:auto;overflow-x:hidden}
.sb-top{padding:1.1rem 1rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);flex-shrink:0;gap:.5rem}
.sb-brand{font-size:1.05rem;font-weight:900;letter-spacing:-.04em;color:var(--text);text-decoration:none;line-height:1.1;display:flex;flex-direction:column}
.sb-brand em{color:var(--gold);font-style:normal;font-size:6px;letter-spacing:2.5px;font-weight:800}
.sb-close{display:none;background:none;border:none;color:var(--muted);cursor:pointer;font-size:1rem;padding:.25rem .4rem;border-radius:6px;line-height:1;flex-shrink:0}
.sb-close:hover{color:var(--text);background:var(--panel2)}
.sb-nav{padding:.5rem 0;flex:1}
.sb-link{display:flex;align-items:center;gap:.65rem;padding:.62rem 1rem;color:var(--muted);font-size:.85rem;font-weight:600;transition:.15s;text-decoration:none;border-left:2px solid transparent}
.sb-link:hover{background:var(--gold-light);color:var(--gold)}
.sb-link.sb-active{background:var(--gold-light);color:var(--gold);border-left-color:var(--gold)}
.sb-link svg{flex-shrink:0;width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sb-divider{height:1px;background:var(--border);margin:.4rem .9rem}
.sb-bottom{padding:.8rem 1rem;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:.55rem;flex-shrink:0}
.sb-theme{display:flex;align-items:center;gap:.55rem;padding:.52rem .8rem;background:var(--panel2);border:1px solid var(--border);border-radius:9px;color:var(--muted);font-size:.8rem;font-weight:600;cursor:pointer;transition:.15s;width:100%;font-family:inherit;text-align:left}
.sb-theme:hover{border-color:var(--gold-border);color:var(--text)}
.sb-theme svg{flex-shrink:0;width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999;backdrop-filter:blur(2px)}
.sidebar-overlay.open{display:block}
.mob-topbar{display:none;position:sticky;top:0;z-index:900;background:var(--bg2);border-bottom:1px solid var(--border);padding:.65rem 1rem;align-items:center;justify-content:space-between;box-shadow:var(--shadow)}
.mob-brand{font-weight:900;font-size:1rem;color:var(--text);letter-spacing:-.04em;line-height:1.1;display:flex;flex-direction:column}
.mob-brand em{color:var(--gold);font-style:normal;font-size:6px;letter-spacing:2px}
.mob-open,.mob-theme-btn{background:none;border:none;cursor:pointer;padding:.45rem;border-radius:7px;color:var(--text);display:flex;align-items:center}
.mob-open:hover,.mob-theme-btn:hover{background:var(--panel2)}
.mob-open svg,.mob-theme-btn svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
@media(max-width:900px){
  body{padding-left:0}
  .sidebar{transform:translateX(-100%);transition:transform .28s cubic-bezier(.4,0,.2,1);box-shadow:var(--shadow-lg)}
  .sidebar.open{transform:translateX(0)}
  .sb-close{display:flex}
  .mob-topbar{display:flex}
}
/* BUTTONS */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 18px;border-radius:9px;font-size:13px;font-weight:700;border:1px solid var(--border);transition:all .2s;cursor:pointer;white-space:nowrap}
.btn-gold{background:var(--gold);color:#fff;border-color:var(--gold)}
.btn-gold:hover{opacity:.9;transform:translateY(-1px)}
[data-theme="dark"] .btn-gold{color:#0a0a0a}
.btn-ghost{background:transparent;color:var(--text)}
.btn-ghost:hover{background:var(--panel2);border-color:var(--gold-border)}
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
.card input,.card textarea,.card select{width:100%;padding:.7rem 1rem;background:var(--panel2);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none}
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
.vg-foot{background:var(--bg2);border-top:1px solid var(--border);padding:2.5rem 0;text-align:center;color:var(--muted);font-size:.82rem;margin-top:4rem}
[data-theme="dark"] .vg-foot{background:#060b17}
.vg-foot a{color:var(--muted);transition:color .2s;margin:0 .75rem}
.vg-foot a:hover{color:var(--gold)}
/* RESPONSIVE */
@media(max-width:768px){.plans-grid{grid-template-columns:repeat(2,1fr)}.grid-2{grid-template-columns:1fr}}
@media(max-width:640px){.plans-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sb-top">
    <a href="<?= app_url('/') ?>" class="sb-brand">Vanguard<em>GROUP</em></a>
    <button class="sb-close" onclick="closeSidebar()" aria-label="Close">✕</button>
  </div>
  <nav class="sb-nav">
    <a href="<?= app_url('/') ?>" class="sb-link <?= $activePage===''?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>Home
    </a>
    <a href="<?= app_url('/plans') ?>" class="sb-link <?= $activePage==='plans'?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>Investment Plans
    </a>
    <div class="sb-divider"></div>
    <a href="<?= app_url('/nagpur') ?>" class="sb-link <?= $activePage==='nagpur'?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>Why Nagpur
    </a>
    <a href="<?= app_url('/about') ?>" class="sb-link <?= $activePage==='about'?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>About Us
    </a>
    <a href="<?= app_url('/faq') ?>" class="sb-link <?= $activePage==='faq'?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>FAQ
    </a>
    <a href="<?= app_url('/contact') ?>" class="sb-link <?= $activePage==='contact'?'sb-active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.65a19.79 19.79 0 01-3.07-8.63A2 2 0 012 .93h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 8.09a16 16 0 006 6z"/></svg>Contact
    </a>
  </nav>
  <div class="sb-bottom">
    <button class="sb-theme" id="themeToggle" onclick="toggleVgTheme()">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
      <span id="themeTxt">Light mode</span>
    </button>
    <?php if ($loggedIn): ?>
      <a href="<?= app_url('/dashboard') ?>" class="btn btn-gold" style="justify-content:center">My Dashboard</a>
    <?php else: ?>
      <a href="<?= app_url('/login') ?>" class="btn btn-ghost" style="justify-content:center">Login</a>
      <a href="<?= app_url('/register') ?>" class="btn btn-gold" style="justify-content:center">Register Free</a>
    <?php endif; ?>
  </div>
</aside>
<div class="sidebar-overlay" id="sbOverlay" onclick="closeSidebar()"></div>
<div class="mob-topbar">
  <button class="mob-open" onclick="openSidebar()" aria-label="Menu">
    <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <a href="<?= app_url('/') ?>" class="mob-brand">Vanguard<em>GROUP</em></a>
  <button class="mob-theme-btn" onclick="toggleVgTheme()" aria-label="Toggle theme">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
  </button>
</div>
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
function openSidebar(){document.getElementById('sidebar').classList.add('open');document.getElementById('sbOverlay').classList.add('open');document.body.style.overflow='hidden'}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sbOverlay').classList.remove('open');document.body.style.overflow=''}
function _applyVgTheme(t){
  document.documentElement.setAttribute('data-theme',t);
  const lbl=document.getElementById('themeTxt');if(lbl)lbl.textContent=t==='dark'?'Dark mode':'Light mode';
  const mc=document.getElementById('metaThemeColor');if(mc)mc.setAttribute('content',t==='dark'?'#080d19':'#f7f9fc');
}
function toggleVgTheme(){
  const cur=document.documentElement.getAttribute('data-theme')||'light';
  const next=cur==='dark'?'light':'dark';
  _applyVgTheme(next);localStorage.setItem('vg_theme',next);
}
document.addEventListener('DOMContentLoaded',()=>_applyVgTheme(document.documentElement.getAttribute('data-theme')||'light'));
</script>
</body>
</html>
<?php
}
