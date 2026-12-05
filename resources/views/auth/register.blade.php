@extends('layouts.auth')

@section('title', 'Register — Vanguard Group')

@section('content')
<div class="auth-card">
    <h1>Create Account</h1>
    <p class="sub">Join 4,800+ investors earning up to 18% p.a.</p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <form action="{{ route('register') }}" method="POST" id="regForm">
        @csrf

        {{-- STEP 1: Basic Info --}}
        <div id="step1">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" id="inp-name" value="{{ old('name') }}" placeholder="As per PAN card" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" id="inp-email" value="{{ old('email') }}" placeholder="you@email.com" required>
            </div>

            <div class="form-group">
                <label>Mobile Number</label>
                <input type="tel" name="mobile" id="inp-mobile" value="{{ old('mobile') }}" placeholder="10-digit mobile" maxlength="10" required>
            </div>

            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Nagpur">
            </div>

            @if(request('ref'))
                <input type="hidden" name="referral_code" value="{{ request('ref') }}">
            @else
                <div class="form-group">
                    <label>Referral Code (optional)</label>
                    <input type="text" name="referral_code" value="{{ old('referral_code', request('ref')) }}" placeholder="Friend's referral code">
                </div>
            @endif

            <div class="form-group">
                <label>Password</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="regPw" placeholder="Min 8 characters" required onkeyup="checkStrength(this)">
                    <button type="button" class="pw-eye" onclick="togglePw('regPw', this)">👁</button>
                </div>
                <div class="pw-strength"><div class="pw-strength-bar" id="strengthBar"></div></div>
                <div class="pw-strength-label" id="strengthLabel"></div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <div class="pw-wrap">
                    <input type="password" name="password_confirmation" id="regPwC" placeholder="Repeat password" required>
                    <button type="button" class="pw-eye" onclick="togglePw('regPwC', this)">👁</button>
                </div>
            </div>

            @if($otpRequired ?? true)
                {{-- OTP required: show "Send OTP" button first --}}
                <button type="button" id="sendOtpBtn" class="btn-submit" onclick="sendOtp()">
                    Get OTP on Mobile →
                </button>
            @else
                {{-- OTP NOT required: direct signup button --}}
                <button type="submit" class="btn-submit">Create Account →</button>
            @endif
        </div>

        {{-- STEP 2: OTP verification (shown only if OTP required) --}}
        @if($otpRequired ?? true)
        <div id="step2" style="display:none; margin-top:1.25rem">
            <div style="background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.2); border-radius:8px; padding:0.85rem 1rem; margin-bottom:1.25rem; font-size:0.85rem; color:#10b981">
                ✓ OTP sent to <span id="otpSentTo" style="font-weight:700"></span>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.25rem" id="otpExpiry"></div>
            </div>

            <div class="form-group">
                <label>Enter OTP</label>
                <input type="text" name="otp" id="inp-otp"
                       maxlength="6" placeholder="6-digit code"
                       style="font-size:1.4rem; letter-spacing:0.3em; text-align:center; font-weight:700"
                       inputmode="numeric" autocomplete="one-time-code">
            </div>

            <div style="display:flex; gap:0.75rem; margin-bottom:0">
                <button type="submit" class="btn-submit" style="flex:1">Create Account →</button>
                <button type="button" onclick="resendOtp()" id="resendBtn"
                        style="padding:0.85rem 1rem; background:transparent; border:1px solid var(--border); color:var(--text-muted); border-radius:8px; cursor:pointer; font-size:0.85rem; white-space:nowrap">
                    Resend <span id="resendTimer"></span>
                </button>
            </div>
        </div>
        @endif

    </form>

    <div class="divider-txt" style="margin-top:1rem">
        By registering you agree to our <a href="#" style="color:var(--gold)">Terms</a> and <a href="#" style="color:var(--gold)">Privacy Policy</a>
    </div>
    <div class="auth-alt">
        Already have an account? <a href="{{ route('login') }}">Login</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
const OTP_REQUIRED = {{ ($otpRequired ?? true) ? 'true' : 'false' }};
let resendSeconds = 0;
let resendInterval = null;

function togglePw(id, btn) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.textContent = inp.type === 'password' ? '👁' : '🙈';
}

function checkStrength(inp) {
    const val = inp.value;
    const bar = document.getElementById('strengthBar');
    const lbl = document.getElementById('strengthLabel');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        {pct:'0%', color:'transparent', text:''},
        {pct:'25%', color:'#ef4444', text:'Weak — add uppercase & numbers'},
        {pct:'50%', color:'#f59e0b', text:'Fair'},
        {pct:'75%', color:'#3b82f6', text:'Good'},
        {pct:'100%', color:'#10b981', text:'Strong ✓'},
    ];
    const lvl = levels[score];
    bar.style.width = lvl.pct;
    bar.style.background = lvl.color;
    lbl.textContent = lvl.text;
    lbl.style.color = lvl.color;
}

async function sendOtp() {
    const name   = document.getElementById('inp-name').value.trim();
    const email  = document.getElementById('inp-email').value.trim();
    const mobile = document.getElementById('inp-mobile').value.trim();

    if (!name || !email || !mobile) {
        alert('Please fill Name, Email and Mobile first.');
        return;
    }
    if (mobile.length !== 10 || !/^\d{10}$/.test(mobile)) {
        alert('Enter a valid 10-digit mobile number.');
        return;
    }

    const btn = document.getElementById('sendOtpBtn');
    btn.textContent = 'Sending OTP…';
    btn.disabled = true;

    try {
        const res = await fetch('{{ route("otp.send") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ name, email, mobile, purpose: 'signup' }),
        });
        const data = await res.json();

        if (data.success || data.required === false) {
            // Show OTP step
            document.getElementById('step2').style.display = 'block';
            document.getElementById('inp-otp').focus();

            // Show where OTP was sent
            const sentTo = data.masked_mobile || ('XXXXXX' + mobile.slice(-4));
            document.getElementById('otpSentTo').textContent = sentTo;
            document.getElementById('otpExpiry').textContent = `Valid for ${data.expiry || 10} minutes`;

            startResendTimer(60);
            btn.textContent = 'OTP Sent ✓';
        } else {
            btn.textContent = 'Get OTP on Mobile →';
            btn.disabled = false;
            alert(data.message || 'Failed to send OTP. Please try again.');
        }
    } catch (e) {
        btn.textContent = 'Get OTP on Mobile →';
        btn.disabled = false;
        alert('Network error. Please try again.');
    }
}

function resendOtp() {
    if (resendSeconds > 0) return;
    document.getElementById('sendOtpBtn') && (document.getElementById('sendOtpBtn').textContent = 'Get OTP on Mobile →');
    document.getElementById('sendOtpBtn') && (document.getElementById('sendOtpBtn').disabled = false);
    sendOtp();
}

function startResendTimer(secs) {
    resendSeconds = secs;
    clearInterval(resendInterval);
    const btn = document.getElementById('resendBtn');
    resendInterval = setInterval(() => {
        resendSeconds--;
        if (resendSeconds <= 0) {
            clearInterval(resendInterval);
            document.getElementById('resendTimer').textContent = '';
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        } else {
            document.getElementById('resendTimer').textContent = `(${resendSeconds}s)`;
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        }
    }, 1000);
}
</script>
@endpush
