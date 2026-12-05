<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    // Groups and their label mappings
    private array $groups = [
        'company'       => 'Company Details',
        'otp'           => 'OTP Configuration',
        'sms'           => 'SMS / dvhosting Settings',
        'otp_template'  => 'OTP Templates',
        'razorpay'      => 'Razorpay Payment',
        'telegram'      => 'Telegram Bot',
        'smtp'          => 'Email (SMTP)',
        'kyc'           => 'KYC Settings',
        'investment'    => 'Investment Settings',
    ];

    public function index()
    {
        $groups = $this->groups;
        return view('admin.settings.index', compact('groups'));
    }

    public function group(string $group)
    {
        abort_unless(array_key_exists($group, $this->groups), 404);

        $settings = Setting::where('group', $group)
            ->orderBy('id')
            ->get()
            ->keyBy('key');

        $groupLabel = $this->groups[$group];
        return view('admin.settings.group', compact('settings', 'group', 'groupLabel'));
    }

    public function save(Request $request)
    {
        $group = $request->input('group');
        abort_unless(array_key_exists($group, $this->groups), 403);

        foreach ($request->except(['_token', 'group']) as $key => $value) {
            Setting::where('group', $group)
                ->where('key', $key)
                ->update([
                    'value'      => is_array($value) ? json_encode($value) : (string) $value,
                    'updated_by' => auth()->id(),
                ]);
        }

        // Handle boolean checkboxes (unchecked = not in request = false)
        $boolSettings = Setting::where('group', $group)->where('type', 'boolean')->pluck('key');
        foreach ($boolSettings as $key) {
            if (!$request->has($key)) {
                Setting::where('group', $group)->where('key', $key)
                    ->update(['value' => '0', 'updated_by' => auth()->id()]);
            }
        }

        // Clear settings cache
        \Cache::forget("settings_{$group}");
        \Cache::forget('settings_all');

        return back()->with('success', "Settings for '{$this->groups[$group]}' saved successfully.");
    }

    /**
     * Test dvhosting SMS API — sends a test SMS to admin's registered mobile
     */
    public function testSms(Request $request)
    {
        $request->validate(['mobile' => 'required|digits:10']);

        $smsService = app(\App\Services\SmsService::class);
        $result = $smsService->send($request->mobile, 'Test SMS from Vanguard Group admin panel. dvhosting API is working. -Vanguard Group Nagpur');

        return response()->json([
            'success' => $result,
            'message' => $result ? 'Test SMS sent successfully!' : 'Failed to send test SMS. Check API credentials.',
        ]);
    }

    /**
     * Test email OTP
     */
    public function testEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            \Mail::raw(
                "This is a test email from Vanguard Group admin panel. Email is configured correctly.\n\nVanguard Group | Nagpur",
                fn($m) => $m->to($request->email)->subject('Test Email — Vanguard Group')
            );
            return response()->json(['success' => true, 'message' => 'Test email sent!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Email failed: ' . $e->getMessage()]);
        }
    }
}
