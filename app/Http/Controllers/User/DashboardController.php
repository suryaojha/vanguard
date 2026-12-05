<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $wallets = $user->wallets()->get()->keyBy('wallet_type');

        $stats = [
            'total_invested'  => DB::table('investments')->where('user_id', $user->id)->where('status', 'active')->sum('amount'),
            'total_earned'    => DB::table('investments')->where('user_id', $user->id)->sum('total_earned'),
            'total_referrals' => DB::table('referrals')->where('referrer_id', $user->id)->count(),
            'pending_kyc'     => $user->kyc_status === 'pending',
        ];

        $recentInvestments = DB::table('investments')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        $recentTransactions = DB::table('wallet_transactions')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        return view('user.dashboard', compact('user', 'wallets', 'stats', 'recentInvestments', 'recentTransactions'));
    }
}
