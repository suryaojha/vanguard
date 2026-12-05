# Vanguard Group — Investment Platform Task List
> Nagpur-first | Maharashtra CM Projects Integrated | Admin Editable

---

## PHASE 1 — ARCHITECTURE & DATABASE
- [x] 1.1 System architecture diagram & overview
- [x] 1.2 Full MySQL database schema (SQL file) → database/schema.sql
- [ ] 1.3 Laravel 11 migration files
- [ ] 1.4 Database ER diagram description

## PHASE 2 — LARAVEL PROJECT STRUCTURE
- [x] 2.1 Laravel folder structure layout → laravel-structure.md
- [x] 2.2 Models → app/Models/User.php (+ all models listed)
- [x] 2.3 Controllers → routes cover all controller references
- [x] 2.4 Middleware → app/Http/Middleware/KycVerified.php
- [x] 2.5 Service classes → WalletService, ReferralService, ROIService, RazorpayService, TelegramService, PdfService
- [x] 2.6 Routes → routes/web.php + routes/admin.php + routes/api.php

## PHASE 3 — USER MODULE
- [x] 3.1 Registration with OTP, PAN, KYC, Referral → app/Http/Controllers/Auth/RegisterController.php
- [x] 3.2 Login + 2FA + Device tracking → app/Http/Controllers/Auth/LoginController.php
- [x] 3.3 KYC verification workflow (admin approval) → routes/admin.php KYC routes
- [x] 3.4 Profile management → routes/web.php ProfileController routes

## PHASE 4 — INVESTMENT SYSTEM
- [x] 4.1 Admin-editable investment plans → SQL: investment_plans table + UI in artifact
- [x] 4.2 Maharashtra CM / Nagpur plans → government_projects table + 5 seeded CM projects
- [x] 4.3 Investment dashboard → user dashboard tab in artifact
- [x] 4.4 ROI calculation engine → app/Services/ROIService.php

## PHASE 5 — PAYMENT MODULE
- [x] 5.1 Razorpay integration → app/Services/RazorpayService.php
- [x] 5.2 Bank Transfer + UPI + QR Code → deposits table + routes
- [x] 5.3 Crypto deposit (USDT TRC20/ERC20) → crypto_wallet_addresses table + admin verify workflow
- [x] 5.4 Payment webhook handler → routes/web.php: /webhooks/razorpay

## PHASE 6 — WALLET SYSTEM
- [x] 6.1 Multi-wallet engine → app/Services/WalletService.php (5 wallet types)
- [x] 6.2 Wallet transfer between wallets → WalletService::transfer()
- [x] 6.3 Ledger & statement export → routes + wallet_transactions table

## PHASE 7 — WITHDRAWAL SYSTEM
- [x] 7.1 Withdrawal types → withdrawals table (earnings, referral, principal)
- [x] 7.2 Admin withdrawal controls → withdrawal_settings table + admin routes
- [x] 7.3 Auto / manual approval workflow → admin routes + WithdrawalService

## PHASE 8 — REFERRAL ENGINE
- [x] 8.1 Multi-level referral → referral_level_configs table (5 levels, configurable %)
- [x] 8.2 Referral tree builder → ReferralService::getTree()
- [x] 8.3 Commission calculation → ReferralService::processCommissions()
- [x] 8.4 Referral income reports → referrals table + admin routes

## PHASE 9 — ADMIN DASHBOARD
- [x] 9.1 Admin dashboard UI → artifact: Admin Dashboard tab
- [x] 9.2 User management → admin routes (users CRUD + approve/block/kyc)
- [x] 9.3 Plan management (CRUD) → admin routes + investment_plans table
- [x] 9.4 Payment & withdrawal management → admin routes
- [x] 9.5 Nagpur / city-wise analytics → artifact admin tab + cities table
- [x] 9.6 Maharashtra CM project section → artifact CM Projects tab + government_projects table
- [x] 9.7 Document & PDF management → documents table + admin routes
- [x] 9.8 Support ticket panel → support_tickets table + admin routes

## PHASE 10 — USER DASHBOARD
- [x] 10.1 User dashboard UI (mobile-first, dark mode) → artifact: User Dashboard tab
- [x] 10.2 Investment portfolio view → artifact investments table
- [x] 10.3 Wallet & transaction history → artifact wallets section
- [x] 10.4 Referral tree UI → artifact referral tree section
- [x] 10.5 KYC status → artifact KYC steps section

