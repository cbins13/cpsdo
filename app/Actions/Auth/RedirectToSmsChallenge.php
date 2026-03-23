<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Fortify;

class RedirectToSmsChallenge
{
    public function handle(Request $request, $next)
    {
        $user = User::where(Fortify::username(), $request->{Fortify::username()})->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $next($request);
        }

        // Only trigger SMS 2FA for users with a phone number
        if (! $user->phone_number) {
            return $next($request);
        }

        // Generate 6-digit OTP
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
            'otp_last_sent_at' => now(),
        ]);

        // Send SMS via third-party API
        $smsService = app(SmsService::class);
        $sent = $smsService->sendOtp($user->phone_number, $otp);

        if (! $sent) {
            Log::warning("SMS OTP failed to send for user {$user->id}, falling back to log");
            Log::info("SMS OTP for {$user->email}: {$otp}");
        }

        // Store user ID in session for the challenge screen
        $request->session()->put('login.id', $user->id);
        $request->session()->put('login.remember', $request->boolean('remember'));

        return redirect()->route('two-factor.login');
    }
}
