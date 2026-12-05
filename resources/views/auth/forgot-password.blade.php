@extends('layouts.auth')

@section('title', 'Forgot Password — Vanguard Group')

@section('content')
<div class="auth-card">
    <h1>Reset Password</h1>
    <p class="sub">Enter your registered email or mobile — we'll send an OTP</p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form action="{{ route('password.request') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>Email or Mobile Number</label>
            <input type="text" name="login" value="{{ old('login') }}" placeholder="email@example.com or 9876543210" required autofocus>
            @error('login')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn-submit">Send OTP →</button>
    </form>

    <div class="auth-alt">
        Remember password? <a href="{{ route('login') }}">Login</a>
    </div>
</div>
@endsection
