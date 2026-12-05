@extends('layouts.auth')

@section('title', '2FA Verification — Vanguard Group')

@section('content')
<div class="auth-card">
    <h1>Two-Factor Auth</h1>
    <p class="sub">Enter the OTP sent to your registered mobile to continue</p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('2fa') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>OTP Code</label>
            <input type="text" name="otp" maxlength="6"
                   style="font-size:1.5rem; letter-spacing:0.3em; text-align:center; font-weight:700"
                   placeholder="6-digit code" autofocus required inputmode="numeric">
            @error('otp')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn-submit">Verify & Login →</button>
    </form>

    <div class="auth-alt" style="margin-top:1rem">
        <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-f').submit()">Use different account</a>
        <form id="logout-f" action="{{ route('logout') }}" method="POST" style="display:none">@csrf</form>
    </div>
</div>
@endsection
