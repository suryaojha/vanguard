@extends('layouts.auth')

@section('title', 'Login — Vanguard Group')

@section('content')
<div class="auth-card">
    <h1>Welcome Back</h1>
    <p class="sub">Log in to your Vanguard investment account</p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form action="{{ route('login') }}" method="POST">
        @csrf

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="you@email.com" required autofocus>
            @error('email')<div class="error-msg">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label>Password</label>
            <div class="pw-wrap">
                <input type="password" name="password" id="loginPw" placeholder="Your password" required>
                <button type="button" class="pw-eye" onclick="togglePw('loginPw', this)">👁</button>
            </div>
            @error('password')<div class="error-msg">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem">
            <label style="display:flex; align-items:center; gap:0.5rem; text-transform:none; letter-spacing:0; font-size:0.85rem; color:var(--text-muted); cursor:pointer">
                <input type="checkbox" name="remember"> Remember me
            </label>
            <a href="{{ route('password.request') }}" style="font-size:0.85rem; color:var(--gold)">Forgot password?</a>
        </div>

        <button type="submit" class="btn-submit">Login →</button>
    </form>

    <div class="auth-alt">
        Don't have an account? <a href="{{ route('register') }}">Create one free</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.textContent = inp.type === 'password' ? '👁' : '🙈';
}
</script>
@endpush
