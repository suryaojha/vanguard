@extends('layouts.user')

@section('title', 'Dashboard')
@section('page-title', 'My Dashboard')

@push('styles')
<style>
    .wallet-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:0.75rem; margin-bottom:1.5rem; }
    .wallet-card { background:var(--dark-card); border:1px solid var(--border); border-radius:10px; padding:1rem; }
    .wallet-card .w-type { font-size:0.68rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--text-muted); font-weight:700; }
    .wallet-card .w-bal { font-size:1.3rem; font-weight:800; color:var(--gold); margin-top:0.3rem; }

    .stat-row { display:grid; grid-template-columns:repeat(3,1fr); gap:0.75rem; margin-bottom:1.5rem; }
    .stat-box { background:var(--dark-card); border:1px solid var(--border); border-radius:10px; padding:1rem; }
    .stat-box .s-num { font-size:1.5rem; font-weight:800; }
    .stat-box .s-label { font-size:0.78rem; color:var(--text-muted); margin-top:0.25rem; }

    .section-card { background:var(--dark-card); border:1px solid var(--border); border-radius:12px; padding:1.25rem; margin-bottom:1rem; }
    .section-card h3 { font-size:0.9rem; font-weight:700; margin-bottom:1rem; }
    table { width:100%; border-collapse:collapse; font-size:0.82rem; }
    th { text-align:left; color:var(--text-muted); font-size:0.72rem; text-transform:uppercase; letter-spacing:0.05em; padding:0.4rem 0.5rem; border-bottom:1px solid var(--border); }
    td { padding:0.6rem 0.5rem; border-bottom:1px solid rgba(255,255,255,0.03); }
    .badge { display:inline-block; padding:0.18rem 0.5rem; border-radius:4px; font-size:0.7rem; font-weight:600; }
    .badge-success { background:rgba(16,185,129,0.1); color:var(--success); }
    .badge-warning { background:rgba(245,158,11,0.1); color:var(--warning); }
    .badge-danger  { background:rgba(239,68,68,0.1); color:var(--danger); }
    .badge-info    { background:rgba(37,99,235,0.1); color:#60a5fa; }

    .quick-actions { display:flex; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.5rem; }
    .qa-btn {
        padding:0.65rem 1.25rem; border-radius:8px; font-size:0.85rem; font-weight:600;
        background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.2);
        color:var(--gold); text-decoration:none; transition:all 0.2s;
    }
    .qa-btn:hover { background:rgba(201,168,76,0.2); color:var(--gold-light); }

    @media(max-width:1024px) {
        .wallet-grid { grid-template-columns:repeat(3,1fr); }
        .stat-row { grid-template-columns:repeat(2,1fr); }
    }
    @media(max-width:640px) {
        .wallet-grid { grid-template-columns:repeat(2,1fr); }
        .stat-row { grid-template-columns:1fr; }
    }
</style>
@endpush

@section('content')

{{-- KYC BANNER --}}
@if($user->kyc_status === 'pending')
<div class="alert alert-warning" style="display:flex; justify-content:space-between; align-items:center">
    <span>⚠ KYC verification pending — submit your documents to unlock investments.</span>
    <a href="{{ route('user.kyc') }}" style="color:var(--warning); font-weight:700; font-size:0.85rem">Complete KYC →</a>
</div>
@endif

{{-- WALLETS --}}
<div class="wallet-grid">
    @foreach(['main'=>'Main','deposit'=>'Deposit','investment'=>'Investment','referral'=>'Referral','bonus'=>'Bonus'] as $key=>$label)
    <div class="wallet-card">
        <div class="w-type">{{ $label }}</div>
        <div class="w-bal">₹{{ number_format($wallets[$key]->balance ?? 0, 2) }}</div>
    </div>
    @endforeach
</div>

