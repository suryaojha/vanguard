@extends('layouts.auth')

@section('title', 'Verify OTP — Vanguard Group')

@section('content')
<div class="auth-card">
    <h1>Verify OTP</h1>
    <p class="sub">
        Enter the 6-digit OTP sent to
        @if(session('otp_mobile'))
            <strong style="color:var(--gold)">+91 {{ substr(session('otp_mobile'), -3, 3) ? '******'.substr(session('otp_mobile'), -3) : '******' }}</strong>
        @elseif(session('otp_email'))
            <strong style="color:var(--gold)">{{ session('otp_email') }}</strong>
        @else
            your registered contact
        @endif
    </p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form action="{{ route('otp.verify') }}" method="POST">
        @csrf
        <input type="hidden" name="purpose" value="{{ session('otp_purpose', 'signup') }}">

        <div class="form-group">
            <label>Enter OTP</label>
            <input type="text" name="otp" maxlength="6" placeholder="6-digit code"
                   style="font-size:1.5rem; letter-spacing:0.3em; text-align:center; font-weight:700"
                   autofocus required inputmode="numeric">
            @error('otp')<div class="error-msg">{{ $message }}</div>@enderror
        </div>

        <div style="color:var(--text-muted); font-size:0.8rem; margin-bottom:1.25rem" id="otpTimer">
            OTP expires in <span id="countdown" style="color:var(--gold); font-weight:700">10:00</span>
        </div>

        <button type="submit" class="btn-submit">Verify OTP →</button>
    </form>

    <div class="divider-txt">Didn't receive it?</div>

    <form action="{{ route('otp.send') }}" method="POST">
        @csrf
        <input type="hidden" name="purpose" value="{{ session('otp_purpose', 'signup') }}">
        <input type="hidden" name="mobile" value="{{ session('otp_mobile') }}">
        <button type="submit" class="btn-submit" style="background:transparent; border:1px solid var(--border); color:var(--text-muted)">
            Resend OTP
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
let seconds = 600;
const el = document.getElementById('countdown');
const timer = setInterval(() => {
    seconds--;
    if (seconds <= 0) { clearInterval(timer); el.textContent = 'Expired'; el.style.color = '#ef4444'; return; }
    el.textContent = Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0');
}, 1000);
</script>
@endpush
