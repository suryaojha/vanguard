<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Vanguard Group</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold: #c9a84c;
            --dark: #0f1419;
            --dark-mid: #1a2332;
            --dark-card: #1e2d3d;
            --text: #e2e8f0;
            --text-muted: #94a3b8;
            --border: #2d3748;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 240px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:var(--dark); color:var(--text); display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar {
            width:var(--sidebar-w); background:var(--dark-mid); border-right:1px solid var(--border);
            position:fixed; top:0; left:0; height:100vh; overflow-y:auto; z-index:200;
            display:flex; flex-direction:column;
        }
        .sidebar-brand {
            padding:1.25rem 1.5rem; font-size:1.1rem; font-weight:800; color:var(--gold);
            border-bottom:1px solid var(--border);
        }
        .sidebar-brand span { color:var(--text); font-weight:400; font-size:0.75rem; display:block; }
        .sidebar-nav { flex:1; padding:1rem 0; }
        .sidebar-label { font-size:0.68rem; font-weight:700; color:var(--text-muted); letter-spacing:0.08em; text-transform:uppercase; padding:0.75rem 1.5rem 0.25rem; }
        .sidebar-nav a {
            display:flex; align-items:center; gap:0.75rem; padding:0.6rem 1.5rem;
            color:var(--text-muted); font-size:0.875rem; font-weight:500; transition:all 0.15s;
            text-decoration:none;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { color:var(--text); background:rgba(255,255,255,0.04); }
        .sidebar-nav a.active { border-left:3px solid var(--gold); padding-left:calc(1.5rem - 3px); }

        /* MAIN */
        .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
        .topbar {
            height:56px; background:var(--dark-mid); border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
            padding:0 1.5rem; position:sticky; top:0; z-index:100;
        }
        .topbar-title { font-weight:700; font-size:1rem; }
        .topbar-actions { display:flex; align-items:center; gap:1rem; }
        .topbar-actions form { display:inline; }
        .btn-sm {
            padding:0.4rem 0.9rem; border-radius:6px; font-size:0.8rem; font-weight:600;
            cursor:pointer; border:1px solid var(--border); background:transparent; color:var(--text-muted);
            transition:all 0.15s;
        }
        .btn-sm:hover { color:var(--text); border-color:var(--gold); }

        .content { padding:1.5rem; flex:1; }

        /* ALERTS */
        .alert { padding:0.75rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:0.85rem; }
        .alert-success { background:rgba(16,185,129,0.1); border:1px solid var(--success); color:var(--success); }
        .alert-danger  { background:rgba(239,68,68,0.1); border:1px solid var(--danger); color:var(--danger); }
        .alert-warning { background:rgba(245,158,11,0.1); border:1px solid var(--warning); color:var(--warning); }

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
        <span>Admin Panel</span>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-label">Overview</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">📊 Dashboard</a>
        <a href="{{ route('admin.analytics') }}">📈 Analytics</a>

        <div class="sidebar-label">Users</div>
        <a href="{{ route('admin.users.index') }}">👥 All Users</a>
        <a href="{{ route('admin.kyc.index') }}">🪪 KYC Requests</a>
        <a href="{{ route('admin.leads.index') }}">🎯 Leads / CRM</a>

        <div class="sidebar-label">Finance</div>
        <a href="{{ route('admin.plans.index') }}">📋 Plans</a>
        <a href="{{ route('admin.investments.index') }}">💼 Investments</a>
        <a href="{{ route('admin.deposits.index') }}">💳 Deposits</a>
        <a href="{{ route('admin.withdrawals.index') }}">💸 Withdrawals</a>
        <a href="{{ route('admin.wallets.index') }}">👛 Wallets</a>

        <div class="sidebar-label">Content</div>
        <a href="{{ route('admin.featured-projects.index') }}">🏗 Projects</a>
        <a href="{{ route('admin.videos.index') }}">🎬 Videos</a>
        <a href="{{ route('admin.blogs.index') }}">📰 Blog</a>
        <a href="{{ route('admin.documents.index') }}">📄 Documents</a>

        <div class="sidebar-label">Management</div>
        <a href="{{ route('admin.referrals.index') }}">🌳 Referrals</a>
        <a href="{{ route('admin.support.index') }}">🎧 Support</a>
        <a href="{{ route('admin.notifications.index') }}">🔔 Notifications</a>
        <a href="{{ route('admin.roles.index') }}">🔐 Roles</a>

        <div class="sidebar-label">Reports</div>
        <a href="{{ route('admin.reports.revenue') }}">💰 Revenue</a>
        <a href="{{ route('admin.reports.users') }}">👤 Users</a>
        <a href="{{ route('admin.reports.city') }}">🗺 City Analytics</a>

        <div class="sidebar-label">System</div>
        <a href="{{ route('admin.settings.index') }}">⚙️ Settings</a>
    </nav>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-title">@yield('page-title', 'Dashboard')</div>
        <div class="topbar-actions">
            <span style="font-size:0.8rem; color:var(--text-muted)">{{ auth()->user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-sm">Logout</button>
            </form>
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
