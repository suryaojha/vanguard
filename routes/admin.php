<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\{
    DashboardController, UserController, KycController,
    InvestmentPlanController, InvestmentController,
    DepositController, WithdrawalController, WalletController,
    ReferralController, GovernmentProjectController, DocumentController,
    BlogController, SupportController, SettingsController,
    RolesController, NotificationController, ReportController, LeadController,
    VideoController
};

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');

    // Users
    Route::resource('users', UserController::class);
    Route::post('/users/{id}/approve', [UserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{id}/block', [UserController::class, 'block'])->name('users.block');
    Route::post('/users/{id}/credit-wallet', [UserController::class, 'creditWallet'])->name('users.credit-wallet');
    Route::get('/users/{id}/activity', [UserController::class, 'activity'])->name('users.activity');

    // KYC
    Route::get('/kyc', [KycController::class, 'index'])->name('kyc.index');
    Route::get('/kyc/{id}', [KycController::class, 'show'])->name('kyc.show');
    Route::post('/kyc/{id}/approve', [KycController::class, 'approve'])->name('kyc.approve');
    Route::post('/kyc/{id}/reject', [KycController::class, 'reject'])->name('kyc.reject');

    // Investment Plans (admin editable)
    Route::resource('plans', InvestmentPlanController::class);
    Route::post('/plans/{id}/toggle', [InvestmentPlanController::class, 'toggle'])->name('plans.toggle');
    Route::post('/plans/{id}/feature', [InvestmentPlanController::class, 'feature'])->name('plans.feature');

    // Investments
    Route::get('/investments', [InvestmentController::class, 'index'])->name('investments.index');
    Route::get('/investments/{id}', [InvestmentController::class, 'show'])->name('investments.show');
    Route::post('/investments/{id}/approve', [InvestmentController::class, 'approve'])->name('investments.approve');
    Route::post('/investments/{id}/cancel', [InvestmentController::class, 'cancel'])->name('investments.cancel');

    // Deposits
    Route::get('/deposits', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('/deposits/{id}', [DepositController::class, 'show'])->name('deposits.show');
    Route::post('/deposits/{id}/approve', [DepositController::class, 'approve'])->name('deposits.approve');
    Route::post('/deposits/{id}/reject', [DepositController::class, 'reject'])->name('deposits.reject');

    // Withdrawals
    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::get('/withdrawals/{id}', [WithdrawalController::class, 'show'])->name('withdrawals.show');
    Route::post('/withdrawals/{id}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
    Route::post('/withdrawals/{id}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
    Route::post('/withdrawals/{id}/complete', [WithdrawalController::class, 'complete'])->name('withdrawals.complete');
    Route::get('/withdrawal-settings', [WithdrawalController::class, 'settings'])->name('withdrawals.settings');
    Route::post('/withdrawal-settings', [WithdrawalController::class, 'saveSettings'])->name('withdrawals.settings.save');

    // Wallets
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::get('/wallets/{userId}', [WalletController::class, 'show'])->name('wallets.show');

    // Referral
    Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/settings', [ReferralController::class, 'settings'])->name('referrals.settings');
    Route::post('/referrals/settings', [ReferralController::class, 'saveSettings'])->name('referrals.settings.save');

    // Featured Projects (admin editable — India-wide, Nagpur primary focus)
    Route::resource('featured-projects', GovernmentProjectController::class);
    Route::post('/featured-projects/{id}/toggle', [GovernmentProjectController::class, 'toggle'])->name('featured-projects.toggle');
    Route::post('/featured-projects/{id}/feature', [GovernmentProjectController::class, 'feature'])->name('featured-projects.feature');

    // Documents
    Route::resource('documents', DocumentController::class);
    Route::post('/documents/{id}/toggle', [DocumentController::class, 'toggle'])->name('documents.toggle');

    // Blogs & News
    Route::resource('blogs', BlogController::class);
    Route::post('/blogs/{id}/publish', [BlogController::class, 'publish'])->name('blogs.publish');

    // Support Tickets
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::get('/support/{id}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{id}/reply', [SupportController::class, 'reply'])->name('support.reply');
    Route::post('/support/{id}/close', [SupportController::class, 'close'])->name('support.close');
    Route::post('/support/{id}/assign', [SupportController::class, 'assign'])->name('support.assign');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/broadcast', [NotificationController::class, 'broadcast'])->name('notifications.broadcast');

    // Reports
    Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/reports/investments', [ReportController::class, 'investments'])->name('reports.investments');
    Route::get('/reports/users', [ReportController::class, 'users'])->name('reports.users');
    Route::get('/reports/city-analytics', [ReportController::class, 'cityAnalytics'])->name('reports.city');
    Route::get('/reports/referrals', [ReportController::class, 'referrals'])->name('reports.referrals');
    Route::get('/reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');

    // Leads / CRM
    Route::resource('leads', LeadController::class);

    // Roles & Permissions
    Route::resource('roles', RolesController::class);

    // Video Management
    Route::resource('videos', VideoController::class);
    Route::post('/videos/{video}/toggle', [VideoController::class, 'toggle'])->name('videos.toggle');
    Route::post('/videos/{video}/feature', [VideoController::class, 'feature'])->name('videos.feature');

    // Settings (all groups — OTP, SMS/dvhosting, Razorpay, Telegram, etc.)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'save'])->name('settings.save');
    Route::get('/settings/{group}', [SettingsController::class, 'group'])->name('settings.group');
    Route::post('/settings/test-sms', [SettingsController::class, 'testSms'])->name('settings.test-sms');
    Route::post('/settings/test-email', [SettingsController::class, 'testEmail'])->name('settings.test-email');
});
