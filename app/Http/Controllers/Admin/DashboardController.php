<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'         => DB::table('users')->where('status', 'active')->count(),
            'new_today'           => DB::table('users')->whereDate('created_at', today())->count(),
            'total_aum'           => DB::table('investments')->where('status', 'active')->sum('amount'),
            'pending_kyc'         => DB::table('users')->where('kyc_status', 'pending')->count(),
            'pending_withdrawals' => DB::table('withdrawals')->where('status', 'pending')->count(),
            'pending_deposits'    => DB::table('deposits')->where('status', 'pending')->count(),
            'open_tickets'        => DB::table('support_tickets')->where('status', 'open')->count(),
        ];

        $recentUsers = DB::table('users')
            ->orderByDesc('created_at')
            ->take(8)
            ->get(['name', 'city', 'kyc_status', 'created_at']);

        return view('admin.dashboard', compact('stats', 'recentUsers'));
    }

    public function analytics()
    {
        return view('admin.analytics');
    }
}
