<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vanguard Group')</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold: #c9a84c;
            --gold-light: #e8c97a;
            --dark: #0f1419;
            --dark-mid: #1a2332;
            --dark-card: #1e2d3d;
            --text: #e2e8f0;
            --text-muted: #94a3b8;
            --border: #2d3748;
            --success: #10b981;
            --danger: #ef4444;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:var(--dark); color:var(--text); min-height:100vh; display:flex; align-items:center; justify-content:center; }
        .auth-wrap { width:100%; max-width:440px; padding:1.5rem; }
        .auth-logo { text-align:center; margin-bottom:2rem; }
        .auth-logo a { font-size:1.6rem; font-weight:800; color:var(--gold); text-decoration:none; }
        .auth-logo a span { color:var(--text); font-weight:400; }
        .auth-card { background:var(--dark-card); border:1px solid var(--border); border-radius:16px; padding:2rem; }
        .auth-card h1 { font-size:1.4rem; font-weight:800; margin-bottom:0.4rem; }
        .auth-card .sub { color:var(--text-muted); font-size:0.875rem; margin-bottom:1.75rem; }
        .form-group { margin-bottom:1.25rem; }
        label { display:block; font-size:0.8rem; font-weight:600; color:var(--text-muted); margin-bottom:0.4rem; text-transform:uppercase; letter-spacing:0.04em; }
        input[type=text], input[type=email], input[type=password], input[type=tel] {
            width:100%; padding:0.75rem 1rem; background:var(--dark-mid); border:1px solid var(--border);
            border-radius:8px; color:var(--text); font-size:0.9rem; outline:none; transition:border-color 0.2s;
        }
        input:focus { border-color:var(--gold); }
        .pw-wrap { position:relative; }
        .pw-wrap input { padding-right:3rem; }
        .pw-eye { position:absolute; right:0.75rem; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:1rem; padding:0.25rem; }
        .pw-eye:hover { color:var(--text); }
        .pw-strength { height:3px; border-radius:2px; margin-top:0.4rem; background:var(--border); overflow:hidden; }
        .pw-strength-bar { height:100%; width:0; border-radius:2px; transition:all 0.3s; }
        .pw-strength-label { font-size:0.72rem; color:var(--text-muted); margin-top:0.3rem; }
        .error-msg { font-size:0.78rem; color:var(--danger); margin-top:0.3rem; }
        .btn-submit { width:100%; padding:0.85rem; background:var(--gold); color:#000; font-weight:700; border:none; border-radius:8px; font-size:0.95rem; cursor:pointer; transition:background 0.2s; }
        .btn-submit:hover { background:var(--gold-light); }
        .auth-alt { text-align:center; margin-top:1.25rem; font-size:0.875rem; color:var(--text-muted); }
        .auth-alt a { color:var(--gold); font-weight:600; }
        .alert { padding:0.75rem 1rem; border-radius:8px; margin-bottom:1.25rem; font-size:0.85rem; }
        .alert-danger { background:rgba(239,68,68,0.1); border:1px solid var(--danger); color:var(--danger); }
        .alert-success { background:rgba(16,185,129,0.1); border:1px solid var(--success); color:var(--success); }
        .divider-txt { text-align:center; color:var(--text-muted); font-size:0.8rem; margin:1rem 0; }
    </style>
    @stack('styles')
</head>
<body>
<div class="auth-wrap">
    <div class="auth-logo">
        <a href="{{ route('home') }}">Vanguard<span> Group</span></a>
    </div>
    @yield('content')
</div>
@stack('scripts')
</body>
</html>
