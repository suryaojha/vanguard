<?php
declare(strict_types=1);
if (!function_exists('db')) { require dirname(__DIR__, 2) . '/app-php/bootstrap.php'; }

/* ── Settings loader ───────────────────────────────────────── */
function hs(string $key, string $default = ''): string {
    static $c = null;
    if ($c === null) {
        $c = [];
        try {
            foreach (db()->query("SELECT `key`,`value` FROM `settings` WHERE `group` IN ('homepage','site') LIMIT 500")->fetchAll() as $r) {
                $c[$r['key']] = (string)$r['value'];
            }
        } catch (Throwable) {}
    }
    return ($c[$key] ?? '') !== '' ? $c[$key] : $default;
}

function dbStat(string $sql, mixed $fb): mixed { try { return db()->query($sql)->fetchColumn() ?: $fb; } catch (Throwable) { return $fb; } }

function dbRows(string $sql): array { try { return db()->query($sql)->fetchAll() ?: []; } catch (Throwable) { return []; } }

/* ── Content variables ─────────────────────────────────────── */
$siteName   = hs('company_name',    'Vanguard Group');
$phone      = hs('phone',           '+91 98230 00000');
$whatsapp   = hs('whatsapp',        '919823000000');
$email      = hs('email',           'invest@vanguardgroup.in');
$address    = hs('address',         'Dharampeth, Nagpur, Maharashtra 440010');
$cin        = hs('cin',             'U74110MH2019PTC000000');

$heroBadge  = hs('hero_badge',      "🏛 Nagpur's #1 Investment Platform · Est. 2019");
$heroT1     = hs('hero_title_1',    'Your Money.');
$heroT2     = hs('hero_title_2',    'Real Projects.');
$heroT3     = hs('hero_title_3',    'Guaranteed Growth.');
$heroSub    = hs('hero_subtitle',   'Vanguard Group pools retail investment into government-backed infrastructure & real estate across India — starting with Nagpur. Earn <strong>up to 18% per annum</strong>, paid monthly, with zero hidden charges.');

$msgPTitle  = hs('tagline_patience',      'Genuine Investment Takes Time.');
$msgPSub    = hs('tagline_patience_sub',  'Real wealth is built on patience, not promises. We invest in solid, government-approved assets that grow steadily — not overnight schemes that vanish. The investors who win are the ones who stay invested. Your money is working in projects that will still matter 20 years from now.');
$msgPSub2   = hs('tagline_patience_sub2', 'Consistency beats timing. ₹5,000 invested every month in a 15% plan grows to ₹1 lakh+ in just 12 months — without any market risk.');

$msgCTitle  = hs('tagline_city',      'Your City Is Growing. Now It\'s Your Turn To Grow With It.');
$msgCSub    = hs('tagline_city_sub',  'Nagpur is transforming into one of India\'s fastest-growing cities. MIHAN, Metro Phase 2, Samruddhi Corridor, Smart City Mission — ₹1 lakh crore+ in infrastructure is being invested right here. Every rupee you invest today grows with the city you call home.');

$kpiInvestors = hs('kpi_investors', '4,800+');
$kpiAum       = hs('kpi_aum',       '₹84Cr+');
$kpiReturn    = hs('kpi_return',    '18%');
$kpiPayout    = hs('kpi_payout',    '99.8%');
$kpiYears     = hs('kpi_years',     '5yr+');

$aboutTitle = hs('about_title', 'We Find. We Invest. You Earn.');
$aboutSub   = hs('about_sub',   'Not stocks. Not crypto. Real projects with real returns.');

$ctaTitle   = hs('cta_title', '₹5,000 is All You Need to Start');
$ctaSub     = hs('cta_sub',   'Join 4,800+ investors already earning monthly passive income with Vanguard Group. Registration takes 2 minutes.');

/* ── DB data ───────────────────────────────────────────────── */
$plans = dbRows("SELECT name,roi_percentage,min_amount,min_duration_months,short_description,is_featured FROM investment_plans WHERE is_active=1 AND deleted_at IS NULL ORDER BY roi_percentage LIMIT 5");
if (!$plans) $plans = [
    ['name'=>'Starter',   'roi_percentage'=>10,'min_amount'=>5000,    'min_duration_months'=>3,  'short_description'=>'Perfect for first-time investors','is_featured'=>0],
    ['name'=>'Growth',    'roi_percentage'=>12,'min_amount'=>50000,   'min_duration_months'=>6,  'short_description'=>'Build your investment portfolio','is_featured'=>1],
    ['name'=>'Premium',   'roi_percentage'=>15,'min_amount'=>200000,  'min_duration_months'=>12, 'short_description'=>'Accelerate your wealth creation','is_featured'=>0],
    ['name'=>'Elite 24M', 'roi_percentage'=>17,'min_amount'=>500000,  'min_duration_months'=>24, 'short_description'=>'High-yield long-term investment','is_featured'=>0],
    ['name'=>'Ultra 36M', 'roi_percentage'=>18,'min_amount'=>1000000, 'min_duration_months'=>36, 'short_description'=>'Maximum return, VIP benefits','is_featured'=>0],
];

$projects = dbRows("SELECT name,city,project_type AS category,description,banner_image,CONCAT(IFNULL(expected_roi_min,12),'–',IFNULL(expected_roi_max,20),'%') AS expected_return FROM featured_projects WHERE is_active=1 ORDER BY is_featured DESC,sort_order LIMIT 6");
if (!$projects) $projects = [
    ['name'=>'MIHAN Logistics Hub Phase 2','city'=>'Nagpur','category'=>'Infrastructure','description'=>'Multi-modal logistics hub co-funded by NHAI. 2.4 lakh sq.ft. warehouse complex adjacent to Nagpur airport.','banner_image'=>'','expected_return'=>'22%'],
    ['name'=>'Nagpur Metro Extension','city'=>'Nagpur','category'=>'Transport','description'=>'Phase 2 metro extension connecting Butibori industrial zone. ₹4,200 Cr approved project.','banner_image'=>'','expected_return'=>'19%'],
    ['name'=>'Smart City Township — Hingna','city'=>'Nagpur','category'=>'Real Estate','description'=>'300-acre integrated township under Smart City Mission. 4,500 residential units.','banner_image'=>'','expected_return'=>'24%'],
    ['name'=>'Pune-Nagpur Expressway Corridor','city'=>'Pune','category'=>'Highway','description'=>'NH-553 service road commercial development alongside the new expressway. 15 km stretch.','banner_image'=>'','expected_return'=>'18%'],
    ['name'=>'Amravati Industrial Zone','city'=>'Amravati','category'=>'Industrial','description'=>'Road, power & water infrastructure for new MIDC industrial zone. Government-approved.','banner_image'=>'','expected_return'=>'20%'],
    ['name'=>'Navi Mumbai Data Centre Park','city'=>'Navi Mumbai','category'=>'Technology','description'=>'10-acre data centre campus. Long-term lease with two Tier-1 tenants already signed.','banner_image'=>'','expected_return'=>'21%'],
];

$testimonials = dbRows("SELECT name AS author_name,city AS author_city,rating,review AS quote FROM testimonials WHERE is_approved=1 ORDER BY sort_order LIMIT 3");
if (!$testimonials) $testimonials = [
    ['author_name'=>'Rahul Deshmukh','author_city'=>'Nagpur','rating'=>5,'quote'=>'I invested ₹2 Lakh in the Premium Plan 14 months ago. Received monthly ROI without a single delay. Withdrawn twice — both times money in bank within 6 hours.'],
    ['author_name'=>'Priya Sharma',   'author_city'=>'Pune',  'rating'=>5,'quote'=>'My sister referred me. Joined with ₹50,000, now have referred 8 friends. Between my own ROI and referral income I earn ₹7,000+ per month passively.'],
    ['author_name'=>'Suresh Kulkarni','author_city'=>'Nagpur','rating'=>5,'quote'=>'As a retired govt employee I wanted safe, steady income. Vanguard\'s 15% plan beats FD rates 3x. KYC was done in one day. Dashboard is easy even for me.'],
];

