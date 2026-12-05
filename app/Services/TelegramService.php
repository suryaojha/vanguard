<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TelegramService
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->token   = config('telegram.bot_token');
        $this->baseUrl = "https://api.telegram.org/bot{$this->token}";
    }

    public function sendMessage(string $chatId, string $message, string $parseMode = 'HTML'): bool
    {
        $response = Http::post("{$this->baseUrl}/sendMessage", [
            'chat_id'    => $chatId,
            'text'       => $message,
            'parse_mode' => $parseMode,
        ]);
        return $response->successful();
    }

    public function notifyAdmin(string $message): bool
    {
        $adminChatId = config('telegram.admin_chat_id');
        return $this->sendMessage($adminChatId, $message);
    }

    public function sendDepositAlert(array $deposit): bool
    {
        $msg = "💰 <b>New Deposit Request</b>\n"
             . "User: {$deposit['user_name']}\n"
             . "Amount: ₹" . number_format($deposit['amount'], 2) . "\n"
             . "Method: {$deposit['method']}\n"
             . "Deposit ID: {$deposit['deposit_id']}\n"
             . "City: {$deposit['city']}\n"
             . "Time: " . now()->format('d M Y H:i');
        return $this->notifyAdmin($msg);
    }

    public function sendWithdrawalAlert(array $withdrawal): bool
    {
        $msg = "🏧 <b>Withdrawal Request</b>\n"
             . "User: {$withdrawal['user_name']}\n"
             . "Amount: ₹" . number_format($withdrawal['amount'], 2) . "\n"
             . "Bank: {$withdrawal['bank_name']}\n"
             . "Withdrawal ID: {$withdrawal['withdrawal_id']}\n"
             . "Time: " . now()->format('d M Y H:i');
        return $this->notifyAdmin($msg);
    }

    public function sendKycAlert(array $kyc): bool
    {
        $msg = "📋 <b>KYC Submitted</b>\n"
             . "User: {$kyc['user_name']}\n"
             . "PAN: {$kyc['pan']}\n"
             . "City: {$kyc['city']}\n"
             . "Time: " . now()->format('d M Y H:i');
        return $this->notifyAdmin($msg);
    }

    public function sendUserNotification(string $chatId, string $type, array $data): bool
    {
        $templates = [
            'investment_confirmed' => "✅ <b>Investment Confirmed!</b>\nPlan: {plan}\nAmount: ₹{amount}\nID: {id}",
            'deposit_approved'     => "✅ <b>Deposit Approved</b>\nAmount: ₹{amount} credited to your wallet.",
            'withdrawal_processed' => "✅ <b>Withdrawal Processed</b>\nAmount: ₹{amount} sent to your bank account.",
            'roi_credited'         => "💸 <b>ROI Credited</b>\nAmount: ₹{amount} added to your wallet.",
        ];

        $template = $templates[$type] ?? "Notification: {$type}";
        $message  = str_replace(
            array_map(fn($k) => "{{$k}}", array_keys($data)),
            array_values($data),
            $template
        );

        return $this->sendMessage($chatId, $message);
    }
}
