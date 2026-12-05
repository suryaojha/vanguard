<?php

namespace App\Services;

use App\Models\OtpVerification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class OtpService
{
    public function __construct(
        private SmsService $smsService
    ) {}

    /**
     * Generate and send OTP based on admin-configured channel
     * Channel is determined by admin setting: otp.signup_otp_channel (email/sms/both)
     */
    public function sendSignupOtp(string $mobile, string $email, string $name = ''): array
    {
        // Check if admin requires OTP at signup
        if (!setting('otp.signup_otp_required', false)) {
            return ['required' => false, 'message' => 'OTP not required for signup'];
        }

        $channel = setting('otp.signup_otp_channel', 'sms'); // email | sms | both
        return $this->dispatch($mobile, $email, $name, 'mobile_verify', $channel);
    }

    public function sendLoginOtp(string $mobile, string $email, string $name = ''): array
    {
        if (!setting('otp.login_otp_required', false)) {
            return ['required' => false];
        }
        $channel = setting('otp.login_otp_channel', 'sms');
        return $this->dispatch($mobile, $email, $name, 'login', $channel);
    }

    public function sendWithdrawalOtp(string $mobile, string $email, string $name = ''): array
    {
        if (!setting('otp.withdrawal_otp_required', true)) {
            return ['required' => false];
        }
        $channel = setting('otp.withdrawal_otp_channel', 'sms');
        return $this->dispatch($mobile, $email, $name, 'withdrawal', $channel);
    }

    public function sendPasswordResetOtp(string $mobile, string $email, string $name = ''): array
    {
        // Password reset always uses both channels
        return $this->dispatch($mobile, $email, $name, 'password_reset', 'both');
    }

    /**
     * Core dispatch — generate OTP, store, send on requested channel(s)
     */
    private function dispatch(
        string $mobile,
        string $email,
        string $name,
        string $type,
        string $channel // 'email' | 'sms' | 'both'
    ): array {
        // Check cooldown
        $cooldown = (int) setting('otp.otp_resend_cooldown_seconds', 60);
        $recent = OtpVerification::where('mobile', $mobile)
            ->where('type', $type)
            ->where('created_at', '>=', now()->subSeconds($cooldown))
            ->whereNull('used_at')
            ->exists();

        if ($recent) {
            return [
                'required' => true,
                'success'  => false,
                'message'  => "Please wait {$cooldown} seconds before requesting another OTP.",
                'cooldown' => $cooldown,
            ];
        }

        $otp     = $this->generate();
        $expiry  = (int) setting('otp.otp_expiry_minutes', 10);

        OtpVerification::create([
            'mobile'     => $mobile,
            'email'      => $email,
            'otp'        => bcrypt($otp), // Store hashed
            'type'       => $type,
            'expires_at' => now()->addMinutes($expiry),
            'attempts'   => 0,
        ]);

        $sent = ['sms' => false, 'email' => false];

        if (in_array($channel, ['sms', 'both'])) {
            $sent['sms'] = $this->smsService->sendOtp($mobile, $otp, $name);
        }

        if (in_array($channel, ['email', 'both'])) {
            $sent['email'] = $this->sendEmailOtp($email, $name, $otp, $expiry);
        }

        $success = $sent['sms'] || $sent['email'];

        return [
            'required'  => true,
            'success'   => $success,
            'channel'   => $channel,
            'sent'      => $sent,
            'expiry'    => $expiry,
            'message'   => $success
                ? "OTP sent via " . $this->channelLabel($channel, $mobile, $email)
                : "Failed to send OTP. Please try again.",
            // Only expose masked info, never the actual OTP
            'masked_mobile' => $this->maskMobile($mobile),
            'masked_email'  => $this->maskEmail($email),
        ];
    }

    /**
     * Verify OTP submitted by user
     */
    public function verify(string $mobile, string $otpInput, string $type): array
    {
        $maxAttempts = (int) setting('otp.otp_max_attempts', 3);

        $record = OtpVerification::where('mobile', $mobile)
            ->where('type', $type)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', $maxAttempts)
            ->latest()
            ->first();

        if (!$record) {
            return ['success' => false, 'message' => 'OTP expired or not found. Please request a new OTP.'];
        }

        $record->increment('attempts');

        if (!password_verify($otpInput, $record->otp)) {
            $remaining = $maxAttempts - $record->attempts;
            return [
                'success'   => false,
                'message'   => $remaining > 0
                    ? "Invalid OTP. {$remaining} attempt(s) remaining."
                    : "Too many failed attempts. Please request a new OTP.",
            ];
        }

        $record->update(['used_at' => now()]);

        return ['success' => true, 'message' => 'OTP verified successfully.'];
    }

    private function sendEmailOtp(string $email, string $name, string $otp, int $expiry): bool
    {
        try {
            $subject = setting('otp_template.email_subject', 'Your OTP for Vanguard Group');
            $template = setting('otp_template.email_body',
                "Dear {name},\n\nYour OTP: {otp}\n\nValid for {expiry} minutes.\n\nVanguard Group"
            );
            $body = str_replace(['{name}', '{otp}', '{expiry}'], [$name, $otp, $expiry], $template);

            Mail::raw($body, function ($msg) use ($email, $name, $subject) {
                $msg->to($email, $name)->subject($subject);
            });
            return true;
        } catch (\Exception $e) {
            Log::error("OTP email failed to {$email}: " . $e->getMessage());
            return false;
        }
    }

    private function generate(): string
    {
        $length = (int) setting('otp.otp_length', 6);
        $max = pow(10, $length) - 1;
        $min = pow(10, $length - 1);
        return (string) random_int($min, $max);
    }

    private function maskMobile(string $m): string
    {
        return 'XXXXXX' . substr($m, -4);
    }

    private function maskEmail(string $e): string
    {
        [$local, $domain] = explode('@', $e, 2);
        return substr($local, 0, 2) . str_repeat('*', max(2, strlen($local) - 2)) . '@' . $domain;
    }

    private function channelLabel(string $channel, string $mobile, string $email): string
    {
        return match($channel) {
            'sms'  => "SMS to " . $this->maskMobile($mobile),
            'email'=> "Email to " . $this->maskEmail($email),
            'both' => "SMS & Email",
            default=> $channel,
        };
    }
}