$faqs = dbRows("SELECT question,answer FROM faqs WHERE is_active=1 ORDER BY sort_order,id LIMIT 8");
/* ── Contact-form lead capture ── */
if($_SERVER['REQUEST_METHOD']==='POST'&&!empty($_POST['lead_name'])){
 verify_csrf();
 $ln=trim((string)($_POST['lead_name']??''));$lm=preg_replace('/\D+/','',(string)($_POST['lead_mobile']??''));$le=trim((string)($_POST['lead_email']??''));$lmsg=trim((string)($_POST['lead_message']??''));
 if($ln!==''&&preg_match('/^[0-9]{10,15}$/',$lm)){
  try{db()->prepare("INSERT INTO leads(name,email,mobile,city,type,message,created_at,updated_at) VALUES(?,?,?,'Nagpur','inquiry',?,NOW(),NOW())")->execute([$ln,filter_var($le,FILTER_VALIDATE_EMAIL)?$le:null,$lm,$lmsg]);$leadSuccess=true;}catch(Throwable){}
 }
}
if (!$faqs) $faqs = [
    ['question'=>'Is my money safe with Vanguard Group?','answer'=>'Yes. Your funds are deployed into government-approved, real-asset backed projects — not stocks, derivatives or crypto. Every investment is documented with a signed agreement, and all projects have government approvals before we invest.'],
    ['question'=>'What is the minimum investment amount?','answer'=>'You can start with as little as ₹5,000 in the Starter Plan. There is no maximum limit — investors on our Elite Plan invest up to ₹50 Lakh. All plans pay monthly ROI.'],
    ['question'=>'How is my monthly ROI paid?','answer'=>'On the 1st of every month, your ROI is automatically credited to your Vanguard wallet. You can then transfer it to your bank account via NEFT/IMPS — typically arrives within 2–6 hours.'],
    ['question'=>'What documents do I need for KYC?','answer'=>'PAN card and Aadhaar card. Optionally a cancelled cheque or bank passbook for withdrawal. Upload photos in your dashboard — our team approves within 24 hours.'],
    ['question'=>'Can I withdraw my principal early?','answer'=>'Monthly ROI can be withdrawn any time — no restriction. Principal withdrawal before the plan end date may incur a 2% early exit charge. After the plan matures, 100% principal is returned.'],
    ['question'=>'How does the referral program work?','answer'=>'You get a unique referral link. When someone registers and invests using your link, you earn a commission. Commissions go up to 5 levels deep — meaning you earn from your referrals\' referrals too.'],
];

$loggedIn = !empty($_SESSION['user_id']);
$leadSuccess = false;
$csrfF = csrf_field();
$baseUrl = app_base_path();
function u(string $p): string { return app_url($p); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#080d19">
<title><?= e($siteName) ?> — Invest in India's Growth | Up to 18% Annual Returns</title>
<meta name="description" content="<?= e($siteName) ?>: Nagpur-based real asset investment platform. Government-backed projects, 18% p.a. returns, monthly payouts. 4800+ investors trust us.">
<style>
/* ── RESET ── */
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:70px}
body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:15px;line-height:1.6;background:#080d19;color:#f1f5ff}
img{max-width:100%;display:block}
a{color:inherit;text-decoration:none}
ul{list-style:none}
button{font-family:inherit;cursor:pointer}
::selection{background:rgba(240,198,107,.25)}

/* ── TOKENS ── */
:root{
  --gold:#f0c66b;--gold2:#dba83e;--navy:#080d19;--panel:#111c30;--border:rgba(255,255,255,.08);
  --muted:#9aaac4;--text:#f1f5ff;--success:#10b981;--w:min(1240px,calc(100% - 40px));
}

