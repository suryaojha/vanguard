<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Vanguard Group</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold:#c9a84c; --dark:#0f1419; --dark-mid:#1a2332; --dark-card:#1e2d3d;
            --text:#e2e8f0; --text-muted:#94a3b8; --border:#2d3748;
            --success:#10b981; --warning:#f59e0b; --danger:#ef4444;
            --sidebar-w:220px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:var(--dark); color:var(--text); display:flex; min-height:100vh; }

        .sidebar {
            width:var(--sidebar-w); background:var(--dark-mid); border-right:1px solid var(--border);
            position:fixed; top:0; left:0; height:100vh; overflow-y:auto; z-index:200;
        }
        .sidebar-brand { padding:1.25rem 1.5rem; font-size:1.1rem; font-weight:800; color:var(--gold); border-bottom:1px solid var(--border); }
        .sidebar-brand span { color:var(--text); font-weight:400; font-size:0.72rem; display:block; }
        .sidebar-nav { padding:1rem 0; }
        .sidebar-label { font-size:0.68rem; font-weight:700; color:var(--text-muted); letter-spacing:0.08em; text-transform:uppercase; padding:0.75rem 1.5rem 0.25rem; }
        .sidebar-nav a { display:flex; align-items:center; gap:0.75rem; padding:0.6rem 1.5rem; color:var(--text-muted); font-size:0.875rem; font-weight:500; transition:all 0.15s; text-decoration:none; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color:var(--text); background:rgba(255,255,255,0.04); }
        .sidebar-nav a.active { border-left:3px solid var(--gold); padding-left:calc(1.5rem - 3px); }

        .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
        .topbar { height:56px; background:var(--dark-mid); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:0 1.5rem; position:sticky; top:0; z-index:100; }
        .topbar-title { font-weight:700; font-size:1rem; }
        .topbar-right { display:flex; align-items:center; gap:1rem; }
        .topbar-user { font-size:0.8rem; color:var(--text-muted); }

        .content { padding:1.5rem; flex:1; }

        .alert { padding:0.75rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:0.85rem; }
        .alert-success { background:rgba(16,185,129,0.1); border:1px solid var(--success); color:var(--success); }
        .alert-danger  { background:rgba(239,68,68,0.1); border:1px solid var(--danger); color:var(--danger); }
        .alert-warning { background:rgba(245,158,11,0.1); border:1px solid var(--warning); color:var(--warning); }

        .btn-sm { padding:0.4rem 0.9rem; border-radius:6px; font-size:0.8rem; font-weight:600; cursor:pointer; border:1px solid var(--border); background:transparent; color:var(--text-muted); transition:all 0.15s; }
        .btn-sm:hover { color:var(--text); border-color:var(--gold); }

        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); transition:transform 0.25s; }
            .sidebar.open { transform:translateX(0); }
            .main { margin-left:0; }
        }
    </style>
    @stack('styles')
</head>
<body>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        Vanguard
        <span>Investor Portal</span>
    </div>
    <nav class="sidebar-nav">
        <a href="{{ route('user.dashboard') }}" class="{{ request()->routeIs('user.dashboard') ? 'active' : '' }}">📊 Dashboard</a>

        <div class="sidebar-label">Finance</div>
        <a href="{{ route('user.investments') }}">💼 My Investments</a>
        <a href="{{ route('user.deposit') }}">💳 Deposit</a>
        <a href="{{ route('user.withdrawal') }}">💸 Withdraw</a>
        <a href="{{ route('user.wallet') }}">👛 Wallet</a>

        <div class="sidebar-label">My Account</div>
        <a href="{{ route('user.referral') }}">🌳 Referrals</a>
        <a href="{{ route('user.kyc') }}">🪪 KYC Verification</a>
        <a href="{{ route('user.profile') }}">👤 Profile</a>
        <a href="{{ route('user.videos') }}">🎬 Video Gallery</a>

        <div class="sidebar-label">Help</div>
        <a href="{{ route('user.support') }}">🎧 Support</a>
        <a href="{{ route('user.notifications') }}">🔔 Notifications</a>
        <a href="{{ route('faq') }}">❓ FAQ</a>

        <div style="padding:1.5rem">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" style="width:100%; padding:0.6rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#ef4444; border-radius:8px; cursor:pointer; font-size:0.8rem; font-weight:600">Logout</button>
            </form>
        </div>
    </nav>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-title">@yield('page-title', 'Dashboard')</div>
        <div class="topbar-right">
            @if(auth()->user()->kyc_status !== 'approved')
                <a href="{{ route('user.kyc') }}" style="font-size:0.78rem; background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.2); color:var(--warning); padding:0.3rem 0.75rem; border-radius:6px">⚠ Complete KYC</a>
            @endif
            <span class="topbar-user">{{ auth()->user()->name }}</span>
        </div>
    </div>

    <div class="content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif

        @yield('content')
    </div>
</div>


@stack('scripts')
</body>
</html>
