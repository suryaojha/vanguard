<?php

namespace App\Services;

use App\Models\{SmsLog, Setting};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private array $config;

    public function __construct()
    {
        $this->config = [
            'provider'    => setting('sms.provider', 'dvhosting'),
            'enabled'     => (bool) setting('sms.is_enabled', true),
            'api_url'     => setting('sms.dvhosting_api_url', 'https://dvhosting.in/api/sms/send'),
            'username'    => setting('sms.dvhosting_username', ''),
            'password'    => setting('sms.dvhosting_password', ''),
            'sender_id'   => setting('sms.dvhosting_sender_id', 'VANGRD'),
            'sms_type'    => setting('sms.dvhosting_sms_type', 'text'),
            'route'       => setting('sms.dvhosting_route', 'TA'),
        ];
    }

    /**
     * Send SMS via dvhosting API (or configured provider)
     */
    public function send(string $mobile, string $message): bool
    {
        if (!$this->config['enabled']) {
            Log::info("SMS disabled. Would have sent to {$mobile}: {$message}");
            return true;
        }

        $mobile = $this->normalizeMobile($mobile);

        $log = SmsLog::create([
            'mobile'   => $mobile,
            'message'  => $message,
            'provider' => $this->config['provider'],
            'status'   => 'pending',
        ]);

        try {
            $result = match($this->config['provider']) {
                'dvhosting' => $this->sendViaDvhosting($mobile, $message),
                'msg91'     => $this->sendViaMsg91($mobile, $message),
                default     => $this->sendViaDvhosting($mobile, $message),
            };

            $log->update([
                'status'       => $result['success'] ? 'sent' : 'failed',
                'api_response' => json_encode($result['response'] ?? []),
                'reference_id' => $result['reference_id'] ?? null,
                'sent_at'      => $result['success'] ? now() : null,
            ]);

            if (!$result['success']) {
                Log::error("SMS failed to {$mobile}: " . json_encode($result));
            }

            return $result['success'];

        } catch (\Exception $e) {
            $log->update(['status' => 'failed', 'api_response' => $e->getMessage()]);
            Log::error("SMS exception to {$mobile}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * dvhosting.in SMS API integration
     * API Docs: https://dvhosting.in/sms-api
     */
    private function sendViaDvhosting(string $mobile, string $message): array
    {
        if (empty($this->config['username']) || empty($this->config['password'])) {
            return ['success' => false, 'response' => ['error' => 'dvhosting credentials not configured']];
        }

        // dvhosting API — POST method
        $response = Http::timeout(15)->post($this->config['api_url'], [
            'username'  => $this->config['username'],
            'password'  => $this->config['password'],
            'sender'    => $this->config['sender_id'],
            'to'        => $mobile,
            'message'   => $message,
            'type'      => $this->config['sms_type'],
            'route'     => $this->config['route'],
        ]);

        $body = $response->json() ?? ['raw' => $response->body()];

        // dvhosting returns status code in response
        $success = $response->successful()
            && !str_contains(strtolower($response->body()), 'error')
            && !str_contains(strtolower($response->body()), 'failed');

        return [
            'success'      => $success,
            'response'     => $body,
            'reference_id' => $body['message_id'] ?? $body['msgid'] ?? null,
        ];
    }

    /**
     * Fallback: msg91 integration (if provider switched)
     */
    private function sendViaMsg91(string $mobile, string $message): array
    {
        $response = Http::timeout(15)
            ->withHeaders(['authkey' => setting('sms.msg91_authkey', '')])
            ->post('https://api.msg91.com/api/v5/sms', [
                'sender'  => $this->config['sender_id'],
                'route'   => '4',
                'mobiles' => $mobile,
                'message' => $message,
            ]);

        return [
            'success'      => $response->successful(),
            'response'     => $response->json(),
            'reference_id' => $response->json()['request_id'] ?? null,
        ];
    }

    /**
     * Send OTP SMS using admin-configured template
     */
    public function sendOtp(string $mobile, string $otp, string $name = ''): bool
    {
        $template = setting('otp_template.sms_body',
            'Your OTP for Vanguard Group: {otp}. Valid {expiry} mins. Do not share. -Vanguard Group'
        );

        $message = str_replace(
            ['{name}', '{otp}', '{expiry}'],
            [$name, $otp, setting('otp.otp_expiry_minutes', 10)],
            $template
        );

        return $this->send($mobile, $message);
    }

    /**
     * Send investment confirmation SMS
     */
    public function sendInvestmentAlert(string $mobile, string $name, string $planName, float $amount): bool
    {
        $message = "Dear {$name}, your investment of Rs.{$amount} in {$planName} is confirmed. ID: VG-INV. -Vanguard Group Nagpur";
        return $this->send($mobile, $message);
    }

    /**
     * Send withdrawal status SMS
     */
    public function sendWithdrawalStatus(string $mobile, string $name, float $amount, string $status): bool
    {
        $message = "Dear {$name}, your withdrawal of Rs.{$amount} is {$status}. For queries: +91-712-1234567 -Vanguard Group";
        return $this->send($mobile, $message);
    }

    private function normalizeMobile(string $mobile): string
    {
        // Remove +91, 0, spaces, dashes
        $mobile = preg_replace('/[\s\-\(\)]/', '', $mobile);
        if (str_starts_with($mobile, '+91')) {
            $mobile = substr($mobile, 3);
        } elseif (str_starts_with($mobile, '91') && strlen($mobile) === 12) {
            $mobile = substr($mobile, 2);
        } elseif (str_starts_with($mobile, '0')) {
            $mobile = substr($mobile, 1);
        }
        return '91' . $mobile; // dvhosting expects 91XXXXXXXXXX
    }
}