/* ── NAV ── */
.nav{position:sticky;top:0;z-index:999;background:rgba(8,13,25,.92);border-bottom:1px solid var(--border);backdrop-filter:blur(18px)}
.nav-inner{max-width:var(--w);margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:68px;padding:0 20px}
.nav-brand{font-size:22px;font-weight:900;letter-spacing:-.6px;display:flex;align-items:center;gap:6px}
.nav-brand em{color:var(--gold);font-style:normal;font-size:9px;letter-spacing:2.5px;margin-left:4px}
.nav-links{display:flex;align-items:center;gap:4px}
.nav-links a{padding:8px 12px;border-radius:8px;color:var(--muted);font-size:13px;font-weight:600;transition:.2s}
.nav-links a:hover{background:rgba(255,255,255,.07);color:var(--text)}
.nav-ctas{display:flex;align-items:center;gap:8px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 18px;border-radius:9px;font-size:13px;font-weight:700;border:1px solid var(--border);transition:all .2s;cursor:pointer;white-space:nowrap}
.btn-gold{background:var(--gold);color:#0a0a0a;border-color:var(--gold)}
.btn-gold:hover{background:#f9d87a;transform:translateY(-1px);box-shadow:0 6px 20px rgba(240,198,107,.3)}
.btn-ghost{background:rgba(255,255,255,.05);color:var(--text)}
.btn-ghost:hover{background:rgba(255,255,255,.1);border-color:var(--gold)}
.btn-lg{padding:14px 28px;font-size:1rem;border-radius:12px}
.mob-toggle{display:none;background:none;border:none;color:var(--text);font-size:22px;padding:8px}
.mob-menu{display:none}

/* ── CHIP ── */
.chip{display:inline-flex;align-items:center;gap:6px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.25);color:var(--gold);padding:.35rem 1rem;border-radius:30px;font-size:.72rem;font-weight:700;letter-spacing:.06em}

/* ── HERO ── */
.hero{padding:90px 0 70px;text-align:center;position:relative;overflow:hidden;border-bottom:1px solid var(--border)}
.hero::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 50% -10%,rgba(240,198,107,.07) 0%,transparent 70%);pointer-events:none}
.hero::after{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23f0c66b' fill-opacity='0.025'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/svg%3E");pointer-events:none}
.hero-inner{max-width:var(--w);margin:0 auto;padding:0 20px;position:relative;z-index:1}
.hero h1{font-size:clamp(2.4rem,6vw,4.5rem);font-weight:900;line-height:1.05;letter-spacing:-.04em;margin:.8rem 0 1.4rem}
.hero h1 .gold{color:var(--gold)}
.hero-sub{font-size:1.1rem;color:var(--muted);max-width:600px;margin:0 auto 2.5rem;line-height:1.8}
.hero-cta{display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-bottom:3rem}
.trust-row{display:flex;align-items:center;justify-content:center;gap:1.5rem;flex-wrap:wrap;font-size:.78rem;color:var(--muted)}
.trust-row span{display:flex;align-items:center;gap:.35rem}

/* ── KPI STRIP ── */
.kpi-strip{display:grid;grid-template-columns:repeat(5,1fr);border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
.kpi-cell{padding:1.75rem 1rem;text-align:center;border-right:1px solid var(--border)}
.kpi-cell:last-child{border-right:none}
.kpi-num{font-size:2rem;font-weight:900;color:var(--gold);line-height:1}
.kpi-label{font-size:.68rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-top:.4rem}

/* ── SECTION ── */
.section{padding:5rem 0}
.section-sm{padding:3.5rem 0}
.wrap{max-width:var(--w);margin:0 auto;padding:0 20px}
.section-head{margin-bottom:3rem}
.sh{font-size:clamp(1.6rem,3.5vw,2.5rem);font-weight:900;letter-spacing:-.03em;line-height:1.1}
.sh-sub{color:var(--muted);margin-top:.5rem;font-size:.95rem}

/* ── MSG: PATIENCE ── */
.msg-patience{background:linear-gradient(135deg,rgba(240,198,107,.06) 0%,rgba(37,99,235,.04) 100%);border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:5rem 0}
.msg-p-inner{max-width:900px;margin:0 auto;text-align:center;padding:0 20px}
.msg-p-quote{font-size:clamp(1.8rem,4vw,3rem);font-weight:900;line-height:1.15;letter-spacing:-.035em;margin:.75rem 0 2rem;color:#fff}
.msg-p-quote .acc{color:var(--gold)}
.msg-p-line{width:60px;height:3px;background:linear-gradient(90deg,var(--gold),transparent);margin:0 auto 2rem}
.msg-p-body{font-size:1.05rem;color:var(--muted);line-height:1.85;max-width:720px;margin:0 auto 1.5rem}
.msg-p-highlight{display:inline-flex;align-items:center;gap:.6rem;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);border-radius:30px;padding:.5rem 1.25rem;font-size:.85rem;color:#10b981;font-weight:600}

/* ── MSG: CITY ── */
.msg-city{background:rgba(240,198,107,.03);border-top:1px solid rgba(240,198,107,.1);border-bottom:1px solid rgba(240,198,107,.1);padding:5rem 0}
.msg-city-grid{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:center;max-width:var(--w);margin:0 auto;padding:0 20px}
.msg-city-left .sh{font-size:clamp(1.75rem,3.8vw,2.8rem)}
.msg-city-bullets{margin-top:1.5rem;display:flex;flex-direction:column;gap:.85rem}
.msg-city-bullets li{display:flex;gap:.85rem;font-size:.95rem;line-height:1.6}
.msg-city-bullets li .ico{color:var(--gold);font-size:.9rem;flex-shrink:0;margin-top:.2rem}
.msg-city-stats{display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-top:2rem}
.city-stat{background:rgba(240,198,107,.06);border:1px solid rgba(240,198,107,.15);border-radius:12px;padding:1.1rem}
.city-stat .n{font-size:1.6rem;font-weight:900;color:var(--gold);line-height:1}
.city-stat .l{font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-top:.3rem}
.msg-city-right{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:2rem;display:flex;flex-direction:column;gap:1.25rem}
.city-badge{display:flex;align-items:center;gap:1rem;padding:1rem;background:rgba(240,198,107,.06);border:1px solid rgba(240,198,107,.12);border-radius:12px}
.city-badge-ico{width:46px;height:46px;border-radius:12px;background:rgba(240,198,107,.12);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0}
.city-badge-txt strong{display:block;font-size:.9rem;font-weight:700;margin-bottom:.2rem}
.city-badge-txt span{font-size:.78rem;color:var(--muted)}

/* ── HOW IT WORKS ── */
.steps-row{display:grid;grid-template-columns:repeat(5,1fr);gap:1.5rem;position:relative}
.steps-row::before{content:'';position:absolute;top:28px;left:calc(10% + 28px);right:calc(10% + 28px);height:2px;background:linear-gradient(90deg,var(--gold),rgba(240,198,107,.1));z-index:0}
.step-box{text-align:center;position:relative;z-index:1;padding:0 .5rem}
.step-num{width:56px;height:56px;border-radius:50%;background:var(--navy);border:2px solid var(--gold);color:var(--gold);font-weight:900;font-size:1.1rem;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.step-box h4{font-size:.9rem;font-weight:700;margin-bottom:.35rem}
.step-box p{font-size:.78rem;color:var(--muted);line-height:1.55}

/* ── CALCULATOR ── */
.calc-wrap{background:var(--panel);border:1px solid var(--border);border-radius:18px;padding:2.5rem;max-width:900px;margin:0 auto}
.calc-grid{display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:1.5rem}
.form-group{margin-bottom:1.25rem}
.form-group label{display:block;font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.4rem}
.form-group input,.form-group select{width:100%;padding:.75rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none;transition:border .2s}
.form-group input:focus,.form-group select:focus{border-color:var(--gold)}
.form-group select option{background:#111c30}
.calc-result{background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:14px;padding:1.5rem}
.calc-line{display:flex;justify-content:space-between;padding:.65rem 0;border-bottom:1px solid var(--border);font-size:.875rem}
.calc-line:last-child{border-bottom:none;padding-bottom:0}
.calc-line.total{font-weight:800;font-size:1.05rem}
.calc-line.total .cv{color:var(--gold)}
.calc-note{margin-top:1.25rem;padding:1rem;background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.15);border-radius:9px;font-size:.8rem;color:var(--success);line-height:1.6}

/* ── PLAN CARDS ── */
.plans-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:1rem}
.plan-card{background:var(--panel);border:1px solid var(--border);border-radius:14px;padding:1.5rem;position:relative;transition:transform .2s,border-color .2s}
.plan-card:hover{transform:translateY(-4px)}
.plan-card.featured{border-color:var(--gold)}
.plan-badge{position:absolute;top:0;right:0;background:var(--gold);color:#000;font-size:.62rem;font-weight:900;padding:.25rem .7rem;border-bottom-left-radius:10px;letter-spacing:.04em}
.plan-roi{font-size:2.5rem;font-weight:900;color:var(--gold);line-height:1}
.plan-roi sup{font-size:1rem}
.plan-roi sub{font-size:.8rem;color:var(--muted);font-weight:400}
.plan-name{font-weight:800;font-size:1rem;margin:.4rem 0 .2rem}
.plan-dur{font-size:.75rem;color:var(--muted);margin-bottom:.85rem}
.plan-desc{font-size:.78rem;color:var(--muted);line-height:1.5;margin-bottom:1rem}
.plan-btn{display:block;text-align:center;padding:.65rem;border-radius:8px;font-size:.82rem;font-weight:700;border:1px solid;transition:all .2s}
.plan-btn-gold{background:var(--gold);color:#000;border-color:var(--gold)}
.plan-btn-gold:hover{background:#f9d87a;color:#000}
.plan-btn-out{border-color:rgba(240,198,107,.3);color:var(--gold)}
.plan-btn-out:hover{background:rgba(240,198,107,.1)}

/* ── PROJECT CARDS ── */
.projects-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem}
.proj-card{background:var(--panel);border:1px solid var(--border);border-radius:14px;overflow:hidden;transition:transform .2s,border-color .2s}
.proj-card:hover{transform:translateY(-4px);border-color:var(--gold)}
.proj-img{height:180px;overflow:hidden;background:linear-gradient(135deg,rgba(240,198,107,.08),rgba(37,99,235,.06));display:flex;align-items:center;justify-content:center}
.proj-img img{width:100%;height:100%;object-fit:cover}
.proj-img-ph{font-size:2.5rem;opacity:.4}
.proj-body{padding:1.25rem}
.proj-tags{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.6rem}
.tag{display:inline-block;padding:.18rem .6rem;border-radius:4px;font-size:.67rem;font-weight:700}
.tag-city{background:rgba(37,99,235,.12);color:#60a5fa}
.tag-cat{background:rgba(240,198,107,.1);color:var(--gold)}
.proj-body h3{font-size:.95rem;font-weight:700;margin-bottom:.35rem}
.proj-body p{font-size:.8rem;color:var(--muted);line-height:1.55}
.proj-footer{padding:.85rem 1.25rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}
.proj-footer small{font-size:.72rem;color:var(--muted)}
.proj-footer strong{font-size:.9rem;color:var(--gold);font-weight:800}

/* ── TRUST CARDS ── */
.trust-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem}
.trust-card{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:1.5rem;transition:border-color .2s}
.trust-card:hover{border-color:rgba(240,198,107,.3)}
.trust-icon{font-size:1.75rem;margin-bottom:.75rem}
.trust-card h4{font-size:.95rem;font-weight:700;margin-bottom:.4rem}
.trust-card p{font-size:.8rem;color:var(--muted);line-height:1.6}

/* ── TESTIMONIALS ── */
.testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.25rem}
.testi-card{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:1.5rem}
.testi-stars{color:var(--gold);letter-spacing:.1em;margin-bottom:.75rem}
.testi-quote{font-size:.875rem;color:var(--text);line-height:1.7;margin-bottom:1rem;font-style:italic}
.testi-author{display:flex;align-items:center;gap:.75rem}
.testi-av{width:40px;height:40px;border-radius:50%;background:rgba(240,198,107,.12);border:2px solid rgba(240,198,107,.3);display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--gold);font-size:.9rem;flex-shrink:0}
.testi-name{font-size:.82rem;font-weight:700}
.testi-city{font-size:.7rem;color:var(--muted)}

/* ── FAQ ── */
.faq-list{max-width:780px;margin:0 auto;display:flex;flex-direction:column;gap:.5rem}
.faq-item{background:var(--panel);border:1px solid var(--border);border-radius:10px;overflow:hidden}
.faq-q{width:100%;text-align:left;padding:1.1rem 1.25rem;background:none;border:none;color:var(--text);font-size:.9rem;font-weight:600;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:1rem;font-family:inherit}
.faq-q .arrow{transition:transform .25s;color:var(--gold);flex-shrink:0;font-style:normal}
.faq-item.open .faq-q .arrow{transform:rotate(180deg)}
.faq-a{max-height:0;overflow:hidden;transition:max-height .35s ease}
.faq-a-inner{padding:0 1.25rem 1.1rem;font-size:.85rem;color:var(--muted);line-height:1.75}

/* ── CTA BANNER ── */
.cta-banner{background:linear-gradient(135deg,rgba(240,198,107,.1) 0%,rgba(37,99,235,.06) 100%);border:1px solid rgba(240,198,107,.18);border-radius:20px;padding:4rem 2rem;text-align:center;margin:0 auto;max-width:900px}
.cta-banner h2{font-size:clamp(1.75rem,3.5vw,2.5rem);font-weight:900;margin-bottom:.75rem}
.cta-banner p{color:var(--muted);max-width:480px;margin:0 auto 2rem}
.cta-banner .trust-row{margin-top:1.75rem;font-size:.8rem}

/* ── FOOTER ── */
.footer{background:#060b17;border-top:1px solid var(--border);padding:4rem 0 2rem}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:2.5rem;margin-bottom:3rem}
.footer-brand{font-size:22px;font-weight:900;margin-bottom:.75rem}
.footer-brand em{color:var(--gold);font-style:normal;font-size:9px;letter-spacing:2.5px;margin-left:4px}
.footer-tagline{font-size:.82rem;color:var(--muted);line-height:1.6;margin-bottom:1.25rem;max-width:300px}
.footer h4{font-size:.72rem;font-weight:800;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;margin-bottom:1rem}
.footer-links{display:flex;flex-direction:column;gap:.5rem}
.footer-links a{font-size:.82rem;color:var(--muted);transition:color .2s}
.footer-links a:hover{color:var(--gold)}
.footer-contact{display:flex;flex-direction:column;gap:.6rem}
.footer-contact a{font-size:.82rem;color:var(--muted);display:flex;align-items:center;gap:.5rem;transition:color .2s}
.footer-contact a:hover{color:var(--gold)}
.footer-bottom{border-top:1px solid var(--border);padding-top:1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;font-size:.75rem;color:var(--muted)}
.footer-legal{display:flex;gap:.35rem;flex-wrap:wrap}
.footer-social{display:flex;gap:.6rem}
.social-btn{width:34px;height:34px;border-radius:8px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:.8rem;color:var(--muted);transition:all .2s}
.social-btn:hover{border-color:var(--gold);color:var(--gold)}

/* ── WHATSAPP FAB ── */
.wa-fab{position:fixed;bottom:24px;right:24px;z-index:900;width:54px;height:54px;border-radius:50%;background:#25d366;display:flex;align-items:center;justify-content:center;font-size:1.6rem;box-shadow:0 4px 20px rgba(37,211,102,.4);transition:transform .2s}
.wa-fab:hover{transform:scale(1.1)}
.scroll-top{position:fixed;bottom:88px;right:28px;z-index:900;width:40px;height:40px;border-radius:50%;background:rgba(240,198,107,.15);border:1px solid rgba(240,198,107,.3);color:var(--gold);display:none;align-items:center;justify-content:center;font-size:1.1rem;cursor:pointer;transition:all .2s}
.scroll-top:hover{background:rgba(240,198,107,.25)}

/* ── BG VARIANTS ── */
.bg-panel{background:rgba(255,255,255,.01)}
.bg-gold-tint{background:rgba(240,198,107,.02)}
.divider{border:none;border-top:1px solid var(--border)}

/* ── MARQUEE ── */
.marquee-wrap{overflow:hidden;border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:.6rem 0;background:rgba(240,198,107,.03)}
.marquee-track{display:flex;gap:2rem;width:max-content;animation:marquee 30s linear infinite}
.marquee-track span{font-size:.72rem;font-weight:700;color:var(--muted);white-space:nowrap;letter-spacing:.04em}
.marquee-track span i{color:var(--gold);margin-right:.35rem;font-style:normal}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.marquee-wrap:hover .marquee-track{animation-play-state:paused}

/* ── RESPONSIVE ── */
@media(max-width:1100px){
  .plans-grid{grid-template-columns:repeat(3,1fr)}
  .steps-row::before{display:none}
}
@media(max-width:900px){
  .kpi-strip{grid-template-columns:repeat(3,1fr)}
  .kpi-cell:nth-child(3){border-right:none}
  .kpi-cell:nth-child(4){border-top:1px solid var(--border)}
  .kpi-cell:nth-child(5){border-top:1px solid var(--border);border-right:none}
  .steps-row{grid-template-columns:repeat(3,1fr);gap:1.5rem}
  .projects-grid{grid-template-columns:repeat(2,1fr)}
  .trust-grid{grid-template-columns:repeat(2,1fr)}
  .testi-grid{grid-template-columns:repeat(2,1fr)}
  .msg-city-grid{grid-template-columns:1fr;gap:2rem}
  .plans-grid{grid-template-columns:repeat(2,1fr)}
  .footer-grid{grid-template-columns:1fr 1fr;gap:2rem}
  .calc-grid{grid-template-columns:1fr}
}
@media(max-width:640px){
  .nav-links{display:none}
  .mob-toggle{display:flex}
  .mob-menu{display:none;flex-direction:column;padding:1rem 0;border-top:1px solid var(--border)}
  .mob-menu.open{display:flex}
  .mob-menu a{padding:12px 20px;color:var(--muted);font-size:14px;font-weight:600;border-bottom:1px solid var(--border)}
  .mob-menu a:hover{color:var(--gold)}
  .mob-menu .btn{margin:12px 20px;text-align:center}
  .kpi-strip{grid-template-columns:repeat(2,1fr)}
  .kpi-cell:nth-child(2){border-right:none}
  .kpi-cell:nth-child(3){border-top:1px solid var(--border);border-right:1px solid var(--border)}
  .kpi-cell:nth-child(4){border-top:1px solid var(--border);border-right:none}
  .kpi-cell:nth-child(5){border-top:1px solid var(--border);grid-column:span 2}
  .steps-row{grid-template-columns:repeat(2,1fr)}
  .projects-grid,.trust-grid,.testi-grid,.plans-grid{grid-template-columns:1fr}
  .hero{padding:60px 0 50px}
  .section{padding:3.5rem 0}
  .section-sm{padding:2.5rem 0}
  .msg-patience,.msg-city{padding:3rem 0}
  .cta-banner{padding:2.5rem 1.25rem}
  .footer-grid{grid-template-columns:1fr}
  .hero-cta .btn-lg{width:100%;justify-content:center}
  .msg-city-stats{grid-template-columns:1fr 1fr}
}
@media(max-width:420px){
  .hero h1{font-size:2rem}
  .nav-ctas .btn-ghost{display:none}
}
</style>
</head>
<body>

<!-- ── NAVIGATION ───────────────────────────────────────── -->
<header class="nav" id="top">
  <div class="nav-inner">
    <a href="<?= u('/') ?>" class="nav-brand"><?= e($siteName) ?><em>GROUP</em></a>
    <nav class="nav-links">
      <a href="<?= u('/') ?>">Home</a>
      <a href="#plans">Plans</a>
      <a href="#projects">Projects</a>
      <a href="<?= u('/nagpur') ?>">Why Nagpur</a>
      <a href="<?= u('/faq') ?>">FAQ</a>
      <a href="<?= u('/contact') ?>">Contact</a>
    </nav>
    <div class="nav-ctas">
      <?php if ($loggedIn): ?>
        <a href="<?= u('/dashboard') ?>" class="btn btn-gold">My Dashboard</a>
      <?php else: ?>
        <a href="<?= u('/login') ?>" class="btn btn-ghost">Login</a>
        <a href="<?= u('/register') ?>" class="btn btn-gold">Register Free</a>
      <?php endif; ?>
    </div>
    <button class="mob-toggle" onclick="document.getElementById('mobMenu').classList.toggle('open')" aria-label="Menu">☰</button>
  </div>
  <nav class="mob-menu" id="mobMenu">
    <a href="<?= u('/') ?>">Home</a>
    <a href="#plans">Investment Plans</a>
    <a href="#projects">Our Projects</a>
    <a href="<?= u('/nagpur') ?>">Why Nagpur</a>
    <a href="<?= u('/faq') ?>">FAQ</a>
    <a href="<?= u('/contact') ?>">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="<?= u('/dashboard') ?>" class="btn btn-gold">My Dashboard</a>
    <?php else: ?>
      <a href="<?= u('/register') ?>" class="btn btn-gold">Register Free →</a>
    <?php endif; ?>
  </nav>
</header>

<!-- ── HERO ─────────────────────────────────────────────── -->
<section class="hero" id="hero">
  <div class="hero-inner">
    <div class="chip"><?= e($heroBadge) ?></div>
    <h1>
      <?= e($heroT1) ?><br>
      <?= e($heroT2) ?><br>
      <span class="gold"><?= e($heroT3) ?></span>
    </h1>
    <p class="hero-sub"><?= $heroSub ?></p>
    <div class="hero-cta">
      <a href="<?= u('/register') ?>" class="btn btn-gold btn-lg">Start Investing Free →</a>
      <a href="#how-it-works" class="btn btn-ghost btn-lg">See How It Works</a>
    </div>
    <div class="trust-row">
      <span>🔒 SEBI Compliant</span>
      <span>🏦 Real Asset Backed</span>
      <span>📱 Instant Withdrawal</span>
      <span>🛡 Data Encrypted</span>
      <span>📞 24×7 Support</span>
    </div>
  </div>
</section>

<!-- ── KPI STRIP ─────────────────────────────────────────── -->
<div class="kpi-strip">
  <div class="kpi-cell"><div class="kpi-num"><?= e($kpiInvestors) ?></div><div class="kpi-label">Active Investors</div></div>
  <div class="kpi-cell"><div class="kpi-num"><?= e($kpiAum) ?></div><div class="kpi-label">Assets Managed</div></div>
  <div class="kpi-cell"><div class="kpi-num"><?= e($kpiReturn) ?></div><div class="kpi-label">Max Annual Return</div></div>
  <div class="kpi-cell"><div class="kpi-num"><?= e($kpiPayout) ?></div><div class="kpi-label">On-time Payouts</div></div>
  <div class="kpi-cell"><div class="kpi-num"><?= e($kpiYears) ?></div><div class="kpi-label">Track Record</div></div>
</div>

<!-- ── MARQUEE TRUST TICKER ──────────────────────────────── -->
<div class="marquee-wrap" aria-hidden="true">
  <div class="marquee-track">
    <?php $items = ['Government-Backed Projects','Monthly ROI Payouts','KYC Verified Platform','5-Level Referral Income','NEFT/IMPS Withdrawals','Real Assets Only','Zero Hidden Charges','24×7 Support','PAN + Aadhaar Verified','Nagpur #1 Rated']; $dup = array_merge($items, $items); foreach ($dup as $item): ?><span><i>✦</i><?= e($item) ?></span><?php endforeach; ?>
  </div>
</div>

<!-- ── GENUINE INVESTMENT TAKES TIME ─────────────────────── -->
<section class="msg-patience">
  <div class="msg-p-inner">
    <div class="chip">💎 Investment Philosophy</div>
    <div class="msg-p-quote">
      "<span class="acc"><?= e($msgPTitle) ?></span>"
    </div>
    <div class="msg-p-line"></div>
    <p class="msg-p-body"><?= e($msgPSub) ?></p>
    <p class="msg-p-body" style="margin-top:.75rem;font-size:.95rem"><?= e($msgPSub2) ?></p>
    <div style="margin-top:2rem">
      <span class="msg-p-highlight">✓ Zero market risk · Real assets · Monthly payouts</span>
    </div>
  </div>
</section>

<!-- ── YOUR CITY IS GROWING ───────────────────────────────── -->
<section class="msg-city" id="nagpur">
  <div class="msg-city-grid">
    <div class="msg-city-left">
      <div class="chip">📍 Nagpur — Your City</div>
      <div class="sh" style="margin-top:.75rem"><?= e($msgCTitle) ?></div>
      <p style="color:var(--muted);margin-top:1rem;font-size:.95rem;line-height:1.75"><?= e($msgCSub) ?></p>
      <ul class="msg-city-bullets">
        <li><span class="ico">▸</span><span><strong>MIHAN</strong> — Asia's largest multimodal international hub. ₹6,000+ Cr already committed.</span></li>
        <li><span class="ico">▸</span><span><strong>Samruddhi Corridor</strong> — ₹1 lakh Cr expressway connecting Nagpur to Mumbai. Land values are surging.</span></li>
        <li><span class="ico">▸</span><span><strong>Smart City Mission</strong> + <strong>Metro Phase 2</strong> + <strong>Ring Road</strong> — three simultaneous infra booms.</span></li>
        <li><span class="ico">▸</span><span><strong>Zero Mile City</strong> — Nagpur is India's geographic center. Every highway, rail &amp; air corridor passes through.</span></li>
        <li><span class="ico">▸</span><span>35% jump in commercial real estate demand. IT &amp; ITES campuses expanding rapidly.</span></li>
      </ul>
      <div class="msg-city-stats">
        <div class="city-stat"><div class="n">₹1L Cr+</div><div class="l">Samruddhi Corridor Investment</div></div>
        <div class="city-stat"><div class="n">50K+</div><div class="l">MIHAN Jobs Created</div></div>
        <div class="city-stat"><div class="n">40%+</div><div class="l">Infra Spend Growth (5yr)</div></div>
        <div class="city-stat"><div class="n">#1</div><div class="l">MH Growth City 2024</div></div>
      </div>
    </div>
    <div class="msg-city-right">
      <div style="font-size:.7rem;font-weight:800;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;margin-bottom:.25rem">Why Invest Here?</div>
      <div class="city-badge"><div class="city-badge-ico">🏗</div><div class="city-badge-txt"><strong>MIHAN SEZ &amp; Airport</strong><span>Asia's largest multimodal hub · 2,00,000 jobs targeted</span></div></div>
      <div class="city-badge"><div class="city-badge-ico">🛤</div><div class="city-badge-txt"><strong>Samruddhi Corridor</strong><span>Nagpur–Mumbai ₹1L Cr expressway · land appreciation 3×</span></div></div>
      <div class="city-badge"><div class="city-badge-ico">🚇</div><div class="city-badge-txt"><strong>Metro Phase 2</strong><span>Butibori industrial corridor · ₹4,200 Cr approved</span></div></div>
      <div class="city-badge"><div class="city-badge-ico">🏙</div><div class="city-badge-txt"><strong>Smart City Mission</strong><span>₹955 Cr committed · 25 lakh+ population</span></div></div>
      <div class="city-badge"><div class="city-badge-ico">🏭</div><div class="city-badge-txt"><strong>Butibori MIDC</strong><span>Largest industrial zone in Vidarbha · 100% occupancy</span></div></div>
      <div style="margin-top:.5rem;padding:1rem;background:rgba(240,198,107,.06);border:1px solid rgba(240,198,107,.15);border-radius:10px;font-size:.8rem;line-height:1.6;color:var(--muted)">
        🌐 While Nagpur is our primary focus, Vanguard invests across Maharashtra, Pune, Mumbai, Hyderabad and Delhi NCR — wherever the numbers are right for our investors.
      </div>
    </div>
  </div>
</section>

<!-- ── WHO WE ARE ─────────────────────────────────────────── -->
<section class="section bg-panel" style="border-top:1px solid var(--border)">
  <div class="wrap">
    <div class="section-head" style="text-align:center">
      <div class="chip" style="margin-bottom:.75rem">About <?= e($siteName) ?></div>
      <div class="sh"><?= e($aboutTitle) ?></div>
      <div class="sh-sub"><?= e($aboutSub) ?></div>
    </div>
    <div class="trust-grid">
      <div class="trust-card"><div class="trust-icon">🏗</div><h4>We Identify Projects</h4><p>Our team identifies high-yield, government-approved infrastructure and real-estate projects across India — roads, townships, industrial zones — before they go mainstream.</p></div>
      <div class="trust-card"><div class="trust-icon">💰</div><h4>You Invest, We Deploy</h4><p>Your deposit is pooled with thousands of investors and deployed into these projects. No stock market risk, no crypto volatility — just real assets with predictable returns.</p></div>
      <div class="trust-card"><div class="trust-icon">📅</div><h4>Monthly ROI to Your Wallet</h4><p>Returns are credited to your Vanguard wallet every month — automatically. Withdraw any time to your bank account via NEFT/IMPS within 24 hours.</p></div>
      <div class="trust-card"><div class="trust-icon">🌳</div><h4>Referral Income Layer</h4><p>Refer friends and earn 5-level deep commission every time they invest. Build passive income on top of your own ROI — completely automated.</p></div>
      <div class="trust-card"><div class="trust-icon">🪪</div><h4>KYC-Verified Platform</h4><p>PAN + Aadhaar verified before any investment. This protects every investor on the platform and keeps Vanguard compliant with Indian financial regulations.</p></div>
      <div class="trust-card"><div class="trust-icon">📊</div><h4>Full Transparency Dashboard</h4><p>Your personal dashboard shows every rupee invested, every rupee earned, all transactions, wallet balances, and your complete referral tree — live.</p></div>
    </div>
  </div>
</section>

<!-- ── HOW IT WORKS ───────────────────────────────────────── -->
<section class="section-sm" id="how-it-works" style="border-top:1px solid var(--border)">
  <div class="wrap">
    <div class="section-head" style="text-align:center">
      <div class="sh">Start Earning in 5 Simple Steps</div>
      <div class="sh-sub">From ₹5,000 to ₹50 Lakh — fully online, fully automated</div>
    </div>
    <div class="steps-row">
      <div class="step-box"><div class="step-num">1</div><h4>Register Free</h4><p>Create account with email & mobile. No documents at this stage.</p></div>
      <div class="step-box"><div class="step-num">2</div><h4>Complete KYC</h4><p>Upload PAN + Aadhaar. Approved within 24 hours by our team.</p></div>
      <div class="step-box"><div class="step-num">3</div><h4>Choose Plan</h4><p>Pick 3–36 month plans. See projected monthly earnings before you invest.</p></div>
      <div class="step-box"><div class="step-num">4</div><h4>Deposit Funds</h4><p>Pay via UPI, NEFT or bank transfer. Instant confirmation.</p></div>
      <div class="step-box"><div class="step-num">5</div><h4>Earn Monthly</h4><p>ROI auto-credited to wallet every month. Withdraw to bank any time.</p></div>
    </div>
  </div>
</section>

<!-- ── INVESTMENT CALCULATOR ──────────────────────────────── -->
<section class="section" style="background:rgba(37,99,235,.02);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="wrap">
    <div class="calc-wrap">
      <div style="text-align:center">
        <div class="sh">Investment Return Calculator</div>
        <div class="sh-sub">See exactly how much you'll earn before investing</div>
      </div>
      <div class="calc-grid">
        <div>
          <div class="form-group"><label>Investment Amount (₹)</label><input type="number" id="cAmount" value="100000" min="5000" step="5000" oninput="calc()"></div>
          <div class="form-group"><label>Annual Return Rate</label>
            <select id="cRate" onchange="calc()">
              <option value="10">10% p.a. — Starter Plan (3 months)</option>
              <option value="12">12% p.a. — Growth Plan (6 months)</option>
              <option value="15" selected>15% p.a. — Premium Plan (12 months)</option>
              <option value="17">17% p.a. — Elite Plan (24 months)</option>
              <option value="18">18% p.a. — Ultra Plan (36 months)</option>
            </select>
          </div>
          <div class="form-group"><label>Investment Duration</label>
            <select id="cMonths" onchange="calc()">
              <option value="3">3 months</option>
              <option value="6">6 months</option>
              <option value="12" selected>12 months</option>
              <option value="24">24 months</option>
              <option value="36">36 months</option>
            </select>
          </div>
          <a href="<?= u('/register') ?>" class="btn btn-gold" style="display:flex;width:100%;margin-top:.5rem;padding:14px">Invest This Amount →</a>
        </div>
        <div class="calc-result">
          <div style="margin-bottom:1rem;font-weight:700;font-size:.82rem;color:var(--muted);letter-spacing:.06em">YOUR PROJECTED RETURNS</div>
          <div class="calc-line"><span>Principal Amount</span><span class="cv" id="rPrincipal">₹1,00,000</span></div>
          <div class="calc-line"><span>Monthly ROI</span><span style="color:var(--success)" id="rMonthly">₹1,250</span></div>
          <div class="calc-line"><span>Total ROI Earned</span><span style="color:var(--success)" id="rTotal">₹15,000</span></div>
          <div class="calc-line total"><span>Total Payout</span><span class="cv" id="rPayout">₹1,15,000</span></div>
          <div class="calc-note">✓ ROI credited to wallet <strong>every month</strong><br>✓ Principal returned at plan end<br>✓ Withdraw anytime — no lock penalty on ROI</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── INVESTMENT PLANS ───────────────────────────────────── -->
<section class="section" id="plans">
  <div class="wrap">
    <div class="section-head" style="text-align:center">
      <div class="sh">Choose Your Investment Plan</div>
      <div class="sh-sub">Start with ₹5,000 · Scale to ₹50 Lakh · All plans pay monthly</div>
    </div>
    <div class="plans-grid">
      <?php foreach ($plans as $i => $p): $featured = !empty($p['is_featured']) || $i === 1; ?>
      <div class="plan-card <?= $featured ? 'featured' : '' ?>">
        <?php if ($featured): ?><div class="plan-badge">POPULAR</div><?php endif; ?>
        <div class="plan-roi"><sup>%</sup><?= e((string)($p['roi_percentage'] ?? 15)) ?><sub> p.a.</sub></div>
        <div class="plan-name"><?= e($p['name'] ?? 'Plan') ?></div>
        <div class="plan-dur"><?= (int)($p['min_duration_months'] ?? 12) ?> months · Min ₹<?= number_format((float)($p['min_amount'] ?? 5000)) ?></div>
        <div class="plan-desc"><?= e($p['short_description'] ?? 'Earn monthly returns on your investment.') ?></div>
        <a href="<?= u('/register') ?>" class="plan-btn <?= $featured ? 'plan-btn-gold' : 'plan-btn-out' ?>">Invest Now →</a>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:2rem">
      <a href="<?= u('/plans') ?>" class="btn btn-ghost btn-lg">View All Plans →</a>
    </div>
  </div>
</section>

<!-- ── FEATURED PROJECTS ──────────────────────────────────── -->
<section class="section bg-panel" id="projects" style="border-top:1px solid var(--border)">
  <div class="wrap">
    <div class="section-head">
      <div class="chip" style="margin-bottom:.6rem">Where Your Money Works</div>
      <div class="sh">Real Projects. Real Returns.</div>
      <div class="sh-sub">These are the actual infrastructure &amp; real-estate projects Vanguard invests in</div>
    </div>
    <div class="projects-grid">
      <?php foreach ($projects as $p): ?>
      <div class="proj-card">
        <div class="proj-img">
          <?php if (!empty($p['banner_image'])): ?>
            <img src="<?= e($p['banner_image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          <?php else: ?>
            <div class="proj-img-ph">🏗</div>
          <?php endif; ?>
        </div>
        <div class="proj-body">
          <div class="proj-tags">
            <span class="tag tag-city"><?= e($p['city'] ?? 'Nagpur') ?></span>
            <span class="tag tag-cat"><?= e($p['category'] ?? 'Infrastructure') ?></span>
          </div>
          <h3><?= e($p['name']) ?></h3>
          <p><?= e(mb_substr($p['description'] ?? '', 0, 100)) ?><?= mb_strlen($p['description'] ?? '') > 100 ? '…' : '' ?></p>
        </div>
        <div class="proj-footer"><small>Expected return</small><strong><?= e($p['expected_return'] ?? '20%') ?></strong></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:2rem">
      <a href="<?= u('/featured-projects') ?>" class="btn btn-ghost btn-lg">View All Projects →</a>
    </div>
  </div>
</section>

<!-- ── TESTIMONIALS ───────────────────────────────────────── -->
<section class="section" style="border-top:1px solid var(--border)">
  <div class="wrap">
    <div class="section-head" style="text-align:center">
      <div class="sh">What Our Investors Say</div>
      <div class="sh-sub"><?= e($kpiInvestors) ?> investors across India trust <?= e($siteName) ?></div>
    </div>
    <div class="testi-grid">
      <?php foreach ($testimonials as $t): ?>
      <div class="testi-card">
        <div class="testi-stars"><?= str_repeat('★', (int)($t['rating'] ?? 5)) ?></div>
        <p class="testi-quote">"<?= e($t['quote'] ?? '') ?>"</p>
        <div class="testi-author">
          <div class="testi-av"><?= strtoupper(substr((string)($t['author_name'] ?? 'U'), 0, 1)) ?></div>
          <div><div class="testi-name"><?= e($t['author_name'] ?? '') ?></div><div class="testi-city"><?= e($t['author_city'] ?? '') ?></div></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── FAQ ───────────────────────────────────────────────── -->
<section class="section bg-panel" style="border-top:1px solid var(--border)">
  <div class="wrap">
    <div class="section-head" style="text-align:center">
      <div class="sh">Frequently Asked Questions</div>
      <div class="sh-sub">Everything you need to know before investing</div>
    </div>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $f): ?>
      <div class="faq-item" id="faq<?= $i ?>">
        <button class="faq-q" onclick="toggleFaq(<?= $i ?>)" aria-expanded="false">
          <?= e($f['question']) ?><i class="arrow">▾</i>
        </button>
        <div class="faq-a" id="fa<?= $i ?>">
          <div class="faq-a-inner"><?= e($f['answer']) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:2rem">
      <a href="<?= u('/faq') ?>" class="btn btn-ghost btn-lg">View All FAQs →</a>
    </div>
  </div>
</section>

<!-- ── CONTACT / LEAD FORM ────────────────────────────────── -->
<section class="section" style="border-top:1px solid var(--border)" id="contact">
  <div class="wrap">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start">
      <div>
        <div class="chip" style="margin-bottom:.75rem">📞 Get In Touch</div>
        <div class="sh" style="margin-bottom:1rem">Have Questions?<br>Talk to Our Team.</div>
        <p style="color:var(--muted);font-size:.95rem;line-height:1.75;margin-bottom:2rem">Our investment advisors are available 6 days a week to answer your questions about plans, KYC, payouts or anything else.</p>
        <div style="display:flex;flex-direction:column;gap:1rem">
          <a href="tel:<?= e(preg_replace('/\s+/','',$phone)) ?>" style="display:flex;align-items:center;gap:.85rem;color:var(--muted);font-size:.9rem"><span style="width:40px;height:40px;border-radius:10px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0">📞</span><?= e($phone) ?></a>
          <a href="mailto:<?= e($email) ?>" style="display:flex;align-items:center;gap:.85rem;color:var(--muted);font-size:.9rem"><span style="width:40px;height:40px;border-radius:10px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0">✉</span><?= e($email) ?></a>
          <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" style="display:flex;align-items:center;gap:.85rem;color:var(--muted);font-size:.9rem"><span style="width:40px;height:40px;border-radius:10px;background:rgba(37,211,102,.1);border:1px solid rgba(37,211,102,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0">💬</span>WhatsApp Us</a>
          <div style="display:flex;align-items:flex-start;gap:.85rem;color:var(--muted);font-size:.9rem"><span style="width:40px;height:40px;border-radius:10px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:.1rem">📍</span><?= e($address) ?></div>
        </div>
      </div>
      <div style="background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:2rem">
        <?php if (!empty($leadSuccess)): ?>
          <div style="text-align:center;padding:2rem 1rem">
            <div style="font-size:2.5rem;margin-bottom:1rem">✅</div>
            <div style="font-size:1.1rem;font-weight:700;margin-bottom:.5rem">Message Received!</div>
            <p style="color:var(--muted);font-size:.88rem">Our team will contact you within 24 hours.</p>
          </div>
        <?php else: ?>
          <div style="font-weight:700;margin-bottom:1.25rem">Send Us an Enquiry</div>
          <form method="post" action="<?= u('/') ?>#contact">
            <?= $csrfF ?>
            <div style="margin-bottom:1rem"><label style="display:block;font-size:.72rem;font-weight:700;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:.4rem">Your Name *</label><input type="text" name="lead_name" required placeholder="Rahul Sharma" style="width:100%;padding:.7rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none"></div>
            <div style="margin-bottom:1rem"><label style="display:block;font-size:.72rem;font-weight:700;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:.4rem">Mobile Number *</label><input type="tel" name="lead_mobile" required placeholder="9823000000" inputmode="numeric" style="width:100%;padding:.7rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none"></div>
            <div style="margin-bottom:1rem"><label style="display:block;font-size:.72rem;font-weight:700;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:.4rem">Email (optional)</label><input type="email" name="lead_email" placeholder="rahul@example.com" style="width:100%;padding:.7rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none"></div>
            <div style="margin-bottom:1.25rem"><label style="display:block;font-size:.72rem;font-weight:700;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:.4rem">Message</label><textarea name="lead_message" rows="3" placeholder="I'd like to know more about..." style="width:100%;padding:.7rem 1rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:9px;color:var(--text);font:inherit;font-size:.9rem;outline:none;resize:vertical"></textarea></div>
            <button type="submit" class="btn btn-gold" style="width:100%;padding:14px">Send Enquiry →</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<style>@media(max-width:640px){#contact .wrap>div{grid-template-columns:1fr!important}}</style>

<!-- ── CTA BANNER ─────────────────────────────────────────── -->
<section class="section-sm">
  <div class="wrap">
    <div class="cta-banner">
      <div class="chip" style="margin-bottom:1rem">Start Today — Free Registration</div>
      <h2><?= e($ctaTitle) ?></h2>
      <p><?= e($ctaSub) ?></p>
      <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
        <a href="<?= u('/register') ?>" class="btn btn-gold btn-lg">Create Free Account →</a>
        <a href="<?= u('/contact') ?>" class="btn btn-ghost btn-lg">Talk to Us First</a>
      </div>
      <div class="trust-row">
        <span>✓ No registration fee</span>
        <span>✓ No hidden charges</span>
        <span>✓ Cancel anytime</span>
      </div>
    </div>
  </div>
</section>

<!-- ── FOOTER ─────────────────────────────────────────────── -->
<footer class="footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="footer-brand"><?= e($siteName) ?><em>GROUP</em></div>
        <p class="footer-tagline">Nagpur-first investment platform. Government-backed real assets, monthly ROI payouts, and 5-level referral income. Trusted by 4,800+ investors since 2019.</p>
        <div class="footer-contact">
          <a href="tel:<?= e(preg_replace('/\s+/','',$phone)) ?>">📞 <?= e($phone) ?></a>
          <a href="mailto:<?= e($email) ?>">✉ <?= e($email) ?></a>
          <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">💬 WhatsApp Us</a>
          <span style="font-size:.78rem;color:var(--muted);display:flex;gap:.5rem">📍 <?= e($address) ?></span>
        </div>
      </div>
      <div>
        <h4>Invest</h4>
        <div class="footer-links">
          <a href="<?= u('/plans') ?>">Investment Plans</a>
          <a href="<?= u('/register') ?>">Start Investing</a>
          <a href="<?= u('/login') ?>">Login</a>
          <a href="<?= u('/dashboard') ?>">Dashboard</a>
        </div>
      </div>
      <div>
        <h4>Company</h4>
        <div class="footer-links">
          <a href="<?= u('/about') ?>">About Us</a>
          <a href="<?= u('/nagpur') ?>">Why Nagpur</a>
          <a href="<?= u('/featured-projects') ?>">Our Projects</a>
          <a href="<?= u('/blog') ?>">News & Articles</a>
        </div>
      </div>
      <div>
        <h4>Support</h4>
        <div class="footer-links">
          <a href="<?= u('/faq') ?>">FAQ</a>
          <a href="<?= u('/contact') ?>">Contact Us</a>
          <a href="#" onclick="return false">Privacy Policy</a>
          <a href="#" onclick="return false">Terms & Conditions</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <div>
        <div>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</div>
        <div class="footer-legal" style="margin-top:.3rem">
          <?php if ($cin): ?><span>CIN: <?= e($cin) ?></span><?php endif; ?>
        </div>
        <div style="margin-top:.4rem;font-size:.7rem;color:rgba(154,170,196,.6)">Investment involves risk. Please read all plan documents carefully before investing. Past performance does not guarantee future returns.</div>
      </div>
      <div class="footer-social">
        <a href="#" class="social-btn" title="WhatsApp">W</a>
        <a href="#" class="social-btn" title="Telegram">T</a>
        <a href="#" class="social-btn" title="Instagram">I</a>
        <a href="#" class="social-btn" title="Facebook">F</a>
      </div>
    </div>
  </div>
</footer>

<!-- ── FLOATING BUTTONS ───────────────────────────────────── -->
<a href="https://wa.me/<?= e($whatsapp) ?>?text=Hi%20<?= rawurlencode($siteName) ?>%2C%20I%27d%20like%20to%20know%20more%20about%20investing." class="wa-fab" target="_blank" rel="noopener" title="WhatsApp">💬</a>
<button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">↑</button>

<script>
// Counter animation
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-count]').forEach(el => {
    const target = parseInt(el.dataset.count);
    let cur = 0;
    const step = Math.ceil(target / 60);
    const timer = setInterval(() => {
      cur = Math.min(cur + step, target);
      el.textContent = cur.toLocaleString('en-IN');
      if (cur >= target) clearInterval(timer);
    }, 25);
  });
});

// Scroll reveal
const sr = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.style.opacity = '1';
      e.target.style.transform = 'translateY(0)';
    }
  });
}, {threshold:.08});
document.querySelectorAll('.proj-card,.trust-card,.plan-card,.testi-card,.city-stat,.step-box,.city-badge').forEach(el => {
  el.style.opacity = '0';
  el.style.transform = 'translateY(22px)';
  el.style.transition = 'opacity .4s ease, transform .4s ease';
  sr.observe(el);
});

