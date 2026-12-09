<?php
declare(strict_types=1);
if (!function_exists('db')) { require __DIR__ . '/bootstrap.php'; }
require __DIR__ . '/layout.php';

$slug = ltrim(app_request_path(), '/');
if ($slug === '' || $slug === 'home') $slug = 'home';

$titleMap = [
    'about'              => 'About Vanguard',
    'nagpur'             => 'Why Nagpur?',
    'featured-projects'  => 'Featured Projects',
    'blog'               => 'News & Articles',
    'contact'            => 'Contact Us',
    'faq'                => 'FAQ',
];
$title = $titleMap[$slug] ?? 'Vanguard Group';

try { $pdo = db(); } catch (Throwable) { $pdo = null; }

vg_layout_start($title, $slug);

/* ── FAQ ── */
if ($slug === 'faq') {
    $rows = [];
    if ($pdo) try { $rows = $pdo->query("SELECT question,answer FROM faqs WHERE is_active=1 ORDER BY sort_order,id")->fetchAll(); } catch (Throwable) {}
    if (!$rows) $rows = [
        ['question'=>'Is my money safe?','answer'=>'Yes. All funds are deployed into government-approved, real-asset backed projects with signed agreements.'],
        ['question'=>'Minimum investment?','answer'=>'You can start with ₹5,000 in the Starter Plan. All plans pay monthly ROI directly to your wallet.'],
        ['question'=>'How is ROI paid?','answer'=>'On the 1st of every month, ROI is credited to your Vanguard wallet. Transfer to bank via NEFT/IMPS within 2–6 hours.'],
        ['question'=>'Documents for KYC?','answer'=>'PAN card and Aadhaar card. Optionally a cancelled cheque or bank passbook for withdrawal verification.'],
        ['question'=>'Can I withdraw early?','answer'=>'Monthly ROI is withdrawable anytime. Principal withdrawal before plan maturity may incur a 2% early exit charge.'],
        ['question'=>'How does referral work?','answer'=>'Earn commission when your referral invests. Referral income goes up to 5 levels deep — earning from referrals of referrals too.'],
    ];
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">Frequently Asked <span class="gold">Questions</span></div>
        <p class="sh-sub">Everything you need to know before investing with Vanguard Group.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div class="faq-list">
          <?php foreach ($rows as $i => $r): ?>
          <div class="faq-item" id="faq<?= $i ?>">
            <button class="faq-q" onclick="toggleFaq(<?= $i ?>)" aria-expanded="false">
              <?= htmlspecialchars($r['question'],ENT_QUOTES,'UTF-8') ?><span class="arrow">▾</span>
            </button>
            <div class="faq-a" id="fa<?= $i ?>">
              <div class="faq-a-inner"><?= nl2br(htmlspecialchars($r['answer'],ENT_QUOTES,'UTF-8')) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:2.5rem">
          <a href="<?= app_url('/contact') ?>" class="btn btn-gold btn-lg" style="padding:14px 28px;font-size:1rem;border-radius:12px">Still have questions? Contact us →</a>
        </div>
      </div>
    </div>
    <script>
    function toggleFaq(i){const item=document.getElementById('faq'+i);const ans=document.getElementById('fa'+i);const isOpen=item.classList.contains('open');document.querySelectorAll('.faq-item').forEach(it=>{it.classList.remove('open');it.querySelector('.faq-a').style.maxHeight='0';it.querySelector('.faq-q').setAttribute('aria-expanded','false');});if(!isOpen){item.classList.add('open');ans.style.maxHeight=ans.scrollHeight+'px';item.querySelector('.faq-q').setAttribute('aria-expanded','true');}}
    </script>
    <?php

/* ── CONTACT ── */
} elseif ($slug === 'contact') {
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
        verify_csrf();
        $n = trim((string)($_POST['name'] ?? ''));
        $m = preg_replace('/\D+/', '', (string)($_POST['mobile'] ?? ''));
        $e = trim((string)($_POST['email'] ?? ''));
        $msg = trim((string)($_POST['message'] ?? ''));
        if ($n !== '' && preg_match('/^[0-9]{10,15}$/', $m) && strlen($msg) >= 5) {
            try {
                $pdo->prepare("INSERT INTO leads(name,email,mobile,city,type,message,created_at,updated_at) VALUES(?,?,?,?,'inquiry',?,NOW(),NOW())")->execute([$n, filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : null, $m, 'Nagpur', $msg]);
                $sent = true;
            } catch (Throwable) {}
        } else {
            flash('Please fill in your name, a valid 10-digit mobile, and a message.', 'error');
        }
    }
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">Get In <span class="gold">Touch</span></div>
        <p class="sh-sub">Our investment advisors are available 6 days a week. We typically respond within 2 hours.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div class="grid-2">
          <div>
            <div style="display:flex;flex-direction:column;gap:1.5rem;margin-bottom:2rem">
              <div style="display:flex;align-items:flex-start;gap:1rem">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.3rem">📞</div>
                <div><div style="font-weight:700;margin-bottom:.2rem">Phone</div><a href="tel:+919823000000" style="color:var(--muted);font-size:.9rem">+91 98230 00000</a></div>
              </div>
              <div style="display:flex;align-items:flex-start;gap:1rem">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.3rem">✉</div>
                <div><div style="font-weight:700;margin-bottom:.2rem">Email</div><a href="mailto:invest@vanguardgroup.in" style="color:var(--muted);font-size:.9rem">invest@vanguardgroup.in</a></div>
              </div>
              <div style="display:flex;align-items:flex-start;gap:1rem">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(37,211,102,.1);border:1px solid rgba(37,211,102,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.3rem">💬</div>
                <div><div style="font-weight:700;margin-bottom:.2rem">WhatsApp</div><a href="https://wa.me/919823000000" target="_blank" rel="noopener" style="color:var(--muted);font-size:.9rem">Chat with us on WhatsApp</a></div>
              </div>
              <div style="display:flex;align-items:flex-start;gap:1rem">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(240,198,107,.1);border:1px solid rgba(240,198,107,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.3rem">📍</div>
                <div><div style="font-weight:700;margin-bottom:.2rem">Office</div><p style="color:var(--muted);font-size:.9rem;margin:0">Dharampeth, Nagpur, Maharashtra 440010</p></div>
              </div>
            </div>
          </div>
          <div class="card">
            <?php if ($sent): ?>
              <div style="text-align:center;padding:2rem 0">
                <div style="font-size:3rem;margin-bottom:1rem">✅</div>
                <div style="font-size:1.1rem;font-weight:700;margin-bottom:.5rem">Message Received!</div>
                <p style="color:var(--muted)">Our team will contact you within 24 hours.</p>
                <a href="<?= app_url('/contact') ?>" class="btn btn-gold" style="margin-top:1.5rem">Send another →</a>
              </div>
            <?php else: ?>
              <div style="font-size:1.1rem;font-weight:700;margin-bottom:1.5rem">Send Us an Enquiry</div>
              <form method="post">
                <?= csrf_field() ?>
                <label>Your Name *</label>
                <input name="name" required placeholder="Rahul Sharma" maxlength="150">
                <label>Mobile Number *</label>
                <input name="mobile" required inputmode="numeric" placeholder="9823000000" maxlength="15">
                <label>Email (optional)</label>
                <input name="email" type="email" placeholder="rahul@example.com">
                <label>Message *</label>
                <textarea name="message" rows="4" required placeholder="I'd like to know more about..."></textarea>
                <button type="submit" class="btn btn-gold" style="width:100%;padding:14px;margin-top:1rem">Send Enquiry →</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php

/* ── ABOUT ── */
} elseif ($slug === 'about') {
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">About <span class="gold">Vanguard Group</span></div>
        <p class="sh-sub">India's trusted real-asset investment platform. Founded in Nagpur. Built for every Indian investor.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div class="grid-2">
          <div>
            <div class="sh" style="font-size:1.5rem;margin-bottom:1rem">We Find. We Invest. <span class="gold">You Earn.</span></div>
            <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">Vanguard Group was founded in 2019 with a single mission: give every Indian investor — not just the wealthy — access to real infrastructure and real estate investments that the institutional players have always kept to themselves.</p>
            <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">We identify high-yield, government-approved projects across India — roads, townships, industrial zones, logistics hubs — before they go mainstream. Your capital is pooled with thousands of other investors and deployed into these projects. No stock market volatility. No crypto risk. Just real assets with predictable, monthly returns.</p>
            <p style="color:var(--muted);line-height:1.8">Headquartered in Nagpur — India's geographic centre — we have on-the-ground teams evaluating projects in 9 cities across India. 4,800+ investors already trust us with ₹84Cr+ in assets.</p>
          </div>
          <div style="display:flex;flex-direction:column;gap:1rem">
            <?php foreach([['🏗','We Identify Projects','Our team finds government-approved infra and real-estate projects before they go mainstream.'],['💰','You Invest, We Deploy','Your deposit is pooled and deployed into real assets — no market risk, no hidden fees.'],['📆','Monthly Payouts','ROI is credited to your wallet on the 1st of every month. Withdraw anytime via NEFT/IMPS.'],['🤝','Total Transparency','Signed agreements, project documentation, and live dashboard — you always know where your money is.']] as [$icon,$h,$p]): ?>
            <div class="card" style="display:flex;gap:1rem;align-items:flex-start;padding:1.25rem">
              <div style="font-size:1.5rem;flex-shrink:0"><?= $icon ?></div>
              <div><div style="font-weight:700;margin-bottom:.3rem"><?= $h ?></div><p style="font-size:.85rem;color:var(--muted);margin:0;line-height:1.6"><?= $p ?></p></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <?php

/* ── NAGPUR / WHY NAGPUR ── */
} elseif ($slug === 'nagpur') {
    $rows = [];
    if ($pdo) try { $rows = $pdo->query("SELECT name,city,location,description,project_status,banner_image,official_link FROM featured_projects WHERE is_active=1 ORDER BY is_featured DESC,created_at DESC LIMIT 12")->fetchAll(); } catch (Throwable) {}
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">Why <span class="gold">Nagpur?</span></div>
        <p class="sh-sub">India's fastest-growing Tier-2 city. ₹1 Lakh Crore+ in live infrastructure. The smartest investment address in India right now.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.25rem;margin-bottom:3rem">
          <?php foreach([['🏗','MIHAN SEZ','Multi-modal international hub — 4,350 acres of industrial and logistics development'],['🚇','Metro Phase 2','₹7,000 Cr metro expansion connecting all growth corridors'],['🛣','Samruddhi Corridor','India\'s widest expressway — 701 km connecting Mumbai to Nagpur'],['🏙','Smart City Mission','₹3,900 Cr approved, 55+ smart infrastructure projects underway'],['✈','Nagpur Airport','5th largest cargo hub in India, expanding international terminals'],['⚡','Zero Mile City','Geographic centre of India — every national highway converges here']] as [$icon,$h,$p]): ?>
          <div class="card" style="text-align:center;padding:1.5rem">
            <div style="font-size:2rem;margin-bottom:.75rem"><?= $icon ?></div>
            <div style="font-weight:800;margin-bottom:.4rem;font-size:.95rem"><?= $h ?></div>
            <p style="font-size:.8rem;color:var(--muted);margin:0;line-height:1.6"><?= $p ?></p>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if ($rows): ?>
        <div class="sh" style="font-size:1.3rem;margin-bottom:1.5rem">Live Projects in Nagpur</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem">
          <?php foreach ($rows as $r): ?>
          <div class="card" style="padding:0;overflow:hidden">
            <?php if ($r['banner_image']): ?><img src="<?= htmlspecialchars($r['banner_image'],ENT_QUOTES,'UTF-8') ?>" alt="" style="width:100%;height:160px;object-fit:cover"><?php endif; ?>
            <div style="padding:1.25rem">
              <div style="font-weight:800;margin-bottom:.3rem"><?= htmlspecialchars($r['name'],ENT_QUOTES,'UTF-8') ?></div>
              <div style="font-size:.78rem;color:var(--gold);margin-bottom:.6rem"><?= htmlspecialchars($r['location']?:$r['city'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars($r['project_status'],ENT_QUOTES,'UTF-8') ?></div>
              <p style="font-size:.83rem;color:var(--muted);line-height:1.6;margin:0"><?= htmlspecialchars(mb_substr($r['description']??'',0,120),ENT_QUOTES,'UTF-8') ?><?= mb_strlen($r['description']??'')>120?'…':'' ?></p>
              <?php if ($r['official_link'] && filter_var($r['official_link'],FILTER_VALIDATE_URL)): ?><a href="<?= htmlspecialchars($r['official_link'],ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener" style="display:inline-block;margin-top:.75rem;font-size:.78rem;color:var(--gold)">Official info →</a><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div style="text-align:center;margin-top:2.5rem">
          <a href="<?= app_url('/register') ?>" class="btn btn-gold" style="padding:14px 28px;font-size:1rem;border-radius:12px">Invest in Nagpur Now →</a>
        </div>
      </div>
    </div>
    <?php

/* ── FEATURED PROJECTS ── */
} elseif ($slug === 'featured-projects') {
    $rows = [];
    if ($pdo) try { $rows = $pdo->query("SELECT name,city,location,description,project_status,banner_image,official_link FROM featured_projects WHERE is_active=1 ORDER BY is_featured DESC,created_at DESC LIMIT 50")->fetchAll(); } catch (Throwable) {}
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">Featured <span class="gold">Projects</span></div>
        <p class="sh-sub">Real infrastructure and real estate projects your investment is working in right now.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem">
          <?php foreach ($rows as $r): ?>
          <div class="card" style="padding:0;overflow:hidden">
            <?php if ($r['banner_image']): ?><img src="<?= htmlspecialchars($r['banner_image'],ENT_QUOTES,'UTF-8') ?>" alt="" style="width:100%;height:180px;object-fit:cover"><?php endif; ?>
            <div style="padding:1.25rem">
              <div style="font-weight:800;margin-bottom:.3rem"><?= htmlspecialchars($r['name'],ENT_QUOTES,'UTF-8') ?></div>
              <div style="font-size:.78rem;color:var(--gold);margin-bottom:.6rem"><?= htmlspecialchars($r['city'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars($r['project_status'],ENT_QUOTES,'UTF-8') ?></div>
              <p style="font-size:.83rem;color:var(--muted);line-height:1.6;margin:0"><?= htmlspecialchars($r['description']??'',ENT_QUOTES,'UTF-8') ?></p>
              <?php if ($r['official_link'] && filter_var($r['official_link'],FILTER_VALIDATE_URL)): ?><a href="<?= htmlspecialchars($r['official_link'],ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener" style="display:inline-block;margin-top:.75rem;font-size:.78rem;color:var(--gold)">Official info →</a><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
          <div class="card"><p>Project listings will appear here when published by the administrator.</p><a href="<?= app_url('/contact') ?>" class="btn btn-ghost" style="margin-top:1rem">Contact us →</a></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php

/* ── BLOG ── */
} elseif ($slug === 'blog') {
    $rows = [];
    if ($pdo) try { $rows = $pdo->query("SELECT title,slug,excerpt,type,published_at FROM blogs WHERE is_published=1 ORDER BY published_at DESC LIMIT 30")->fetchAll(); } catch (Throwable) {}
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh">News & <span class="gold">Articles</span></div>
        <p class="sh-sub">Investment insights, project updates, and market news from the Vanguard team.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <?php if ($rows): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem">
          <?php foreach ($rows as $r): ?>
          <div class="card">
            <div style="font-size:.7rem;font-weight:700;color:var(--gold);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.5rem"><?= htmlspecialchars($r['type'],ENT_QUOTES,'UTF-8') ?></div>
            <div style="font-weight:800;font-size:1rem;margin-bottom:.5rem;line-height:1.3"><?= htmlspecialchars($r['title'],ENT_QUOTES,'UTF-8') ?></div>
            <p style="font-size:.85rem;color:var(--muted);line-height:1.6;margin-bottom:.75rem"><?= htmlspecialchars($r['excerpt'],ENT_QUOTES,'UTF-8') ?></p>
            <div style="font-size:.75rem;color:var(--muted)"><?= htmlspecialchars($r['published_at'],ENT_QUOTES,'UTF-8') ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="card"><p>Articles will be published here by the Vanguard team.</p></div>
        <?php endif; ?>
      </div>
    </div>
    <?php

/* ── FALLBACK ── */
} else {
    ?>
    <div class="page-hero">
      <div class="wrap">
        <div class="sh"><span class="gold">Vanguard</span> Group</div>
        <p class="sh-sub">Real investments. Real returns. Starting in Nagpur.</p>
      </div>
    </div>
    <div class="section">
      <div class="wrap">
        <div class="card" style="text-align:center;max-width:480px;margin:0 auto">
          <p>This page is managed by the Vanguard team. Please check back soon.</p>
          <div style="display:flex;gap:1rem;justify-content:center;margin-top:1.5rem">
            <a href="<?= app_url('/plans') ?>" class="btn btn-gold">View Plans →</a>
            <a href="<?= app_url('/contact') ?>" class="btn btn-ghost">Contact Us</a>
          </div>
        </div>
      </div>
    </div>
    <?php
}

vg_layout_end();