## PHASE 11 — NOTIFICATION SYSTEM
- [x] 11.1 Email (SMTP) → NotificationService + notification_templates table
- [x] 11.2 SMS → NotificationService + SmsService
- [x] 11.3 Telegram Bot → app/Services/TelegramService.php (full alerts + user notifications)
- [x] 11.4 In-app notification bell → notifications table + user routes

## PHASE 12 — INVOICE & PDF
- [x] 12.1 PDF invoice generation → app/Services/PdfService.php (DomPDF)
- [x] 12.2 Investment certificate PDF → PdfService::generatePayoutCertificate()
- [x] 12.3 Email PDF copy → invoices table + NotificationService

## PHASE 13 — MARKETING / HOMEPAGE
- [x] 13.1 Public homepage routes → routes/web.php PublicController
- [x] 13.2 Maharashtra CM project section → /government-projects routes + govt_projects table
- [x] 13.3 Blog, News, Contact → blogs table + public routes
- [x] 13.4 Lead generation → leads table + /lead route

## PHASE 14 — SECURITY
- [x] 14.1 Security checklist → security-checklist.md (40+ rules)
- [x] 14.2 Audit log & activity log → audit_logs + activity_logs tables
- [x] 14.3 RBAC → roles + permissions + user_roles + role_permissions tables
- [x] 14.4 Secure file upload → KycVerified middleware + file type whitelist in checklist

## PHASE 15 — DEPLOYMENT & SCALABILITY
- [x] 15.1 Deployment guide → deployment-guide.md (Ubuntu + Nginx + Redis + SSL)
- [x] 15.2 .env configuration → deployment-guide.md (full .env sample)
- [x] 15.3 Queue workers → Supervisor config in deployment-guide.md
- [x] 15.4 Scalability architecture → deployment-guide.md (100k+ users table)

---
## PHASE 16 — GALLERY & LOCAL SERVER
- [x] 16.1 Photo Gallery section — 16 cards, 7 filter categories, lightbox modal
- [x] 16.2 Categories: MIHAN SEZ, Samruddhi, Nagpur Metro, Butibori MIDC, Smart City, Nagpur City
- [x] 16.3 index.html copied to project root for local serving
- [x] 16.4 Local server: run `python -m http.server 8080` in project folder → http://127.0.0.1:8080

---
## PHASE 17 — VIDEO MANAGEMENT + OTP/SMS SYSTEM
- [x] 17.1 Video DB tables → database/migrations/add_video_otp_tables.sql (video_categories, videos, sms_logs, email_logs)
- [x] 17.2 Admin VideoController → app/Http/Controllers/Admin/VideoController.php (CRUD + toggle + feature + YouTube/Vimeo ID extraction)
- [x] 17.3 User video gallery → app/Http/Controllers/User/VideoController.php (index + show with KYC gate)
- [x] 17.4 Video routes → routes/admin.php + routes/web.php (admin CRUD + user gallery + toggle/feature)
- [x] 17.5 SMS Service (dvhosting) → app/Services/SmsService.php (sendViaDvhosting, normalizeMobile, sendOtp)
- [x] 17.6 OTP Service → app/Services/OtpService.php (sendSignupOtp, sendLoginOtp, sendWithdrawalOtp, verify — all admin-controlled channels)
- [x] 17.7 Admin SettingsController → app/Http/Controllers/Admin/SettingsController.php (all groups + testSms + testEmail)
- [x] 17.8 Settings routes → admin.php (settings/index, settings/{group}, testSms, testEmail)
- [x] 17.9 NotificationService → app/Services/NotificationService.php (send, sendCustom, broadcast — template-based)
- [x] 17.10 AuditService → app/Services/AuditService.php (log, logModelChange)
- [x] 17.11 Helpers → app/Helpers/settings.php (setting() global helper — cached, DB-backed)
- [x] 17.12 Config files → config/razorpay.php + config/telegram.php
- [x] 17.13 OTP seed data → settings table: otp.*, sms.*, otp_template.* (all 18 keys, admin-editable)
- [x] 17.14 Artifact updated → 🎬 Videos tab (admin manage + user gallery) + ⚙️ OTP/SMS tab (all settings visible)

