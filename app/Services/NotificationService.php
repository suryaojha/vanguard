<?php

namespace App\Services;

use App\Models\{User, Notification};
use Illuminate\Support\Facades\Log;

class NotificationService
{
    private array $templates = [
        'user_registered' => [
            'title'   => 'Welcome to Vanguard Group!',
            'message' => 'Welcome {name}! Your account is created. Complete KYC to start investing in Nagpur\'s growth.',
            'type'    => 'success',
        ],
        'kyc_submitted' => [
            'title'   => 'KYC Submitted',
            'message' => 'Your KYC documents have been submitted and are under review. We\'ll notify you within 24–48 hours.',
            'type'    => 'info',
        ],
        'kyc_approved' => [
            'title'   => 'KYC Approved!',
            'message' => 'Congratulations! Your KYC has been approved. You can now invest in our plans.',
            'type'    => 'success',
        ],
        'kyc_rejected' => [
            'title'   => 'KYC Rejected',
            'message' => 'Your KYC was rejected. Reason: {reason}. Please re-submit with correct documents.',
            'type'    => 'error',
        ],
        'investment_created' => [
            'title'   => 'Investment Confirmed',
            'message' => 'Your investment of ₹{amount} in {plan_name} has been confirmed. Expected return: ₹{expected_return}.',
            'type'    => 'success',
        ],
        'payout_credited' => [
            'title'   => 'ROI Payout Credited',
            'message' => '₹{amount} ROI payout credited to your wallet for investment #{investment_id}.',
            'type'    => 'success',
        ],
        'referral_commission' => [
            'title'   => 'Referral Commission Earned',
            'message' => 'You earned ₹{amount} referral commission (Level {level}) from {referred_name}\'s investment.',
            'type'    => 'success',
        ],
        'deposit_confirmed' => [
            'title'   => 'Deposit Confirmed',
            'message' => '₹{amount} has been credited to your wallet. TXN: {txn_id}.',
            'type'    => 'success',
        ],
        'withdrawal_processed' => [
            'title'   => 'Withdrawal Processed',
            'message' => '₹{amount} withdrawal to your bank account is being processed. TXN: {txn_id}.',
            'type'    => 'info',
        ],
        'withdrawal_completed' => [
            'title'   => 'Withdrawal Completed',
            'message' => '₹{amount} has been transferred to your bank account successfully.',
            'type'    => 'success',
        ],
    ];

    /**
     * Send notification to a user
     */
    public function send(User $user, string $event, array $data = []): void
    {
        $template = $this->templates[$event] ?? null;
        if (!$template) {
            Log::warning("Unknown notification event: {$event}");
            return;
        }

        $message = $this->interpolate($template['message'], $data);
        $title   = $this->interpolate($template['title'], $data);

        Notification::create([
            'user_id'    => $user->id,
            'type'       => $template['type'],
            'title'      => $title,
            'message'    => $message,
            'data'       => $data ? json_encode($data) : null,
            'is_read'    => false,
        ]);
    }

    /**
     * Send a custom notification (admin-to-user)
     */
    public function sendCustom(User $user, string $title, string $message, string $type = 'info', array $data = []): void
    {
        Notification::create([
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'data'    => $data ? json_encode($data) : null,
            'is_read' => false,
        ]);
    }

    /**
     * Broadcast to all users (admin mass notification)
     */
    public function broadcast(string $title, string $message, string $type = 'info'): int
    {
        $users = User::where('status', 'active')->pluck('id');
        $rows  = $users->map(fn($id) => [
            'user_id'    => $id,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'is_read'    => false,
            'created_at' => now(),
            'updated_at' => now(),
        ])->toArray();

        Notification::insert($rows);
        return count($rows);
    }

    private function interpolate(string $template, array $data): string
    {
        foreach ($data as $key => $value) {
            $template = str_replace("{{$key}}", $value, $template);
        }
        return $template;
    }
}
