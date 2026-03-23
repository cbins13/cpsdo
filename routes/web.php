<?php

use App\Http\Controllers\OAuthController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::get('/auth/google/redirect', [OAuthController::class, 'redirectToProvider'])->name('google.login');
Route::get('/auth/google/callback', [OAuthController::class, 'handleProviderCallback']);

use App\Http\Controllers\Auth\SmsChallengeController;
Route::middleware(['guest'])->group(function () {
    Route::get('/two-factor-challenge', [SmsChallengeController::class, 'create'])->name('two-factor.login');
    Route::post('/two-factor-challenge', [SmsChallengeController::class, 'store'])->name('two-factor.verify');
    Route::post('/two-factor-challenge/resend', [SmsChallengeController::class, 'resend'])->name('two-factor.resend');
});

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
