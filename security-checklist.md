# Vanguard Group — Security Checklist

## Authentication & Session
- [x] bcrypt / Argon2 password hashing (Laravel default)
- [x] OTP-based mobile verification (6-digit, 10 min expiry, max 3 attempts)
- [x] Email verification before login
- [x] Two-Factor Authentication (TOTP via Google Authenticator)
- [x] Device tracking with trusted device management
- [x] Session invalidation on password change
- [x] Session lifetime: 2 hours (configurable)
- [x] Concurrent session limit per user
- [x] Secure cookie: `httponly`, `samesite=strict`, `secure` (HTTPS only)

## Input Validation & Injection Prevention
- [x] CSRF protection on all state-changing routes (Laravel default)
- [x] Form Request validation on all inputs
- [x] SQL injection: Eloquent ORM with parameterized queries only
- [x] XSS: Blade `{{ }}` auto-escaping, HTML Purifier for rich text
- [x] File upload: type whitelist (jpg, png, pdf only), virus scan hook
- [x] Filename sanitization before storage
- [x] Max file size enforcement (server + client)

## Rate Limiting
- [x] Login: 5 attempts per 15 min per IP
- [x] OTP: 3 sends per hour per mobile
- [x] Registration: 3 per IP per hour
- [x] API: 60 req/min authenticated, 20/min guest
- [x] Withdrawal: 1 request per 24 hours per user (configurable)
- [x] Deposit: 5 pending deposits max at once

## KYC & Compliance
- [x] PAN name must match profile name (admin verified)
- [x] Bank account holder name must match KYC name
- [x] Withdrawal bank account must match verified KYC name
- [x] Admin approval required before any deposit becomes active
- [x] No auto-credit for crypto without admin hash verification
- [x] KYC documents stored in private storage (not public web)
- [x] TDS deduction at 10% above ₹40,000 annual payout

## RBAC & Access Control
- [x] Role-based access control (super-admin, admin, finance, support, investor)
- [x] Granular permission system per module
- [x] Admin routes behind admin middleware
- [x] User can only access their own data (scoped queries)
- [x] Soft delete for all sensitive records

## Audit & Monitoring
- [x] Audit log: all create/update/delete on critical models
- [x] Activity log: login, logout, deposit, withdrawal, KYC, password change
- [x] Admin action logging with IP, user-agent
- [x] Failed login attempt tracking with IP ban after threshold
- [x] Telegram alert to admin on: large deposits, withdrawals, KYC submissions

## API Security
- [x] Laravel Sanctum token auth for API
- [x] Token expiry: 24 hours
- [x] HTTPS enforced (redirect HTTP → HTTPS in middleware)
- [x] CORS: whitelist of allowed origins
- [x] API versioning (v1)

## Payment Security
- [x] Razorpay signature verification on every callback
- [x] Webhook signature verification using HMAC-SHA256
- [x] No amount trust from frontend — always verify server-side
- [x] Crypto deposits never auto-credited; require txn hash + admin verification
- [x] Idempotency checks: prevent duplicate deposit crediting

## Production Hardening
- [x] APP_DEBUG=false in production
- [x] Error pages do not expose stack traces
- [x] .env never in version control
- [x] Storage/kyc outside public web root
- [x] Database: separate read replica for reports
- [x] Redis: password-protected, bound to localhost
- [x] Nginx: server_tokens off, security headers
- [x] SSL/TLS: Let's Encrypt or Comodo, TLS 1.2+ only
- [x] Regular backups: daily DB + files, 30-day retention
- [x] Dependency audit: `composer audit` in CI pipeline
