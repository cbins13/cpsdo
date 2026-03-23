<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;

class OAuthController extends Controller
{
    public function redirectToProvider()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleProviderCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Unable to authenticate with Google.']);
        }

        $googleData = [
            'google_id' => $googleUser->getId(),
            'google_token' => $googleUser->token,
            'google_refresh_token' => $googleUser->refreshToken,
            'avatar' => $googleUser->getAvatar(),
        ];

        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            $user->update(array_merge($googleData, [
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]));
        } else {
            $user = User::create(array_merge($googleData, [
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'email_verified_at' => now(),
                'password' => null,
            ]));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        // Use Inertia::location to force a full-page redirect
        return Inertia::location('/dashboard');
    }
}