// Scroll-to-top button
const stBtn = document.getElementById('scrollTop');
window.addEventListener('scroll', () => {
  stBtn.style.display = window.scrollY > 400 ? 'flex' : 'none';
});

// Calculator
function fmt(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
function calc() {
  const amount  = parseFloat(document.getElementById('cAmount').value) || 0;
  const rate    = parseFloat(document.getElementById('cRate').value) / 100;
  const months  = parseInt(document.getElementById('cMonths').value);
  const monthly = amount * rate / 12;
  const total   = monthly * months;
  const payout  = amount + total;
  document.getElementById('rPrincipal').textContent = fmt(amount);
  document.getElementById('rMonthly').textContent   = fmt(monthly);
  document.getElementById('rTotal').textContent     = fmt(total);
  document.getElementById('rPayout').textContent    = fmt(payout);
}
calc();

// FAQ accordion
function toggleFaq(i) {
  const item = document.getElementById('faq' + i);
  const ans  = document.getElementById('fa' + i);
  const isOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item').forEach(it => {
    it.classList.remove('open');
    it.querySelector('.faq-a').style.maxHeight = '0';
    it.querySelector('.faq-q').setAttribute('aria-expanded','false');
  });
  if (!isOpen) {
    item.classList.add('open');
    ans.style.maxHeight = ans.scrollHeight + 'px';
    item.querySelector('.faq-q').setAttribute('aria-expanded','true');
  }
}
</script>
</body>
</html>
