@extends('layouts.app')

@section('title', 'Vanguard Group — Invest in India\'s Growth | Up to 18% Annual Returns')
@section('meta_description', 'Vanguard Group: Nagpur-based real asset investment platform. Government-backed projects, 18% p.a. returns, monthly payouts. 4800+ investors trust us.')

@push('styles')
<style>
/* ---- RESET EXTRAS ---- */
.container-wide { max-width:1300px; margin:0 auto; padding:0 1.5rem; }
.section { padding:5rem 0; }
.section-sm { padding:3rem 0; }
.gold { color:var(--gold); }
.chip { display:inline-block; background:rgba(201,168,76,0.12); border:1px solid rgba(201,168,76,0.25); color:var(--gold); padding:.3rem .85rem; border-radius:20px; font-size:.75rem; font-weight:700; letter-spacing:.05em; }

/* ---- HERO ---- */
.hero {
    padding:6rem 0 5rem;
    background: radial-gradient(ellipse 80% 60% at 50% -10%, rgba(201,168,76,0.08) 0%, transparent 70%);
    text-align:center;
    border-bottom:1px solid var(--border);
    position:relative;
    overflow:hidden;
}
.hero::before {
    content:'';
    position:absolute; inset:0;
    background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c9a84c' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events:none;
}
.hero h1 { font-size:clamp(2.2rem,5.5vw,4rem); font-weight:900; line-height:1.08; letter-spacing:-.035em; margin:.75rem 0 1.25rem; }
.hero-sub { font-size:1.1rem; color:var(--text-muted); max-width:580px; margin:0 auto 2.25rem; line-height:1.75; }
.hero-cta { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; margin-bottom:3rem; }
.btn-lg { padding:.9rem 2.25rem; font-size:1rem; border-radius:10px; font-weight:700; display:inline-flex; align-items:center; gap:.5rem; cursor:pointer; border:none; transition:all .2s; text-decoration:none; }
.btn-gold { background:var(--gold); color:#000; }
.btn-gold:hover { background:#e8c97a; transform:translateY(-2px); box-shadow:0 8px 25px rgba(201,168,76,.35); color:#000; }
.btn-glass { background:rgba(255,255,255,.06); border:1px solid var(--border); color:var(--text); }
.btn-glass:hover { border-color:var(--gold); color:var(--gold); }

/* trust row */
.trust-row { display:flex; align-items:center; justify-content:center; gap:2rem; flex-wrap:wrap; font-size:.82rem; color:var(--text-muted); }
.trust-row span { display:flex; align-items:center; gap:.4rem; }

/* ---- KPI STRIP ---- */
.kpi-strip { display:grid; grid-template-columns:repeat(5,1fr); gap:0; border-top:1px solid var(--border); border-bottom:1px solid var(--border); }
.kpi-cell { padding:1.75rem 1rem; text-align:center; border-right:1px solid var(--border); }
.kpi-cell:last-child { border-right:none; }
.kpi-num { font-size:2rem; font-weight:900; color:var(--gold); line-height:1; }
.kpi-label { font-size:.7rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:.06em; margin-top:.4rem; }

/* ---- HOW IT WORKS ---- */
.steps-row { display:grid; grid-template-columns:repeat(5,1fr); gap:0; position:relative; }
.steps-row::before { content:''; position:absolute; top:28px; left:10%; right:10%; height:2px; background:linear-gradient(90deg,var(--gold),rgba(201,168,76,.2)); z-index:0; }
.step-box { text-align:center; padding:0 1rem; position:relative; z-index:1; }
.step-num { width:56px; height:56px; border-radius:50%; background:var(--dark-mid); border:2px solid var(--gold); color:var(--gold); font-weight:900; font-size:1.1rem; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem; }
.step-box h4 { font-size:.9rem; font-weight:700; margin-bottom:.35rem; }
.step-box p { font-size:.78rem; color:var(--text-muted); line-height:1.5; }

/* ---- CARDS ---- */
.card-grid-3 { display:grid; grid-template-columns:repeat(3,1fr); gap:1.5rem; }
.card-grid-2 { display:grid; grid-template-columns:repeat(2,1fr); gap:1.5rem; }
.inv-card { background:var(--dark-card); border:1px solid var(--border); border-radius:14px; overflow:hidden; transition:transform .2s,border-color .2s; }
.inv-card:hover { transform:translateY(-4px); border-color:var(--gold); }
.inv-card-img { height:200px; overflow:hidden; background:var(--dark-mid); display:flex; align-items:center; justify-content:center; }
.inv-card-img img { width:100%; height:100%; object-fit:cover; transition:transform .4s; }
.inv-card:hover .inv-card-img img { transform:scale(1.04); }
.inv-card-body { padding:1.25rem; }
.card-tag-row { display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:.6rem; }
.tag { display:inline-block; padding:.18rem .6rem; border-radius:4px; font-size:.7rem; font-weight:700; }
.tag-city { background:rgba(37,99,235,.1); color:#60a5fa; }
.tag-cat  { background:rgba(201,168,76,.1); color:var(--gold); }
.inv-card-body h3 { font-size:1rem; font-weight:700; margin-bottom:.35rem; }
.inv-card-body p { font-size:.82rem; color:var(--text-muted); line-height:1.55; }
.card-footer { padding:.9rem 1.25rem; border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
.card-footer a { font-size:.8rem; color:var(--gold); font-weight:600; }

/* ---- PLAN CARDS ---- */
.plan-card { background:var(--dark-card); border:1px solid var(--border); border-radius:14px; padding:1.75rem; position:relative; overflow:hidden; }
.plan-card.top { border-color:var(--gold); }
.plan-badge { position:absolute; top:0; right:0; background:var(--gold); color:#000; font-size:.7rem; font-weight:800; padding:.3rem .9rem; border-bottom-left-radius:10px; }
.plan-roi { font-size:3rem; font-weight:900; color:var(--gold); line-height:1; }
.plan-roi sup { font-size:1.2rem; }
.plan-roi sub { font-size:1rem; color:var(--text-muted); font-weight:400; }
.plan-name { font-weight:800; font-size:1.15rem; margin:.5rem 0 .25rem; }
.plan-dur { font-size:.82rem; color:var(--text-muted); margin-bottom:1rem; }
.plan-feat { list-style:none; display:flex; flex-direction:column; gap:.5rem; margin-bottom:1.5rem; }
.plan-feat li { font-size:.82rem; display:flex; gap:.6rem; }
.plan-feat li::before { content:'✓'; color:var(--gold); font-weight:700; flex-shrink:0; }
.plan-btn { display:block; text-align:center; padding:.7rem; border-radius:8px; font-weight:700; font-size:.875rem; transition:all .2s; }
.plan-btn-gold { background:var(--gold); color:#000; }
.plan-btn-gold:hover { background:#e8c97a; color:#000; }
.plan-btn-out { border:1px solid rgba(201,168,76,.3); color:var(--gold); }
.plan-btn-out:hover { background:rgba(201,168,76,.1); color:var(--gold); }

/* ---- CALCULATOR ---- */
.calc-wrap { background:var(--dark-card); border:1px solid var(--border); border-radius:16px; padding:2rem; }
.calc-wrap h3 { font-size:1.25rem; font-weight:800; margin-bottom:1.5rem; }
.calc-row { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; align-items:start; }
.form-group { margin-bottom:1.25rem; }
.form-group label { display:block; font-size:.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:.4rem; }
.form-group input, .form-group select {
    width:100%; padding:.75rem 1rem; background:var(--dark-mid); border:1px solid var(--border);
    border-radius:8px; color:var(--text); font-size:.9rem; outline:none;
}
.form-group input:focus, .form-group select:focus { border-color:var(--gold); }
.calc-result { background:var(--dark-mid); border-radius:12px; padding:1.5rem; }
.calc-line { display:flex; justify-content:space-between; padding:.6rem 0; border-bottom:1px solid var(--border); font-size:.875rem; }
.calc-line:last-child { border-bottom:none; padding-bottom:0; }
.calc-line.total { font-weight:800; font-size:1.1rem; }
.calc-line.total .val { color:var(--gold); }

/* ---- WHY TRUST ---- */
.trust-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1rem; }
.trust-card { background:var(--dark-card); border:1px solid var(--border); border-radius:12px; padding:1.5rem; }
.trust-icon { font-size:1.75rem; margin-bottom:.75rem; }
.trust-card h4 { font-size:.95rem; font-weight:700; margin-bottom:.4rem; }
.trust-card p { font-size:.8rem; color:var(--text-muted); line-height:1.6; }

/* ---- NAGPUR SECTION ---- */
.nagpur-wrap { display:grid; grid-template-columns:1fr 1fr; gap:3rem; align-items:start; }
.nagpur-bullets { list-style:none; display:flex; flex-direction:column; gap:.85rem; margin-top:1.25rem; }
.nagpur-bullets li { display:flex; gap:.85rem; font-size:.9rem; line-height:1.5; }
.nagpur-bullets li .ico { color:var(--gold); font-size:1rem; flex-shrink:0; margin-top:.1rem; }
.nagpur-stat-row { display:grid; grid-template-columns:repeat(2,1fr); gap:.75rem; margin-top:1.5rem; }
.nagpur-stat { background:rgba(201,168,76,.06); border:1px solid rgba(201,168,76,.15); border-radius:10px; padding:1rem; }
.nagpur-stat .n { font-size:1.6rem; font-weight:900; color:var(--gold); }
.nagpur-stat .l { font-size:.72rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:.05em; }

/* ---- TESTIMONIALS ---- */
.testi-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1.25rem; }
.testi-card { background:var(--dark-card); border:1px solid var(--border); border-radius:12px; padding:1.5rem; }
.testi-stars { color:var(--gold); font-size:.9rem; margin-bottom:.75rem; letter-spacing:.1em; }
.testi-quote { font-size:.875rem; color:var(--text); line-height:1.65; margin-bottom:1rem; font-style:italic; }
.testi-author { display:flex; align-items:center; gap:.75rem; }
.testi-avatar { width:40px; height:40px; border-radius:50%; background:var(--dark-mid); border:2px solid rgba(201,168,76,.3); display:flex; align-items:center; justify-content:center; font-weight:800; color:var(--gold); font-size:.9rem; }
.testi-name { font-size:.82rem; font-weight:700; }
.testi-city { font-size:.72rem; color:var(--text-muted); }

/* ---- FAQ ---- */
.faq-list { display:flex; flex-direction:column; gap:.6rem; max-width:780px; margin:0 auto; }
.faq-item { background:var(--dark-card); border:1px solid var(--border); border-radius:10px; overflow:hidden; }
.faq-q { width:100%; text-align:left; padding:1.1rem 1.25rem; background:none; border:none; color:var(--text); font-size:.9rem; font-weight:600; cursor:pointer; display:flex; justify-content:space-between; align-items:center; }
.faq-q .arrow { transition:transform .2s; color:var(--gold); }
.faq-item.open .faq-q .arrow { transform:rotate(180deg); }
.faq-a { max-height:0; overflow:hidden; transition:max-height .3s ease; }
.faq-a-inner { padding:0 1.25rem 1.1rem; font-size:.85rem; color:var(--text-muted); line-height:1.7; }

/* ---- VIDEO GALLERY ---- */
.video-wrap iframe { border-radius:10px; width:100%; height:200px; border:none; }

/* ---- CTA BANNER ---- */
.cta-banner {
    background:linear-gradient(135deg, rgba(201,168,76,.12) 0%, rgba(37,99,235,.06) 100%);
    border:1px solid rgba(201,168,76,.2);
    border-radius:20px;
    padding:3.5rem 2rem;
    text-align:center;
    margin:0 1.5rem;
}
.cta-banner h2 { font-size:2rem; font-weight:900; margin-bottom:.75rem; }
.cta-banner p { color:var(--text-muted); margin-bottom:2rem; max-width:480px; margin-left:auto; margin-right:auto; }

/* ---- SECTION HEADINGS ---- */
.sh { font-size:1.75rem; font-weight:900; letter-spacing:-.025em; }
.sh-sub { color:var(--text-muted); margin-top:.4rem; margin-bottom:2.5rem; font-size:.95rem; }
.section-head { margin-bottom:2.5rem; }

/* ---- DIVIDER ---- */
.divider { border:none; border-top:1px solid var(--border); }

/* ---- RESPONSIVE ---- */
@media(max-width:1024px) {
    .kpi-strip { grid-template-columns:repeat(3,1fr); }
    .kpi-cell:nth-child(3) { border-right:none; }
    .kpi-cell:nth-child(4) { border-top:1px solid var(--border); }
    .kpi-cell:nth-child(5) { border-top:1px solid var(--border); border-right:none; }
    .steps-row { grid-template-columns:repeat(3,1fr); gap:1.5rem; }
    .steps-row::before { display:none; }
    .card-grid-3 { grid-template-columns:repeat(2,1fr); }
    .trust-grid { grid-template-columns:repeat(2,1fr); }
    .testi-grid { grid-template-columns:repeat(2,1fr); }
    .nagpur-wrap { grid-template-columns:1fr; }
    .calc-row { grid-template-columns:1fr; }
}
@media(max-width:640px) {
    .kpi-strip { grid-template-columns:repeat(2,1fr); }
    .steps-row { grid-template-columns:repeat(2,1fr); }
    .card-grid-3, .card-grid-2 { grid-template-columns:1fr; }
    .trust-grid { grid-template-columns:1fr; }
    .testi-grid { grid-template-columns:1fr; }
    .nagpur-stat-row { grid-template-columns:1fr 1fr; }
    .hero h1 { font-size:1.9rem; }
    .cta-banner { margin:0; border-radius:12px; }
}
</style>
@endpush

@section('content')

{{-- ═══════════════════════════════════════
     HERO
═══════════════════════════════════════ --}}
<section class="hero">
    <div class="container">
        <div class="chip">🏛 Nagpur's #1 Investment Platform · Est. 2019</div>
        <h1>
            Your Money.<br>
            Real Projects.<br>
            <span class="gold">Guaranteed Growth.</span>
        </h1>
        <p class="hero-sub">
            Vanguard Group pools retail investment into government-backed infrastructure &amp;
            real estate across India — starting with Nagpur. Earn <strong>up to 18% per annum</strong>,
            paid monthly, with zero hidden charges.
        </p>
        <div class="hero-cta">
            <a href="{{ route('register') }}" class="btn-lg btn-gold">
                Start Investing Free →
            </a>
            <a href="#how-it-works" class="btn-lg btn-glass">
                See How It Works
            </a>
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

{{-- ═══════════════════════════════════════
     KPI STRIP
═══════════════════════════════════════ --}}
<div class="kpi-strip">
    <div class="kpi-cell">
        <div class="kpi-num" data-target="{{ $stats['investors'] > 50 ? $stats['investors'] : 4800 }}">0</div>
        <div class="kpi-label">Active Investors</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-num">₹{{ $stats['aum'] > 10000 ? number_format($stats['aum']/10000000,1).'Cr' : '84Cr' }}+</div>
        <div class="kpi-label">Assets Managed</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-num">18%</div>
        <div class="kpi-label">Max Annual Return</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-num">99.8%</div>
        <div class="kpi-label">On-time Payouts</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-num">5yr+</div>
        <div class="kpi-label">Track Record</div>
    </div>
</div>

{{-- ═══════════════════════════════════════
     WHO WE ARE
═══════════════════════════════════════ --}}
<section class="section" style="background:rgba(255,255,255,.01)">
    <div class="container">
        <div class="section-head" style="text-align:center">
            <div class="chip" style="margin-bottom:.75rem">About Vanguard Group</div>
            <div class="sh">We Find. We Invest. You Earn.</div>
            <div class="sh-sub">Not stocks. Not crypto. Real projects with real returns.</div>
        </div>
        <div class="trust-grid">
            <div class="trust-card">
                <div class="trust-icon">🏗</div>
                <h4>We Identify Projects</h4>
                <p>Our team identifies high-yield, government-approved infrastructure and real-estate projects across India — roads, townships, industrial zones — before they go mainstream.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">💰</div>
                <h4>You Invest, We Deploy</h4>
                <p>Your deposit is pooled with thousands of investors and deployed into these projects. No stock market risk, no crypto volatility — just real assets with predictable returns.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">📅</div>
                <h4>Monthly ROI to Your Wallet</h4>
                <p>Returns are credited to your Vanguard wallet every month — automatically. Withdraw any time to your bank account via NEFT/IMPS within 24 hours.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">🌳</div>
                <h4>Referral Income Layer</h4>
                <p>Refer friends and earn 5-level deep commission every time they invest. Build passive income on top of your own ROI — completely automated.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">🪪</div>
                <h4>KYC-Verified Platform</h4>
                <p>PAN + Aadhaar verified before any investment. This protects every investor on the platform and keeps Vanguard compliant with Indian financial regulations.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">📊</div>
                <h4>Full Transparency Dashboard</h4>
                <p>Your personal dashboard shows every rupee invested, every rupee earned, all transactions, wallet balances, and your complete referral tree — live.</p>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     HOW IT WORKS
═══════════════════════════════════════ --}}
<section class="section-sm" id="how-it-works" style="border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-head" style="text-align:center">
            <div class="sh">Start Earning in 5 Simple Steps</div>
            <div class="sh-sub">From ₹5,000 to ₹50 Lakh — fully online, fully automated</div>
        </div>
        <div class="steps-row">
            <div class="step-box">
                <div class="step-num">1</div>
                <h4>Register Free</h4>
                <p>Create account with your email & mobile. No documents at this stage.</p>
            </div>
            <div class="step-box">
                <div class="step-num">2</div>
                <h4>Complete KYC</h4>
                <p>Upload PAN + Aadhaar. Approved within 24 hours by our team.</p>
            </div>
            <div class="step-box">
                <div class="step-num">3</div>
                <h4>Choose Plan</h4>
                <p>Pick 3–36 month plans. See projected monthly earnings before you invest.</p>
            </div>
            <div class="step-box">
                <div class="step-num">4</div>
                <h4>Deposit Funds</h4>
                <p>Pay via Razorpay, UPI, NEFT or bank transfer. Instant confirmation.</p>
            </div>
            <div class="step-box">
                <div class="step-num">5</div>
                <h4>Earn Monthly</h4>
                <p>ROI auto-credited to wallet every month. Withdraw to bank any time.</p>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     INVESTMENT CALCULATOR
═══════════════════════════════════════ --}}
<section class="section" style="background:rgba(37,99,235,.02); border-top:1px solid var(--border); border-bottom:1px solid var(--border)">
    <div class="container">
        <div class="calc-wrap">
            <div style="text-align:center; margin-bottom:1.75rem">
                <div class="sh">Investment Return Calculator</div>
                <div class="sh-sub" style="margin-bottom:0">See exactly how much you'll earn before investing</div>
            </div>
            <div class="calc-row">
                <div>
                    <div class="form-group">
                        <label>Investment Amount (₹)</label>
                        <input type="number" id="calcAmount" value="100000" min="5000" step="5000" oninput="calcReturns()">
                    </div>
                    <div class="form-group">
                        <label>Annual Return Rate</label>
                        <select id="calcRate" onchange="calcReturns()">
                            <option value="10">10% p.a. — Starter Plan (3 months)</option>
                            <option value="12">12% p.a. — Growth Plan (6 months)</option>
                            <option value="15" selected>15% p.a. — Premium Plan (12 months)</option>
                            <option value="18">18% p.a. — Elite Plan (24–36 months)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Investment Duration</label>
                        <select id="calcMonths" onchange="calcReturns()">
                            <option value="3">3 months</option>
                            <option value="6">6 months</option>
                            <option value="12" selected>12 months</option>
                            <option value="24">24 months</option>
                            <option value="36">36 months</option>
                        </select>
                    </div>
                    <a href="{{ route('register') }}" class="btn-lg btn-gold" style="display:block; text-align:center; margin-top:.5rem">
                        Invest This Amount →
                    </a>
                </div>
                <div class="calc-result">
                    <div style="margin-bottom:1rem; font-weight:700; font-size:.9rem; color:var(--text-muted)">YOUR PROJECTED RETURNS</div>
                    <div class="calc-line">
                        <span>Principal Amount</span>
                        <span class="val" id="rPrincipal">₹1,00,000</span>
                    </div>
                    <div class="calc-line">
                        <span>Monthly ROI</span>
                        <span class="val" style="color:var(--success)" id="rMonthly">₹1,250</span>
                    </div>
                    <div class="calc-line">
                        <span>Total ROI Earned</span>
                        <span class="val" style="color:var(--success)" id="rTotal">₹15,000</span>
                    </div>
                    <div class="calc-line total">
                        <span>Total Payout</span>
                        <span class="val" id="rPayout">₹1,15,000</span>
                    </div>
                    <div style="margin-top:1.25rem; padding:1rem; background:rgba(16,185,129,.06); border:1px solid rgba(16,185,129,.15); border-radius:8px; font-size:.8rem; color:#10b981">
                        ✓ ROI credited to wallet <strong>every month</strong><br>
                        ✓ Principal returned at plan end<br>
                        ✓ Withdraw anytime — no lock penalty on ROI
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     INVESTMENT PLANS
═══════════════════════════════════════ --}}
<section class="section" id="plans">
    <div class="container">
        <div class="section-head" style="text-align:center">
            <div class="sh">Choose Your Investment Plan</div>
            <div class="sh-sub">Start with ₹5,000 · Scale to ₹50 Lakh · All plans pay monthly</div>
        </div>
        <div class="card-grid-3">
            @php
            $defaultPlans = [
                ['name'=>'Starter','months'=>3,'roi'=>10,'min'=>5000,'max'=>49999,'features'=>['Monthly ROI credited','Withdraw ROI anytime','Referral bonus active','Email support']],
                ['name'=>'Growth','months'=>6,'roi'=>12,'min'=>50000,'max'=>199999,'features'=>['Monthly ROI credited','Withdraw ROI anytime','Priority KYC review','Dedicated manager'],'top'=>true],
                ['name'=>'Premium','months'=>12,'roi'=>15,'min'=>200000,'max'=>499999,'features'=>['Monthly ROI credited','Withdraw ROI anytime','Telegram alerts','Annual report PDF']],
                ['name'=>'Elite 24M','months'=>24,'roi'=>17,'min'=>500000,'max'=>999999,'features'=>['Highest ROI tier','Dedicated relationship mgr','Quarterly project update','Priority withdrawals']],
                ['name'=>'Ultra 36M','months'=>36,'roi'=>18,'min'=>1000000,'max'=>5000000,'features'=>['Max 18% p.a.','Personal RM assigned','Monthly site visits','VIP investor status']],
            ];
            $plansToShow = $plans && count($plans) > 0 ? $plans : $defaultPlans;
            @endphp

            @foreach(array_slice((array)$plansToShow, 0, 3) as $i => $plan)
            @php $p = is_object($plan) ? (array)$plan : $plan; @endphp
            <div class="plan-card {{ ($p['top'] ?? ($i===1)) ? 'top' : '' }}">
                @if($p['top'] ?? ($i===1))
                    <div class="plan-badge">MOST POPULAR</div>
                @endif
                <div class="plan-roi">
                    <sup>%</sup>{{ $p['roi'] ?? ($p['roi_percentage'] ?? 15) }}<sub> p.a.</sub>
                </div>
                <div class="plan-name">{{ $p['name'] }}</div>
                <div class="plan-dur">{{ $p['months'] ?? ($p['duration_months'] ?? 12) }} months · Min ₹{{ number_format($p['min'] ?? ($p['min_amount'] ?? 5000)) }}</div>
                <ul class="plan-feat">
                    @foreach($p['features'] ?? ['Monthly ROI credited','Referral bonuses active','Withdraw anytime'] as $feat)
                        <li>{{ $feat }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="plan-btn {{ ($p['top'] ?? ($i===1)) ? 'plan-btn-gold' : 'plan-btn-out' }}">
                    Invest Now →
                </a>
            </div>
            @endforeach
        </div>
        <div style="text-align:center; margin-top:1.75rem">
            <a href="{{ route('plans') }}" class="btn-lg btn-glass">View All 5 Plans →</a>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     FEATURED PROJECTS
═══════════════════════════════════════ --}}
<section class="section" style="background:rgba(255,255,255,.01); border-top:1px solid var(--border)" id="projects">
    <div class="container">
        <div class="section-head">
            <div class="chip" style="margin-bottom:.6rem">Where Your Money Works</div>
            <div class="sh">Real Projects. Real Returns.</div>
            <div class="sh-sub">These are the actual infrastructure &amp; real-estate projects Vanguard invests in</div>
        </div>
        <div class="card-grid-3">
            @php
            $defaultProjects = [
                ['name'=>'MIHAN Logistics Hub Phase 2','city'=>'Nagpur','state'=>'Maharashtra','category'=>'Infrastructure','description'=>'Multi-modal logistics hub co-funded by NHAI. 2.4 lakh sq.ft. warehouse complex adjacent to Nagpur airport.','image_url'=>null,'expected_return'=>'22%'],
                ['name'=>'Nagpur Metro Extension — Butibori','city'=>'Nagpur','state'=>'Maharashtra','category'=>'Transport','description'=>'Phase 2 metro extension connecting Butibori industrial zone. ₹4,200 Cr approved project.','image_url'=>null,'expected_return'=>'19%'],
                ['name'=>'Smart City Township — Hingna','city'=>'Nagpur','state'=>'Maharashtra','category'=>'Real Estate','description'=>'300-acre integrated township under Smart City Mission. 4,500 residential units + commercial zone.','image_url'=>null,'expected_return'=>'24%'],
                ['name'=>'Pune-Nagpur Expressway Corridor','city'=>'Pune','state'=>'Maharashtra','category'=>'Highway','description'=>'NH-553 service road commercial development alongside the new expressway. 15 km stretch.','image_url'=>null,'expected_return'=>'18%'],
                ['name'=>'Amravati Industrial Zone Infra','city'=>'Amravati','state'=>'Maharashtra','category'=>'Industrial','description'=>'Road, power and water infrastructure for new MIDC industrial zone. Government-approved.','image_url'=>null,'expected_return'=>'20%'],
                ['name'=>'Navi Mumbai Data Centre Park','city'=>'Navi Mumbai','state'=>'Maharashtra','category'=>'Technology','description'=>'10-acre data centre campus. Long-term lease with two Tier-1 tenants already signed.','image_url'=>null,'expected_return'=>'21%'],
            ];
            $projectsToShow = $projects && count((array)$projects) > 0 ? $projects : $defaultProjects;
            @endphp

            @foreach(array_slice((array)$projectsToShow, 0, 6) as $project)
            @php $p = is_object($project) ? (array)$project : $project; @endphp
            <div class="inv-card">
                <div class="inv-card-img">
                    @if(!empty($p['image_url']))
                        <img src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}" loading="lazy">
                    @else
                        <div style="color:var(--text-muted); font-size:.8rem; text-align:center; padding:1rem">
                            🏗<br><span style="font-size:.7rem">{{ $p['category'] ?? 'Project' }}</span>
                        </div>
                    @endif
                </div>
                <div class="inv-card-body">
                    <div class="card-tag-row">
                        <span class="tag tag-city">{{ $p['city'] ?? 'Nagpur' }}</span>
                        <span class="tag tag-cat">{{ $p['category'] ?? 'Infrastructure' }}</span>
                    </div>
                    <h3>{{ $p['name'] }}</h3>
                    <p>{{ Str::limit($p['description'] ?? '', 100) }}</p>
                </div>
                <div class="card-footer">
                    <span style="font-size:.78rem; color:var(--text-muted)">Expected return</span>
                    <span style="color:var(--gold); font-weight:800; font-size:.9rem">{{ $p['expected_return'] ?? '20%' }}</span>
                </div>
            </div>
            @endforeach
        </div>
        <div style="text-align:center; margin-top:1.75rem">
            <a href="{{ route('featured.projects') }}" class="btn-lg btn-glass">View All Projects →</a>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     NAGPUR FOCUS
