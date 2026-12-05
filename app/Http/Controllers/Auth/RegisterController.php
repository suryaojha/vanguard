<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\{User, Wallet};
use App\Services\{OtpService, WalletService, NotificationService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, DB, Validator};
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct(
        private OtpService $otpService,
        private WalletService $walletService,
        private NotificationService $notifService,
    ) {}

    public function showRegister()
    {
        $otpRequired = (bool) setting('otp.signup_otp_required', false);
        $otpChannel  = setting('otp.signup_otp_channel', 'sms');

        return view('auth.register', compact('otpRequired', 'otpChannel'));
    }

    /**
     * Step 1 — Send OTP before form submission (if admin requires it)
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'mobile' => 'required|digits:10|unique:users,mobile',
            'email'  => 'required|email|unique:users,email',
            'name'   => 'required|string|min:3|max:150',
        ]);

        $result = $this->otpService->sendSignupOtp(
            $request->mobile,
            $request->email,
            $request->name
        );

        if (!$result['required']) {
            return response()->json(['required' => false, 'message' => 'OTP not required. Proceed to register.']);
        }

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'success'        => true,
            'message'        => $result['message'],
            'channel'        => $result['channel'],
            'masked_mobile'  => $result['masked_mobile'],
            'masked_email'   => $result['masked_email'] ?? null,
            'expiry'         => $result['expiry'],
        ]);
    }

    /**
     * Step 2 — Full registration with OTP verification
     */
    public function register(Request $request)
    {
        $otpRequired = (bool) setting('otp.signup_otp_required', false);

        $rules = [
            'name'            => 'required|string|min:3|max:150',
            'email'           => 'required|email|unique:users,email',
            'mobile'          => 'required|digits:10|unique:users,mobile',
            'password'        => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'pan_number'      => 'nullable|regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/|unique:users,pan_number',
            'date_of_birth'   => 'nullable|date|before:-18 years',
            'address'         => 'nullable|string|max:500',
            'city'            => 'nullable|string|max:100',
            'state'           => 'nullable|string|max:100',
            'pincode'         => 'nullable|digits:6',
            'referral_code'   => 'nullable|exists:users,referral_code',
            'terms'           => 'required|accepted',
        ];

        if ($otpRequired) {
            $rules['otp'] = 'required|digits:' . setting('otp.otp_length', 6);
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Verify OTP if required
        if ($otpRequired) {
            $otpResult = $this->otpService->verify($request->mobile, $request->otp, 'mobile_verify');
            if (!$otpResult['success']) {
                return back()->withErrors(['otp' => $otpResult['message']])->withInput();
            }
        }

        // Find referrer
        $referrer = null;
        if ($request->referral_code) {
            $referrer = User::where('referral_code', $request->referral_code)->first();
        }

        $user = DB::transaction(function () use ($request, $referrer) {
            $user = User::create([
                'name'           => $request->name,
                'email'          => $request->email,
                'mobile'         => $request->mobile,
                'password'       => Hash::make($request->password),
                'pan_number'     => $request->pan_number ? strtoupper($request->pan_number) : null,
                'date_of_birth'  => $request->date_of_birth,
                'address'        => $request->address,
                'city'           => $request->city ?? 'Nagpur',
                'state'          => $request->state ?? 'Maharashtra',
                'pincode'        => $request->pincode,
                'referred_by'    => $referrer?->id,
                'mobile_verified_at' => now(), // Verified via OTP
                'kyc_status'     => 'pending',
            ]);

            // Wallets auto-created in User::boot()

            return $user;
        });

        // Send welcome notifications
        $this->notifService->send($user, 'user_registered', [
            'name' => $user->name,
            'city' => $user->city,
        ]);

        auth()->login($user);

        return redirect()->route('user.dashboard')
            ->with('success', "Welcome to Vanguard Group, {$user->name}! Complete your KYC to start investing.");
    }
}
