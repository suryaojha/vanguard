<?php

namespace App\Services;

use App\Models\{User, Wallet, WalletTransaction};
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(
        User $user,
        string $walletType,
        float $amount,
        string $category,
        string $description = '',
        ?int $referenceId = null,
        string $referenceType = ''
    ): WalletTransaction {
        return DB::transaction(function () use ($user, $walletType, $amount, $category, $description, $referenceId, $referenceType) {
            $wallet = Wallet::where('user_id', $user->id)
                ->where('wallet_type', $walletType)
                ->lockForUpdate()
                ->firstOrFail();

            $before = (float) $wallet->balance;
            $after  = $before + $amount;

            $wallet->increment('balance', $amount);
            $wallet->increment('total_credited', $amount);

            return WalletTransaction::create([
                'txn_id'           => 'TXN-' . strtoupper(Str::random(14)),
                'user_id'          => $user->id,
                'wallet_id'        => $wallet->id,
                'wallet_type'      => $walletType,
                'type'             => 'credit',
                'category'         => $category,
                'amount'           => $amount,
                'balance_before'   => $before,
                'balance_after'    => $after,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'description'      => $description,
                'status'           => 'completed',
                'ip_address'       => request()->ip(),
            ]);
        });
    }

    public function debit(
        User $user,
        string $walletType,
        float $amount,
        string $category,
        string $description = '',
        ?int $referenceId = null,
        string $referenceType = ''
    ): WalletTransaction {
        return DB::transaction(function () use ($user, $walletType, $amount, $category, $description, $referenceId, $referenceType) {
            $wallet = Wallet::where('user_id', $user->id)
                ->where('wallet_type', $walletType)
                ->lockForUpdate()
                ->firstOrFail();

            if ($wallet->balance < $amount) {
                throw new \Exception("Insufficient {$walletType} wallet balance.");
            }

            $before = (float) $wallet->balance;
            $after  = $before - $amount;

            $wallet->decrement('balance', $amount);
            $wallet->increment('total_debited', $amount);

            return WalletTransaction::create([
                'txn_id'           => 'TXN-' . strtoupper(Str::random(14)),
                'user_id'          => $user->id,
                'wallet_id'        => $wallet->id,
                'wallet_type'      => $walletType,
                'type'             => 'debit',
                'category'         => $category,
                'amount'           => $amount,
                'balance_before'   => $before,
                'balance_after'    => $after,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'description'      => $description,
                'status'           => 'completed',
                'ip_address'       => request()->ip(),
            ]);
        });
    }

    public function transfer(
        User $user,
        string $fromWallet,
        string $toWallet,
        float $amount,
        string $description = ''
    ): array {
        return DB::transaction(function () use ($user, $fromWallet, $toWallet, $amount, $description) {
            $debit  = $this->debit($user, $fromWallet, $amount, 'transfer_out', $description);
            $credit = $this->credit($user, $toWallet, $amount, 'transfer_in', $description);
            return ['debit' => $debit, 'credit' => $credit];
        });
    }

    public function getBalance(User $user, string $walletType = 'main'): float
    {
        return (float) Wallet::where('user_id', $user->id)
            ->where('wallet_type', $walletType)
            ->value('balance') ?? 0.0;
    }

    public function getAllBalances(User $user): array
    {
        return Wallet::where('user_id', $user->id)
            ->get()
            ->pluck('balance', 'wallet_type')
            ->toArray();
    }
}