═══════════════════════════════════════ --}}
<section class="section" style="border-top:1px solid var(--border); border-bottom:1px solid rgba(201,168,76,.12); background:rgba(201,168,76,.02)">
    <div class="container">
        <div class="nagpur-wrap">
            <div>
                <div class="chip" style="margin-bottom:.75rem">📍 Our Primary Market</div>
                <div class="sh">Why Nagpur?<br>India's Next Big Growth City.</div>
                <ul class="nagpur-bullets">
                    <li><span class="ico">▸</span> <span><strong>MIHAN</strong> — Asia's largest multimodal international hub under development. ₹6,000+ Cr investment already committed.</span></li>
                    <li><span class="ico">▸</span> <span><strong>Zero Mile City</strong> — Nagpur is the geographic center of India. All highway, railway and air corridors pass through.</span></li>
                    <li><span class="ico">▸</span> <span><strong>Smart City Mission</strong> + <strong>Metro Phase 2</strong> + <strong>Ring Road</strong> — three simultaneous infra booms driving property appreciation.</span></li>
                    <li><span class="ico">▸</span> <span>Maharashtra government's declared <strong>priority development corridor</strong> — fastest land value growth in Vidarbha.</span></li>
                    <li><span class="ico">▸</span> <span>IT/ITES companies setting up campuses — <strong>35% jump</strong> in commercial real estate demand in 3 years.</span></li>
                    <li><span class="ico">▸</span> <span>Vanguard was founded in Nagpur — we have <strong>on-ground presence</strong>, local partnerships, and first-mover advantage here.</span></li>
                </ul>
                <div class="nagpur-stat-row">
                    <div class="nagpur-stat"><div class="n">40%+</div><div class="l">Infra spend growth (5yr)</div></div>
                    <div class="nagpur-stat"><div class="n">₹6000Cr</div><div class="l">MIHAN committed spend</div></div>
                    <div class="nagpur-stat"><div class="n">35%</div><div class="l">Commercial RE demand jump</div></div>
                    <div class="nagpur-stat"><div class="n">#1</div><div class="l">MH growth city (2024)</div></div>
                </div>
            </div>
            <div>
                <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=78.85%2C21.08%2C79.15%2C21.22&layer=mapnik&marker=21.1458%2C79.0882"
                    width="100%" height="380"
                    style="border-radius:14px; border:1px solid var(--border)"
                    loading="lazy" title="Nagpur Map">
                </iframe>
                <p style="font-size:.72rem; color:var(--text-muted); margin-top:.5rem; text-align:center">📍 Nagpur — Orange City, Central India · HQ of Vanguard Group</p>
                <div style="margin-top:1rem; padding:1rem; background:rgba(201,168,76,.06); border:1px solid rgba(201,168,76,.15); border-radius:10px; font-size:.82rem; line-height:1.6">
                    While Nagpur is our primary focus, Vanguard invests across Maharashtra, Pune, Mumbai, Hyderabad and Delhi NCR — wherever the numbers are right for our investors.
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     FEATURED VIDEOS (if any)
═══════════════════════════════════════ --}}
@if($featuredVideos && count($featuredVideos) > 0)
<section class="section-sm" style="border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-head">
            <div class="sh">Platform Overview Videos</div>
            <div class="sh-sub">Watch how Vanguard works for investors</div>
        </div>
        <div class="card-grid-3">
            @foreach($featuredVideos as $video)
            <div>
                <div class="video-wrap">
                    <iframe src="{{ $video->embed_url }}" allow="autoplay; fullscreen" loading="lazy" title="{{ $video->title }}"></iframe>
                </div>
                <div style="padding:.85rem 0 0">
                    <div style="font-weight:700; font-size:.9rem">{{ $video->title }}</div>
                    <div style="font-size:.78rem; color:var(--text-muted); margin-top:.25rem">{{ Str::limit($video->description ?? '', 70) }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════
     TESTIMONIALS
═══════════════════════════════════════ --}}
<section class="section" style="border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-head" style="text-align:center">
            <div class="sh">What Our Investors Say</div>
            <div class="sh-sub">4,800+ investors across India trust Vanguard Group</div>
        </div>
        <div class="testi-grid">
            <div class="testi-card">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-quote">"I invested ₹2 Lakh in the Premium Plan 14 months ago. I've received monthly ROI without a single delay. Withdrawn twice — both times money in bank within 6 hours."</p>
                <div class="testi-author">
                    <div class="testi-avatar">R</div>
                    <div><div class="testi-name">Rahul Deshmukh</div><div class="testi-city">Nagpur, Maharashtra</div></div>
                </div>
            </div>
            <div class="testi-card">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-quote">"My sister referred me. I joined with ₹50,000 and now have referred 8 friends. Between my own ROI and referral income, I earn ₹7,000+ per month passively."</p>
                <div class="testi-author">
                    <div class="testi-avatar">P</div>
                    <div><div class="testi-name">Priya Sharma</div><div class="testi-city">Pune, Maharashtra</div></div>
                </div>
            </div>
            <div class="testi-card">
                <div class="testi-stars">★★★★★</div>
                <p class="testi-quote">"As a retired govt employee, I wanted safe, steady income. Vanguard's 15% plan beats FD rates 3x. KYC was done in one day. Dashboard is easy even for me."</p>
                <div class="testi-author">
                    <div class="testi-avatar">S</div>
                    <div><div class="testi-name">Suresh Kulkarni</div><div class="testi-city">Nagpur, Maharashtra</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     FAQ
