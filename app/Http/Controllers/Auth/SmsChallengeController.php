<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwilioSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SmsChallengeController extends Controller
{
    protected const MAX_ATTEMPTS = 5;
    protected const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Show the 2FA challenge form.
     */
    public function create(Request $request)
    {
        if (! $request->session()->has('login.id')) {
            return redirect()->route('login');
        }

        $user = User::find($request->session()->get('login.id'));

        if (! $user) {
            return redirect()->route('login');
        }

        $canResendAt = $user->otp_last_sent_at
            ? $user->otp_last_sent_at->addSeconds(self::RESEND_COOLDOWN_SECONDS)->toIso8601String()
            : null;

        return Inertia::render('auth/TwoFactorChallenge', [
            'maskedPhone' => $user->masked_phone,
            'canResendAt' => $canResendAt,
        ]);
    }

    /**
     * Verify the OTP code.
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $userId = $request->session()->get('login.id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        $cacheKey = 'sms_code_' . $user->id;
        $expectedCode = Cache::get($cacheKey);

        if (!$expectedCode || $request->code !== $expectedCode) {
            return back()->withErrors(['code' => 'The verification code is invalid or has expired.']);
        }

        Cache::forget($cacheKey);

        $user->update([
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
            'otp_last_sent_at' => null,
        ]);

        // Log the user in
        Auth::login($user, $request->session()->get('login.remember', false));
        $request->session()->forget(['login.id', 'login.remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Resend the OTP code.
     */
    public function resend(Request $request)
    {
        $userId = $request->session()->get('login.id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        $this->sendVerificationCode($user);

        return back()->with('status', 'A new verification code has been sent.');
    }

    public function sendVerificationCode($user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put('sms_code_' . $user->id, $code, now()->addMinutes(10));

        $sms = app(TwilioSmsService::class);
        $sms->send($user->phone_number, "Your verification code is: {$code}");
    }
}
