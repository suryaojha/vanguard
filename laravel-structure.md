# Vanguard Group — Laravel 11 Project Structure

```
vanguard-group/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── ProcessROIPayouts.php
│   │       ├── ProcessWithdrawals.php
│   │       ├── SendInvestmentReminders.php
│   │       └── ExpireDepositRequests.php
│   │
│   ├── Exceptions/
│   │   └── Handler.php
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   ├── RegisterController.php
│   │   │   │   ├── OtpController.php
│   │   │   │   ├── TwoFactorController.php
│   │   │   │   └── ForgotPasswordController.php
│   │   │   │
│   │   │   ├── User/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── InvestmentController.php
│   │   │   │   ├── DepositController.php
│   │   │   │   ├── WithdrawalController.php
│   │   │   │   ├── WalletController.php
│   │   │   │   ├── ReferralController.php
│   │   │   │   ├── KycController.php
│   │   │   │   ├── ProfileController.php
│   │   │   │   ├── SupportController.php
│   │   │   │   └── NotificationController.php
│   │   │   │
│   │   │   ├── Admin/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── UserController.php
│   │   │   │   ├── KycController.php
│   │   │   │   ├── InvestmentPlanController.php
│   │   │   │   ├── InvestmentController.php
│   │   │   │   ├── DepositController.php
│   │   │   │   ├── WithdrawalController.php
│   │   │   │   ├── WalletController.php
│   │   │   │   ├── ReferralController.php
│   │   │   │   ├── GovernmentProjectController.php
│   │   │   │   ├── DocumentController.php
│   │   │   │   ├── BlogController.php
│   │   │   │   ├── SupportController.php
│   │   │   │   ├── SettingsController.php
│   │   │   │   ├── RolesController.php
│   │   │   │   ├── NotificationController.php
│   │   │   │   ├── ReportController.php
│   │   │   │   └── LeadController.php
│   │   │   │
│   │   │   ├── API/
│   │   │   │   ├── V1/
│   │   │   │   │   ├── AuthController.php
│   │   │   │   │   ├── InvestmentController.php
│   │   │   │   │   ├── WalletController.php
│   │   │   │   │   ├── WithdrawalController.php
│   │   │   │   │   └── NotificationController.php
│   │   │   │
│   │   │   ├── Payment/
│   │   │   │   ├── RazorpayController.php
│   │   │   │   └── WebhookController.php
│   │   │   │
│   │   │   └── PublicController.php  (homepage, plans, blog)
│   │   │
│   │   ├── Middleware/
│   │   │   ├── KycVerified.php
│   │   │   ├── TwoFactorAuth.php
│   │   │   ├── AdminRole.php
│   │   │   ├── CheckPermission.php
│   │   │   ├── RateLimit.php
│   │   │   ├── ActivityLogger.php
│   │   │   └── DeviceTracker.php
│   │   │
│   │   └── Requests/
│   │       ├── Auth/
│   │       │   ├── RegisterRequest.php
│   │       │   └── LoginRequest.php
│   │       ├── InvestmentRequest.php
│   │       ├── DepositRequest.php
│   │       ├── WithdrawalRequest.php
│   │       └── KycRequest.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── UserKycDocument.php
│   │   ├── UserBankAccount.php
│   │   ├── UserNominee.php
│   │   ├── UserDevice.php
│   │   ├── Role.php
│   │   ├── Permission.php
│   │   ├── InvestmentPlan.php
│   │   ├── InvestmentPlanCategory.php
│   │   ├── PlanRoiSlab.php
│   │   ├── Investment.php
│   │   ├── InvestmentPayout.php
│   │   ├── Wallet.php
│   │   ├── WalletTransaction.php
│   │   ├── Deposit.php
│   │   ├── Withdrawal.php
│   │   ├── WithdrawalSetting.php
│   │   ├── Referral.php
│   │   ├── ReferralLevelConfig.php
│   │   ├── Notification.php
│   │   ├── NotificationTemplate.php
│   │   ├── SupportTicket.php
│   │   ├── SupportTicketReply.php
│   │   ├── GovernmentProject.php
│   │   ├── Document.php
│   │   ├── Blog.php
│   │   ├── BlogCategory.php
│   │   ├── Setting.php
│   │   ├── City.php
│   │   ├── Lead.php
│   │   ├── Testimonial.php
│   │   ├── Faq.php
│   │   ├── Invoice.php
│   │   ├── AuditLog.php
│   │   └── ActivityLog.php
│   │
│   ├── Services/
│   │   ├── WalletService.php
│   │   ├── ReferralService.php
│   │   ├── ROIService.php
│   │   ├── InvestmentService.php
│   │   ├── WithdrawalService.php
│   │   ├── RazorpayService.php
│   │   ├── TelegramService.php
│   │   ├── SmsService.php
│   │   ├── PdfService.php
│   │   ├── KycService.php
│   │   ├── OtpService.php
│   │   ├── NotificationService.php
│   │   └── AuditService.php
│   │
│   ├── Jobs/
│   │   ├── SendEmailNotification.php
│   │   ├── SendSmsNotification.php
│   │   ├── SendTelegramMessage.php
│   │   ├── ProcessROIPayout.php
│   │   ├── GenerateInvoicePdf.php
│   │   └── CreditReferralCommission.php
│   │
│   ├── Events/
│   │   ├── InvestmentCreated.php
│   │   ├── DepositConfirmed.php
│   │   ├── WithdrawalProcessed.php
│   │   ├── KycStatusChanged.php
│   │   └── UserRegistered.php
│   │
│   └── Listeners/
│       ├── SendInvestmentConfirmation.php
│       ├── CreditReferralOnInvestment.php
│       ├── SendDepositNotification.php
│       └── SendKycStatusNotification.php
│
├── config/
│   ├── vanguard.php          (custom app config)
│   ├── razorpay.php
│   └── telegram.php
│
├── database/
│   ├── migrations/           (one file per table, see migrations/)
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── RoleSeeder.php
│   │   ├── CitySeeder.php
│   │   ├── PlanCategorySeeder.php
│   │   ├── GovernmentProjectSeeder.php
│   │   ├── SettingsSeeder.php
│   │   └── ReferralConfigSeeder.php
│   └── factories/
│
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   │   ├── app.blade.php       (user layout)
│   │   │   ├── admin.blade.php     (admin layout)
│   │   │   └── public.blade.php    (homepage layout)
│   │   ├── auth/
│   │   ├── user/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── investments/
│   │   │   ├── wallet/
│   │   │   ├── deposits/
│   │   │   ├── withdrawals/
│   │   │   ├── referrals/
│   │   │   ├── kyc/
│   │   │   └── support/
│   │   ├── admin/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── users/
│   │   │   ├── investments/
│   │   │   ├── plans/
│   │   │   ├── deposits/
│   │   │   ├── withdrawals/
│   │   │   ├── referrals/
│   │   │   ├── government-projects/
│   │   │   ├── documents/
│   │   │   ├── blogs/
│   │   │   ├── settings/
│   │   │   └── reports/
│   │   ├── public/
│   │   │   ├── home.blade.php
│   │   │   ├── plans.blade.php
│   │   │   ├── nagpur.blade.php
│   │   │   ├── government-projects.blade.php
│   │   │   ├── blog.blade.php
│   │   │   └── contact.blade.php
│   │   └── pdf/
│   │       ├── investment-invoice.blade.php
│   │       └── payout-certificate.blade.php
│   │
│   ├── js/
│   └── css/
│
├── routes/
│   ├── web.php
│   ├── api.php
│   └── admin.php
│
├── storage/
│   └── app/
│       ├── kyc/
│       ├── invoices/
│       ├── documents/
│       └── brochures/
│
└── .env
```