═══════════════════════════════════════ --}}
<section class="section" style="background:rgba(255,255,255,.01); border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-head" style="text-align:center">
            <div class="sh">Frequently Asked Questions</div>
            <div class="sh-sub">Everything you need to know before investing</div>
        </div>
        <div class="faq-list">
            @php
            $faqs = [
                ['q'=>'Is my money safe with Vanguard Group?','a'=>'Yes. Your funds are deployed into government-approved, real-asset backed projects — not stocks, derivatives or crypto. Every investment is documented with a signed agreement, and all projects have government approvals before we invest.'],
                ['q'=>'What is the minimum investment amount?','a'=>'You can start with as little as ₹5,000 in the Starter Plan. There is no maximum limit — investors on our Elite Plan invest up to ₹50 Lakh. All plans pay monthly ROI.'],
                ['q'=>'How is my monthly ROI paid?','a'=>'On the 1st of every month, your ROI is automatically credited to your Vanguard wallet. You can then transfer it to your bank account via NEFT/IMPS — typically arrives within 2–6 hours.'],
                ['q'=>'What documents do I need for KYC?','a'=>'PAN card and Aadhaar card. Optionally a cancelled cheque or bank passbook for withdrawal. Upload photos of these in your dashboard — our team approves within 24 hours.'],
                ['q'=>'Can I withdraw my principal early?','a'=>'Monthly ROI can be withdrawn any time — no restriction. Principal withdrawal before the plan end date may incur a 2% early exit charge. After the plan matures, 100% principal is returned.'],
                ['q'=>'How does the referral program work?','a'=>'You get a unique referral link. When someone registers using your link and invests, you earn a commission on their investment amount. Commissions go up to 5 levels deep — meaning you earn from your referrals\' referrals too.'],
            ];
            @endphp
            @foreach($faqs as $i => $faq)
            <div class="faq-item" id="faq{{ $i }}">
                <button class="faq-q" onclick="toggleFaq('faq{{ $i }}')">
                    {{ $faq['q'] }}
                    <span class="arrow">▾</span>
                </button>
                <div class="faq-a" id="faq-a{{ $i }}">
                    <div class="faq-a-inner">{{ $faq['a'] }}</div>
                </div>
            </div>
            @endforeach
        </div>
        <div style="text-align:center; margin-top:1.75rem">
            <a href="{{ route('faq') }}" class="btn-lg btn-glass">View All FAQs →</a>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     FINAL CTA
