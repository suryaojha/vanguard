<?php

namespace App\Services;

use App\Models\{User, Investment, Referral, ReferralLevelConfig};
use Illuminate\Support\Facades\DB;

class ReferralService
{
    public function __construct(private WalletService $walletService) {}

    public function processCommissions(Investment $investment): void
    {
        $config = ReferralLevelConfig::where('level', 1)->where('is_active', 1)->first();
        if (!$config) return;

        $user   = $investment->user;
        $upline = $user->referrer;

        if (!$upline) return;

        if ($investment->amount >= $config->min_investment_amount) {
            $commission = round($investment->amount * $config->commission_percentage / 100, 2);

            DB::transaction(function () use ($upline, $investment, $config, $commission, $user) {
                $referral = Referral::create([
                    'referrer_id'       => $upline->id,
                    'referred_id'       => $user->id,
                    'level'             => 1,
                    'investment_id'     => $investment->id,
                    'commission_rate'   => $config->commission_percentage,
                    'commission_amount' => $commission,
                    'investment_amount' => $investment->amount,
                    'status'            => 'earned',
                    'earned_at'         => now(),
                ]);

                $txn = $this->walletService->credit(
                    $upline, 'referral', $commission, 'referral_commission',
                    "Referral commission from {$user->name}'s investment #{$investment->investment_id}",
                    $referral->id, 'referral'
                );

                $referral->update(['wallet_credited' => 1, 'credit_txn_id' => $txn->id, 'status' => 'paid']);
            });
        }
    }

    public function getTree(User $user, int $maxDepth = 1): array
    {
        return $this->buildTree($user, 1, $maxDepth);
    }

    private function buildTree(User $user, int $depth, int $maxDepth): array
    {
        if ($depth > $maxDepth) return [];

        $directReferrals = User::where('referred_by', $user->id)
            ->withCount('investments')
            ->with('investments')
            ->get();

        return $directReferrals->map(function ($ref) use ($depth, $maxDepth) {
            return [
                'id'               => $ref->id,
                'name'             => $ref->name,
                'city'             => $ref->city,
                'kyc_status'       => $ref->kyc_status,
                'total_invested'   => $ref->totalInvested(),
                'joined_at'        => $ref->created_at->format('d M Y'),
                'level'            => $depth,
                'children'         => $this->buildTree($ref, $depth + 1, $maxDepth),
            ];
        })->toArray();
    }

    public function getUserStats(User $user): array
    {
        $referrals = Referral::where('referrer_id', $user->id);
        return [
            'total_referrals'     => User::where('referred_by', $user->id)->count(),
            'total_commission'    => (float) $referrals->sum('commission_amount'),
            'pending_commission'  => (float) $referrals->where('status', 'pending')->sum('commission_amount'),
            'paid_commission'     => (float) $referrals->where('status', 'paid')->sum('commission_amount'),
            'level_breakdown'     => $referrals->groupBy('level')
                ->selectRaw('level, count(*) as count, sum(commission_amount) as total')
                ->get()->keyBy('level'),
        ];
    }
}
