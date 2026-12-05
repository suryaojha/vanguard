<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordController extends Controller
{
    public function __construct(private OtpService $otpService) {}

    public function show()
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
        ]);

        $field = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        $user  = User::where($field, $request->login)->first();

        if (!$user) {
            return back()->withErrors(['login' => 'No account found with that email or mobile.']);
        }

        $result = $this->otpService->sendPasswordResetOtp($user->mobile, $user->email, $user->name);

        session([
            'reset_user_id' => $user->id,
            'otp_purpose'   => 'forgot_password',
            'otp_mobile'    => $user->mobile,
            'otp_email'     => $user->email,
        ]);

        return redirect()->route('otp.verify')
            ->with('success', $result['message'] ?? 'OTP sent to your registered mobile/email.');
    }

    public function reset(Request $request)
    {
        $request->validate([
            'otp'                   => 'required|digits:6',
            'password'              => 'required|confirmed|min:8',
            'password_confirmation' => 'required',
        ]);

        $userId = session('reset_user_id');
        $mobile = session('otp_mobile');

        if (!$userId || !$mobile) {
            return redirect()->route('password.request')
                ->withErrors(['otp' => 'Session expired. Please start over.']);
        }

        $result = $this->otpService->verify($mobile, $request->otp, 'password_reset');

        if (!$result['success']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        $user = User::findOrFail($userId);
        $user->update(['password' => Hash::make($request->password)]);

        session()->forget(['reset_user_id', 'otp_mobile', 'otp_email', 'otp_purpose']);

        return redirect()->route('login')
            ->with('success', 'Password reset successfully. You can now login with your new password.');
    }
}