═══════════════════════════════════════ --}}
<section class="section-sm">
    <div class="container">
        <div class="cta-banner">
            <div class="chip" style="margin-bottom:1rem">Start Today — Free Registration</div>
            <h2>₹5,000 is All You Need to Start</h2>
            <p>Join 4,800+ investors already earning monthly passive income with Vanguard Group. Registration takes 2 minutes.</p>
            <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap">
                <a href="{{ route('register') }}" class="btn-lg btn-gold">Create Free Account →</a>
                <a href="{{ route('contact') }}" class="btn-lg btn-glass">Talk to Us First</a>
            </div>
            <div class="trust-row" style="margin-top:1.5rem; justify-content:center">
                <span>✓ No registration fee</span>
                <span>✓ No hidden charges</span>
                <span>✓ Cancel anytime</span>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
// Counter animation
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-target]').forEach(el => {
        const target = parseInt(el.dataset.target);
        let current = 0;
        const step = Math.ceil(target / 60);
        const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current.toLocaleString('en-IN');
            if (current >= target) clearInterval(timer);
        }, 30);
    });
});

// Scroll reveal
const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.style.opacity = '1';
            e.target.style.transform = 'translateY(0)';
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.inv-card, .trust-card, .plan-card, .testi-card, .nagpur-stat, .step-box').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity .4s ease, transform .4s ease';
    observer.observe(el);
});

// Investment calculator
function calcReturns() {
    const amount   = parseFloat(document.getElementById('calcAmount').value) || 0;
    const rate     = parseFloat(document.getElementById('calcRate').value) / 100;
    const months   = parseInt(document.getElementById('calcMonths').value);
    const monthly  = (amount * rate) / 12;
    const total    = monthly * months;
    const payout   = amount + total;
    const fmt = n => '₹' + Math.round(n).toLocaleString('en-IN');
    document.getElementById('rPrincipal').textContent = fmt(amount);
    document.getElementById('rMonthly').textContent   = fmt(monthly);
    document.getElementById('rTotal').textContent     = fmt(total);
    document.getElementById('rPayout').textContent    = fmt(payout);
}
calcReturns();

// FAQ accordion
function toggleFaq(id) {
    const item = document.getElementById(id);
    const ans  = document.getElementById('faq-a' + id.replace('faq',''));
    const open = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => {
        i.classList.remove('open');
        const a = i.querySelector('.faq-a');
        if (a) a.style.maxHeight = '0';
    });
    if (!open) {
        item.classList.add('open');
        ans.style.maxHeight = ans.scrollHeight + 'px';
    }
}
</script>
@endpush
