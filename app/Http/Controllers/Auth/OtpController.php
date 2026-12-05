<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function __construct(private OtpService $otpService) {}

    public function send(Request $request)
    {
        $request->validate([
            'mobile'  => 'required|digits:10',
            'purpose' => 'required|string',
        ]);

        $purpose = $request->purpose;
        $mobile  = $request->mobile;
        $email   = $request->email ?? '';
        $name    = $request->name ?? '';

        $result = match ($purpose) {
            'signup'          => $this->otpService->sendSignupOtp($mobile, $email, $name),
            'login'           => $this->otpService->sendLoginOtp($mobile, $email, $name),
            'forgot_password' => $this->otpService->sendPasswordResetOtp($mobile, $email, $name),
            'withdrawal'      => $this->otpService->sendWithdrawalOtp($mobile, $email, $name),
            default           => ['success' => false, 'message' => 'Unknown OTP purpose.'],
        };

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        session([
            'otp_purpose' => $purpose,
            'otp_mobile'  => $mobile,
            'otp_email'   => $email,
        ]);

        return redirect()->route('otp.verify')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function verify(Request $request)
    {
        if ($request->isMethod('GET')) {
            return view('auth.otp');
        }

        $request->validate([
            'otp'     => 'required|digits:' . config('otp.length', 6),
            'purpose' => 'required|string',
        ]);

        $mobile  = session('otp_mobile', $request->mobile);
        $purpose = $request->purpose;

        $otpType = match ($purpose) {
            'signup'          => 'mobile_verify',
            'login'           => 'login',
            'forgot_password' => 'password_reset',
            'withdrawal'      => 'withdrawal',
            default           => $purpose,
        };

        $result = $this->otpService->verify($mobile, $request->otp, $otpType);

        if (!$result['success']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        session(['otp_verified_' . $purpose => true]);

        return redirect()->route(match ($purpose) {
            'signup'          => 'user.dashboard',
            'login'           => 'user.dashboard',
            'forgot_password' => 'password.reset',
            default           => 'home',
        })->with('success', 'OTP verified successfully.');
    }
}
