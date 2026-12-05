<?php

namespace App\Services;

use Razorpay\Api\Api;
use App\Models\{Deposit, User};
use Illuminate\Support\Str;

class RazorpayService
{
    private Api $api;

    public function __construct()
    {
        $this->api = new Api(
            config('razorpay.key_id'),
            config('razorpay.key_secret')
        );
    }

    public function createOrder(float $amount, User $user, string $depositId): array
    {
        $order = $this->api->order->create([
            'receipt'         => $depositId,
            'amount'          => (int) ($amount * 100), // paise
            'currency'        => 'INR',
            'payment_capture' => 1,
            'notes'           => [
                'user_id'    => $user->id,
                'user_name'  => $user->name,
                'user_email' => $user->email,
                'deposit_id' => $depositId,
            ],
        ]);

        return [
            'order_id'   => $order->id,
            'amount'     => $amount,
            'currency'   => 'INR',
            'key_id'     => config('razorpay.key_id'),
            'name'       => 'Vanguard Group',
            'description'=> 'Investment Deposit',
            'prefill'    => [
                'name'    => $user->name,
                'email'   => $user->email,
                'contact' => $user->mobile,
            ],
        ];
    }

    public function verifyPayment(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, config('razorpay.key_secret'));
        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $expected = hash_hmac('sha256', $payload, config('razorpay.webhook_secret'));
        return hash_equals($expected, $signature);
    }

    public function fetchPayment(string $paymentId): object
    {
        return $this->api->payment->fetch($paymentId);
    }
}
