<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'google_id', 'google_token', 'google_refresh_token', 'avatar', 'email_verified_at', 'phone_number', 'otp_code', 'otp_expires_at', 'otp_attempts', 'otp_last_sent_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'otp_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_last_sent_at' => 'datetime',
        ];
    }

    /**
     * Get the masked phone number for display, e.g. +639 XXXXXXX89
     */
    public function getMaskedPhoneAttribute(): ?string
    {
        if (! $this->phone_number) {
            return null;
        }

        $phone = $this->phone_number;

        if (strlen($phone) < 6) {
            return '***';
        }

        return substr($phone, 0, 4) . ' ' . str_repeat('X', strlen($phone) - 6) . substr($phone, -2);
    }
}
