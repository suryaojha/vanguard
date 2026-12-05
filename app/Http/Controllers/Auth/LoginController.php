<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\{OtpService, AuditService};
use App\Models\{User, UserDevice};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, RateLimiter};
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(
        private OtpService $otpService,
        private AuditService $auditService,
    ) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required|string', // accepts mobile or email
            'password' => 'required|string',
        ]);

        // Rate limit: 5 attempts per 15 min per IP
        $key = 'login:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'login' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        // Find user by email or mobile
        $field = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        $user  = User::where($field, $request->login)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 900); // 15 min window
            $this->auditService->log('login_failed', null, ['login' => $request->login, 'ip' => $request->ip()]);
            throw ValidationException::withMessages([
                'login' => 'Invalid credentials. Please check your email/mobile and password.',
            ]);
        }

        if ($user->status === 'blocked') {
            throw ValidationException::withMessages(['login' => 'Your account has been blocked. Contact support.']);
        }
        if ($user->status === 'suspended') {
            throw ValidationException::withMessages(['login' => 'Your account is suspended. Contact support.']);
        }

        RateLimiter::clear($key);

        // Check if admin requires OTP on login
        if (setting('otp.login_otp_required', false)) {
            // Store user ID in session for 2nd factor
            session(['login_pending_user_id' => $user->id]);
            $result = $this->otpService->sendLoginOtp($user->mobile, $user->email, $user->name);
            return redirect()->route('login.otp')->with('otp_sent', $result['message']);
        }

        $this->completeLogin($request, $user);
        return redirect()->intended(route('user.dashboard'));
    }

    public function completeLogin(Request $request, User $user): void
    {
        Auth::login($user, $request->boolean('remember'));

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Track device
        $deviceId = $request->cookie('device_id', \Str::uuid());
        UserDevice::updateOrCreate(
            ['user_id' => $user->id, 'device_id' => $deviceId],
            [
                'device_name' => $request->userAgent(),
                'browser'     => $request->header('User-Agent'),
                'ip_address'  => $request->ip(),
                'last_used_at'=> now(),
            ]
        );

        $this->auditService->log('login_success', $user->id, [
            'ip'    => $request->ip(),
            'agent' => $request->userAgent(),
        ]);

        $request->session()->regenerate();
    }

    public function logout(Request $request)
    {
        $this->auditService->log('logout', auth()->id());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
