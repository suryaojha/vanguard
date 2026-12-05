<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'mobile', 'password',
        'pan_number', 'aadhaar_number', 'date_of_birth', 'gender',
        'address', 'city', 'state', 'pincode',
        'referral_code', 'referred_by',
        'kyc_status', 'status', 'two_factor_enabled',
        'telegram_chat_id', 'profile_photo',
        'mobile_verified_at', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'kyc_approved_at' => 'datetime',
        'last_login_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'date_of_birth' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($user) {
            $user->referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
        });
        static::created(function ($user) {
            // Auto-create all 5 wallets
            $types = ['main', 'deposit', 'investment', 'referral', 'bonus'];
            foreach ($types as $type) {
                $user->wallets()->create(['wallet_type' => $type]);
            }
        });
    }

    public function wallets() { return $this->hasMany(Wallet::class); }
    public function wallet($type = 'main') { return $this->wallets()->where('wallet_type', $type)->first(); }
    public function kycDocuments() { return $this->hasMany(UserKycDocument::class); }
    public function bankAccounts() { return $this->hasMany(UserBankAccount::class); }
    public function primaryBankAccount() { return $this->hasOne(UserBankAccount::class)->where('is_primary', 1); }
    public function nominees() { return $this->hasMany(UserNominee::class); }
    public function devices() { return $this->hasMany(UserDevice::class); }
    public function investments() { return $this->hasMany(Investment::class); }
    public function deposits() { return $this->hasMany(Deposit::class); }
    public function withdrawals() { return $this->hasMany(Withdrawal::class); }
    public function referrals() { return $this->hasMany(Referral::class, 'referrer_id'); }
    public function referrer() { return $this->belongsTo(User::class, 'referred_by'); }
    public function roles() { return $this->belongsToMany(Role::class, 'user_roles'); }
    public function notifications() { return $this->hasMany(Notification::class); }
    public function tickets() { return $this->hasMany(SupportTicket::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }

    public function isAdmin(): bool { return $this->roles()->whereIn('slug', ['admin', 'super-admin'])->exists(); }
    public function isSuperAdmin(): bool { return $this->roles()->where('slug', 'super-admin')->exists(); }
    public function isKycApproved(): bool { return $this->kyc_status === 'approved'; }
    public function isMobileVerified(): bool { return !is_null($this->mobile_verified_at); }

    public function hasPermission(string $slug): bool
    {
        return $this->roles()->with('permissions')->get()
            ->flatMap(fn($r) => $r->permissions)
            ->pluck('slug')
            ->contains($slug);
    }

    public function totalInvested(): float
    {
        return (float) $this->investments()->where('status', 'active')->sum('amount');
    }

    public function totalEarned(): float
    {
        return (float) $this->investments()->sum('total_earned');
    }
}