{{-- STATS --}}
<div class="stat-row">
    <div class="stat-box">
        <div class="s-num">₹{{ number_format($stats['total_invested'], 2) }}</div>
        <div class="s-label">Total Invested</div>
    </div>
    <div class="stat-box">
        <div class="s-num" style="color:var(--success)">₹{{ number_format($stats['total_earned'], 2) }}</div>
        <div class="s-label">Total ROI Earned</div>
    </div>
    <div class="stat-box">
        <div class="s-num" style="color:#60a5fa">{{ $stats['total_referrals'] }}</div>
        <div class="s-label">Total Referrals</div>
    </div>
</div>

{{-- QUICK ACTIONS --}}
<div class="quick-actions">
    <a href="{{ route('user.deposit') }}" class="qa-btn">💳 Deposit Funds</a>
    <a href="{{ route('user.investments') }}" class="qa-btn">💼 My Investments</a>
    <a href="{{ route('user.withdrawal') }}" class="qa-btn">💸 Withdraw</a>
    <a href="{{ route('user.referral') }}" class="qa-btn">🌳 My Referral Link</a>
    <a href="{{ route('plans') }}" class="qa-btn">📋 View Plans</a>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem">
    {{-- RECENT INVESTMENTS --}}
    <div class="section-card">
        <h3>Recent Investments</h3>
        <table>
            <thead>
                <tr><th>Plan</th><th>Amount</th><th>ROI %</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($recentInvestments as $inv)
                <tr>
                    <td>{{ $inv->plan_name ?? 'Plan' }}</td>
                    <td>₹{{ number_format($inv->amount) }}</td>
                    <td>{{ $inv->roi_percentage ?? '—' }}%</td>
                    <td><span class="badge badge-{{ $inv->status === 'active' ? 'success' : ($inv->status === 'completed' ? 'info' : 'warning') }}">{{ ucfirst($inv->status) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" style="color:var(--text-muted); text-align:center; padding:1.5rem 0">
                    No investments yet — <a href="{{ route('plans') }}" style="color:var(--gold)">view plans →</a>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- RECENT TRANSACTIONS --}}
    <div class="section-card">
        <h3>Recent Transactions</h3>
        <table>
            <thead>
                <tr><th>Type</th><th>Amount</th><th>Wallet</th><th>Date</th></tr>
            </thead>
            <tbody>
                @forelse($recentTransactions as $txn)
                <tr>
                    <td>{{ ucfirst(str_replace('_', ' ', $txn->type)) }}</td>
                    <td style="color:{{ $txn->direction === 'credit' ? 'var(--success)' : 'var(--danger)' }}">
                        {{ $txn->direction === 'credit' ? '+' : '-' }}₹{{ number_format($txn->amount, 2) }}
                    </td>
                    <td>{{ ucfirst($txn->wallet_type ?? '—') }}</td>
                    <td style="color:var(--text-muted); font-size:0.78rem">{{ \Carbon\Carbon::parse($txn->created_at)->format('d M') }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="color:var(--text-muted); text-align:center; padding:1.5rem 0">No transactions yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- REFERRAL CTA --}}
<div class="section-card" style="margin-top:0; display:flex; justify-content:space-between; align-items:center">
    <div>
        <div style="font-weight:700; margin-bottom:0.3rem">🌳 Your Referral Link</div>
        <div style="font-size:0.85rem; color:var(--text-muted)">Share and earn commission when friends invest</div>
    </div>
    <div style="display:flex; gap:0.75rem; align-items:center">
        <code style="background:rgba(255,255,255,0.05); padding:0.4rem 0.75rem; border-radius:6px; font-size:0.8rem; color:var(--gold)">
            {{ url('/?ref=' . $user->referral_code) }}
        </code>
        <button onclick="navigator.clipboard.writeText('{{ url('/?ref=' . $user->referral_code) }}')" style="padding:0.4rem 0.9rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:6px; cursor:pointer; font-size:0.8rem; font-weight:600">Copy</button>
    </div>
</div>

@endsection