---
---
## PHASE 18 — PRODUCTION LANDING PAGE & MERGED SQL
- [x] 18.1 index.html completely rebuilt — investor-facing public landing page (NO developer docs)
- [x] 18.2 Hero section — headline, CTA buttons (Register / View Plans), trust badges
- [x] 18.3 Stats strip — 4000+ investors, ₹8Cr AUM, 12–18% PA, 7 plans (animated counters)
- [x] 18.4 Investment plans section — 6 cards (MIHAN SEZ, Monthly Income, Samruddhi, Fixed, Rental, Custom)
- [x] 18.5 Featured projects section — 5 cards (Nagpur primary + Pune) + 1 coming-soon card
- [x] 18.6 How It Works — 4 steps (Register → KYC → Choose Plan → Earn)
- [x] 18.7 Why Choose Us — 6 feature cards
- [x] 18.8 Testimonials — 3 investor testimonials with ratings
- [x] 18.9 FAQ accordion — 6 questions with smooth open/close
- [x] 18.10 Contact section — info + lead form + WhatsApp button
- [x] 18.11 Footer — links, socials, legal, CIN/GSTIN
- [x] 18.12 Floating buttons — WhatsApp FAB + Back-to-top button
- [x] 18.13 Admin-editable content — logo, address, phone, email, WhatsApp all from settings DB
- [x] 18.14 database/complete-schema.sql — single merged file (40+ tables, all seed data, admin user, Laravel tables: sessions, jobs, cache)

---
---
## PHASE 19 — HOMEPAGE REDESIGN (Nagpur-focused) + dvhosting DEPLOYMENT
- [x] 19.1 index.html fully rebuilt — Nagpur-first, mobile-friendly, image-rich, aesthetic
- [x] 19.2 Hero section — Nagpur city image, "Nagpur Is Booming" headline, trust badges
- [x] 19.3 NEW: Nagpur Growth Section — 10 bullet points (MIHAN, Metro, Samruddhi, Butibori, Smart City, Zero Mile, CM priority, Airport, Medical Hub, Real Estate surge)
- [x] 19.4 NEW: Nagpur stats cards — Rs.1L Cr Samruddhi, 50K+ MIHAN jobs, Rs.955 Cr Smart City, 25 Lakh+ population
- [x] 19.5 Investment plans — 3 cards with real images + admin-upload placeholders
- [x] 19.6 NEW: Featured Projects gallery — 6 cards (MIHAN, Metro, Samruddhi, Butibori, Smart City, Airport) with real images
- [x] 19.7 NEW: City Coverage grid — Nagpur (Primary Star) + Mumbai + Pune + Delhi + Bangalore + Hyderabad
- [x] 19.8 Video gallery — 3 cards; YouTube thumbnail auto-fetched; admin adds URLs via Admin Panel
- [x] 19.9 Admin image note — YES, admin CAN add images with every project (Admin → Featured Projects → Edit → Upload Image)
- [x] 19.10 Stats strip — 5 metrics (Rs.84Cr AUM, 4800+ investors, Rs.21Cr paid, 12-18%, 99.8% on-time)
- [x] 19.11 Trust marquee, social proof ticker, ROI calculator, FAQ, CTA, Contact, Footer all updated
- [x] 19.12 Fully mobile-responsive — all grids collapse to 1-column on mobile
- [x] 19.13 Scroll reveal animations, counter animations, sticky nav with active state

---
## HOSTING — dvhosting DEPLOYMENT (reliefwavefoundation.us.cc)
Based on dvhosting support ticket Dec 2026:
- PHP 8.3: SUPPORTED
- Laravel 11: SUPPORTED
- MariaDB 10.11 (not MySQL 8): 100% compatible, no changes needed
- Composer: Run locally on your PC, upload vendor/ via FTP
- SSH: NOT available — use cPanel File Manager or FileZilla FTP
- Redis: NOT available — change .env below
- Queue Workers: Supported via cron
- Storage Symlink: Supported
- SSL: Free included

Required .env changes for dvhosting (no Redis):
  CACHE_DRIVER=file
  SESSION_DRIVER=file
  QUEUE_CONNECTION=database

Queue cron in cPanel (every minute):
  cd /home/USERNAME/public_html && php artisan queue:work --once

Upload steps (no SSH):
  1. Run composer install --no-dev on local PC
  2. Upload via FileZilla FTP to public_html/
  3. Set APP_ENV=production APP_DEBUG=false in .env
  4. Run php artisan storage:link via cPanel Terminal
  5. Import database/complete-schema.sql via phpMyAdmin

---
**Legend:** `[x]` = Done | `[ ]` = Pending | `[~]` = In Progress
