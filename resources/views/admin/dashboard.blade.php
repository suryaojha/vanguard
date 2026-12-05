@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@push('styles')
<style>
    .stat-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:2rem; }
    .stat-card { background:var(--dark-card); border:1px solid var(--border); border-radius:12px; padding:1.25rem; }
    .stat-card .stat-num { font-size:1.75rem; font-weight:800; color:var(--gold); }
    .stat-card .stat-label { font-size:0.78rem; color:var(--text-muted); margin-top:0.3rem; text-transform:uppercase; letter-spacing:0.05em; }
    .stat-card .stat-change { font-size:0.78rem; margin-top:0.5rem; }
    .stat-change.up { color:var(--success); }
    .stat-change.down { color:var(--danger); }

    .section-card { background:var(--dark-card); border:1px solid var(--border); border-radius:12px; padding:1.25rem; margin-bottom:1rem; }
    .section-card h3 { font-size:0.9rem; font-weight:700; margin-bottom:1rem; }

    table { width:100%; border-collapse:collapse; font-size:0.85rem; }
    th { text-align:left; color:var(--text-muted); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em; padding:0.5rem; border-bottom:1px solid var(--border); }
    td { padding:0.65rem 0.5rem; border-bottom:1px solid rgba(255,255,255,0.03); }

    .badge { display:inline-block; padding:0.2rem 0.6rem; border-radius:4px; font-size:0.72rem; font-weight:600; }
    .badge-success { background:rgba(16,185,129,0.1); color:var(--success); }
    .badge-warning { background:rgba(245,158,11,0.1); color:var(--warning); }
    .badge-danger  { background:rgba(239,68,68,0.1); color:var(--danger); }

    .two-col { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }

    @media(max-width:768px) {
        .stat-grid { grid-template-columns:repeat(2,1fr); }
        .two-col { grid-template-columns:1fr; }
    }
</style>
@endpush

@section('content')

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-num">{{ number_format($stats['total_users'] ?? 0) }}</div>
        <div class="stat-label">Total Investors</div>
        <div class="stat-change up">↑ {{ $stats['new_today'] ?? 0 }} today</div>
    </div>
    <div class="stat-card">
        <div class="stat-num">₹{{ number_format(($stats['total_aum'] ?? 0)/100000, 1) }}L</div>
        <div class="stat-label">Assets Under Mgmt</div>
        <div class="stat-change up">Active investments</div>
    </div>
    <div class="stat-card">
        <div class="stat-num">{{ $stats['pending_kyc'] ?? 0 }}</div>
        <div class="stat-label">Pending KYC</div>
        @if(($stats['pending_kyc'] ?? 0) > 0)
            <div class="stat-change down">⚠ Needs attention</div>
        @else
            <div class="stat-change up">✓ All reviewed</div>
        @endif
    </div>
    <div class="stat-card">
        <div class="stat-num">{{ $stats['pending_withdrawals'] ?? 0 }}</div>
        <div class="stat-label">Pending Withdrawals</div>
        @if(($stats['pending_withdrawals'] ?? 0) > 0)
            <div class="stat-change down">⚠ Needs approval</div>
        @else
            <div class="stat-change up">✓ All processed</div>
        @endif
    </div>
</div>

<div class="two-col">
    <div class="section-card">
        <h3>Recent Registrations</h3>
        <table>
            <thead>
                <tr><th>Name</th><th>City</th><th>KYC</th><th>Joined</th></tr>
            </thead>
            <tbody>
                @forelse($recentUsers ?? [] as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->city ?? '—' }}</td>
                    <td>
                        <span class="badge badge-{{ $user->kyc_status === 'approved' ? 'success' : ($user->kyc_status === 'rejected' ? 'danger' : 'warning') }}">
                            {{ ucfirst($user->kyc_status ?? 'pending') }}
                        </span>
                    </td>
                    <td style="color:var(--text-muted)">{{ \Carbon\Carbon::parse($user->created_at)->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="color:var(--text-muted); text-align:center; padding:1.5rem">No users yet</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:1rem">
            <a href="{{ route('admin.users.index') }}" style="font-size:0.8rem; color:var(--gold)">View all users →</a>
        </div>
    </div>

    <div class="section-card">
        <h3>Pending Actions</h3>
        <div style="display:flex; flex-direction:column; gap:0.75rem">
            <a href="{{ route('admin.kyc.index') }}" style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem; background:rgba(245,158,11,0.05); border:1px solid rgba(245,158,11,0.15); border-radius:8px; text-decoration:none; color:var(--text)">
                <span style="font-size:0.875rem">🪪 KYC Review Queue</span>
                <span class="badge badge-warning">{{ $stats['pending_kyc'] ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.withdrawals.index') }}" style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem; background:rgba(245,158,11,0.05); border:1px solid rgba(245,158,11,0.15); border-radius:8px; text-decoration:none; color:var(--text)">
                <span style="font-size:0.875rem">💸 Withdrawal Requests</span>
                <span class="badge badge-warning">{{ $stats['pending_withdrawals'] ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.deposits.index') }}" style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem; background:rgba(245,158,11,0.05); border:1px solid rgba(245,158,11,0.15); border-radius:8px; text-decoration:none; color:var(--text)">
                <span style="font-size:0.875rem">💳 Manual Deposit Approvals</span>
                <span class="badge badge-warning">{{ $stats['pending_deposits'] ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.support.index') }}" style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem; background:rgba(16,185,129,0.05); border:1px solid rgba(16,185,129,0.15); border-radius:8px; text-decoration:none; color:var(--text)">
                <span style="font-size:0.875rem">🎧 Open Support Tickets</span>
                <span class="badge badge-success">{{ $stats['open_tickets'] ?? 0 }}</span>
            </a>
        </div>
    </div>
</div>

<div class="section-card" style="margin-top:0">
    <h3>Quick Actions</h3>
    <div style="display:flex; flex-wrap:wrap; gap:0.75rem">
        <a href="{{ route('admin.plans.create') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">+ Add Plan</a>
        <a href="{{ route('admin.featured-projects.create') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">+ Add Project</a>
        <a href="{{ route('admin.videos.create') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">+ Add Video</a>
        <a href="{{ route('admin.blogs.create') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">+ Add Blog Post</a>
        <a href="{{ route('admin.notifications.broadcast') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">📢 Broadcast Notification</a>
        <a href="{{ route('admin.settings.index') }}" style="padding:0.6rem 1.2rem; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:var(--gold); border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none">⚙️ OTP / SMS Settings</a>
    </div>
</div>

@endsection
