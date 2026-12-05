<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PublicController};
use App\Http\Controllers\Auth\{LoginController, RegisterController, OtpController, TwoFactorController, ForgotPasswordController};
use App\Http\Controllers\User\{DashboardController, InvestmentController, DepositController, WithdrawalController, WalletController, ReferralController, KycController, ProfileController, SupportController, NotificationController, VideoController as UserVideoController};
use App\Http\Controllers\Payment\{RazorpayController, WebhookController};

// ===================== PUBLIC =====================
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/plans', [PublicController::class, 'plans'])->name('plans');
Route::get('/plans/{slug}', [PublicController::class, 'planDetail'])->name('plans.detail');
Route::get('/nagpur', [PublicController::class, 'nagpur'])->name('nagpur');
Route::get('/featured-projects', [PublicController::class, 'featuredProjects'])->name('featured.projects');
Route::get('/featured-projects/{slug}', [PublicController::class, 'featuredProjectDetail'])->name('featured.projects.detail');
Route::get('/blog', [PublicController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [PublicController::class, 'blogPost'])->name('blog.post');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
Route::get('/faq', [PublicController::class, 'faq'])->name('faq');
Route::post('/lead', [PublicController::class, 'submitLead'])->name('lead.submit');
Route::post('/newsletter', [PublicController::class, 'newsletter'])->name('newsletter');

// ===================== AUTH =====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
    Route::post('/otp/send', [OtpController::class, 'send'])->name('otp.send');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp']);
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.reset');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');
Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/2fa', [TwoFactorController::class, 'show'])->name('2fa');
    Route::post('/2fa', [TwoFactorController::class, 'verify']);
});

// ===================== USER PANEL =====================
Route::middleware(['auth', 'verified', '2fa.passed'])->prefix('dashboard')->name('user.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Investments
    Route::get('/investments', [InvestmentController::class, 'index'])->name('investments');
    Route::get('/investments/{id}', [InvestmentController::class, 'show'])->name('investments.show');
    Route::post('/investments', [InvestmentController::class, 'create'])->name('investments.create')->middleware('kyc');
    Route::get('/investments/{id}/invoice', [InvestmentController::class, 'downloadInvoice'])->name('investments.invoice');

    // Deposits
    Route::get('/deposit', [DepositController::class, 'index'])->name('deposit');
    Route::post('/deposit/razorpay', [DepositController::class, 'razorpayInit'])->name('deposit.razorpay');
    Route::post('/deposit/bank', [DepositController::class, 'bankTransfer'])->name('deposit.bank');
    Route::post('/deposit/crypto', [DepositController::class, 'crypto'])->name('deposit.crypto');
    Route::get('/deposit/history', [DepositController::class, 'history'])->name('deposit.history');

    // Withdrawals
    Route::get('/withdrawal', [WithdrawalController::class, 'index'])->name('withdrawal');
    Route::post('/withdrawal', [WithdrawalController::class, 'request'])->name('withdrawal.request')->middleware('kyc');
    Route::get('/withdrawal/history', [WithdrawalController::class, 'history'])->name('withdrawal.history');

    // Wallet
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet');
    Route::post('/wallet/transfer', [WalletController::class, 'transfer'])->name('wallet.transfer');
    Route::get('/wallet/statement', [WalletController::class, 'statement'])->name('wallet.statement');
    Route::get('/wallet/export', [WalletController::class, 'export'])->name('wallet.export');

    // Referral
    Route::get('/referral', [ReferralController::class, 'index'])->name('referral');
    Route::get('/referral/tree', [ReferralController::class, 'tree'])->name('referral.tree');
    Route::get('/referral/income', [ReferralController::class, 'income'])->name('referral.income');

    // KYC
    Route::get('/kyc', [KycController::class, 'index'])->name('kyc');
    Route::post('/kyc', [KycController::class, 'submit'])->name('kyc.submit');
    Route::post('/kyc/bank', [KycController::class, 'saveBank'])->name('kyc.bank');
    Route::post('/kyc/nominee', [KycController::class, 'saveNominee'])->name('kyc.nominee');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');
    Route::post('/profile/2fa', [ProfileController::class, 'toggle2fa'])->name('profile.2fa');

    // Support
    Route::get('/support', [SupportController::class, 'index'])->name('support');
    Route::post('/support', [SupportController::class, 'create'])->name('support.create');
    Route::get('/support/{id}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{id}/reply', [SupportController::class, 'reply'])->name('support.reply');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');

    // Video Gallery
    Route::get('/videos', [UserVideoController::class, 'index'])->name('videos');
    Route::get('/videos/{slug}', [UserVideoController::class, 'show'])->name('videos.show');
});

// ===================== PAYMENTS =====================
Route::post('/payment/razorpay/callback', [RazorpayController::class, 'callback'])->name('payment.razorpay.callback');
Route::post('/webhooks/razorpay', [WebhookController::class, 'razorpay'])->name('webhooks.razorpay');
