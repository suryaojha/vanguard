<?php

namespace App\Services;

use App\Models\{Investment, InvestmentPayout};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ROIService
{
    public function __construct(private WalletService $walletService) {}

    public function generatePayoutSchedule(Investment $investment): void
    {
        $plan      = $investment->plan;
        $startDate = Carbon::parse($investment->start_date);
        $payouts   = [];

        $totalPayouts = match($investment->payout_frequency) {
            'monthly'    => $investment->duration_months,
            'quarterly'  => (int) floor($investment->duration_months / 3),
            'yearly'     => (int) floor($investment->duration_months / 12),
            'weekly'     => (int) floor($investment->duration_months * 4.33),
            'on_maturity'=> 1,
        };

        $perPayoutAmount = round($investment->total_payout_expected / $totalPayouts, 2);
        $principalPerPayout = $plan->is_principal_withdrawable
            ? round($investment->amount / $totalPayouts, 2)
            : 0;

        for ($i = 1; $i <= $totalPayouts; $i++) {
            $scheduledDate = match($investment->payout_frequency) {
                'monthly'    => $startDate->copy()->addMonths($i),
                'quarterly'  => $startDate->copy()->addMonths($i * 3),
                'yearly'     => $startDate->copy()->addYears($i),
                'weekly'     => $startDate->copy()->addWeeks($i),
                'on_maturity'=> Carbon::parse($investment->maturity_date),
            };

            $grossAmount = $i === $totalPayouts
                ? $investment->total_payout_expected - (($totalPayouts - 1) * $perPayoutAmount)
                : $perPayoutAmount;

            $payouts[] = [
                'investment_id'       => $investment->id,
                'user_id'             => $investment->user_id,
                'payout_number'       => $i,
                'scheduled_date'      => $scheduledDate->toDateString(),
                'amount'              => $grossAmount,
                'principal_component' => $principalPerPayout,
                'interest_component'  => $grossAmount - $principalPerPayout,
                'net_amount'          => $grossAmount,
                'status'              => 'scheduled',
                'created_at'          => now(),
                'updated_at'          => now(),
            ];
        }

        InvestmentPayout::insert($payouts);
        $investment->update(['next_payout_date' => $payouts[0]['scheduled_date']]);
    }

    public function processDuePayouts(): int
    {
        $processed = 0;
        $due = InvestmentPayout::where('status', 'scheduled')
            ->where('scheduled_date', '<=', now()->toDateString())
            ->with(['investment.user'])
            ->get();

        foreach ($due as $payout) {
            try {
                DB::transaction(function () use ($payout) {
                    $txn = $this->walletService->credit(
                        $payout->investment->user,
                        'main',
                        $payout->net_amount,
                        'roi_payout',
                        "ROI payout #{$payout->payout_number} for investment {$payout->investment->investment_id}",
                        $payout->id,
                        'investment_payout'
                    );

                    $payout->update([
                        'status'         => 'paid',
                        'paid_at'        => now(),
                        'wallet_credited'=> 1,
                        'transaction_id' => $txn->id,
                    ]);

                    $payout->investment->increment('total_earned', $payout->net_amount);
                    $payout->investment->increment('payouts_count');

                    $nextPayout = InvestmentPayout::where('investment_id', $payout->investment_id)
                        ->where('status', 'scheduled')
                        ->orderBy('scheduled_date')
                        ->first();

                    $payout->investment->update([
                        'next_payout_date' => $nextPayout?->scheduled_date,
                        'status'           => $nextPayout ? 'active' : 'matured',
                    ]);
                });
                $processed++;
            } catch (\Exception $e) {
                \Log::error("ROI payout failed for payout #{$payout->id}: " . $e->getMessage());
            }
        }

        return $processed;
    }

    public function calculateExpectedReturn(float $amount, float $roiPercent, int $durationMonths): array
    {
        $annualReturn  = $amount * $roiPercent / 100;
        $monthlyReturn = $annualReturn / 12;
        $totalReturn   = $monthlyReturn * $durationMonths;
        $totalPayout   = $amount + $totalReturn;

        return [
            'principal'       => $amount,
            'annual_return'   => round($annualReturn, 2),
            'monthly_return'  => round($monthlyReturn, 2),
            'total_interest'  => round($totalReturn, 2),
            'total_payout'    => round($totalPayout, 2),
        ];
    }
}
