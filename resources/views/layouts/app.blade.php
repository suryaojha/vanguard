<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vanguard Group — Smart Investment Platform')</title>
    <meta name="description" content="@yield('meta_description', 'Vanguard Group — India\'s trusted investment platform. 18% annual returns, government-backed projects, Nagpur-based.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gold: #c9a84c;
            --gold-light: #e8c97a;
            --dark: #0f1419;
            --dark-mid: #1a2332;
            --dark-card: #1e2d3d;
            --accent: #2563eb;
            --text: #e2e8f0;
            --text-muted: #94a3b8;
            --border: #2d3748;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark);
            color: var(--text);
            line-height: 1.6;
        }

        a { color: var(--gold); text-decoration: none; }
        a:hover { color: var(--gold-light); }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 1.5rem; }

        /* NAV */
        nav {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(15, 20, 25, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            padding: 1rem 0;
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-logo {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--gold);
            letter-spacing: -0.02em;
        }

        .nav-logo span { color: var(--text); font-weight: 400; }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-links a:hover, .nav-links a.active { color: var(--text); }

        .nav-cta {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.4rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-gold {
            background: var(--gold);
            color: #000;
        }

        .btn-gold:hover {
            background: var(--gold-light);
            color: #000;
            transform: translateY(-1px);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text);
        }

        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        /* ALERTS */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .alert-success { background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success); color: var(--success); }
        .alert-danger  { background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); }
        .alert-warning { background: rgba(245, 158, 11, 0.1); border: 1px solid var(--warning); color: var(--warning); }

        /* FOOTER */
        footer {
            background: var(--dark-mid);
            border-top: 1px solid var(--border);
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-brand p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 0.75rem;
            line-height: 1.7;
        }

        .footer-col h4 {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 0.5rem; }
        .footer-col ul li a { color: var(--text-muted); font-size: 0.875rem; }
        .footer-col ul li a:hover { color: var(--text); }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--text);
            cursor: pointer;
            font-size: 1.4rem;
        }

        @media (max-width: 768px) {
            .mobile-menu-btn { display: block; }
            .nav-links { display: none; position: absolute; top: 100%; left: 0; right: 0; background: var(--dark-mid); flex-direction: column; padding: 1rem; gap: 0.5rem; border-bottom: 1px solid var(--border); }
            .nav-links.open { display: flex; }
            .footer-grid { grid-template-columns: 1fr 1fr; }
            .footer-bottom { flex-direction: column; gap: 0.5rem; text-align: center; }
        }
    </style>

    @stack('styles')
</head>
<body>

<nav>
    <div class="container">
        <div class="nav-inner">
            <a href="{{ route('home') }}" class="nav-logo">Vanguard<span> Group</span></a>

            <ul class="nav-links" id="navLinks">
                <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a></li>
                <li><a href="{{ route('plans') }}">Investment Plans</a></li>
                <li><a href="{{ route('featured.projects') }}">Projects</a></li>
                <li><a href="{{ route('nagpur') }}">Nagpur</a></li>
                <li><a href="{{ route('about') }}">About</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
            </ul>

            <div class="nav-cta">
                @auth
                    <a href="{{ route('user.dashboard') }}" class="btn btn-outline">Dashboard</a>
                    <form action="{{ route('logout') }}" method="POST" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-gold">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline">Login</a>
                    <a href="{{ route('register') }}" class="btn btn-gold">Start Investing</a>
                @endauth
                <button class="mobile-menu-btn" onclick="document.getElementById('navLinks').classList.toggle('open')">☰</button>
            </div>
        </div>
    </div>
</nav>

<main>
    <div class="container" style="padding-top:1.5rem">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif
    </div>

    @yield('content')
</main>

<footer>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <div class="nav-logo">Vanguard<span> Group</span></div>
                <p>India's trusted real-asset investment platform. We invest in government-backed infrastructure and real estate projects across India — with Nagpur as our primary focus.</p>
                <p style="margin-top:0.5rem">📍 Nagpur, Maharashtra | SEBI Registered</p>
            </div>
            <div class="footer-col">
                <h4>Invest</h4>
                <ul>
                    <li><a href="{{ route('plans') }}">Investment Plans</a></li>
                    <li><a href="{{ route('featured.projects') }}">Featured Projects</a></li>
                    <li><a href="{{ route('nagpur') }}">Nagpur Projects</a></li>
                    <li><a href="{{ route('faq') }}">FAQs</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="{{ route('about') }}">About Us</a></li>
                    <li><a href="{{ route('blog') }}">News & Blog</a></li>
                    <li><a href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Legal</h4>
                <ul>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Risk Disclosure</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} Vanguard Group. All rights reserved.</span>
            <span>Investment involves risk. Past returns are not indicative of future results.</span>
        </div>
    </div>
</footer>

@stack('scripts')
</body>
</html>
