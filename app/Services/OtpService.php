<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * OTP disimpan sebagai HMAC di cache, tidak pernah polos di database atau session.
 * Berlaku 10 menit dan sekali pakai.
 */
class OtpService
{
    public const TTL_MINUTES = 10;

    public function issue(User $user): string
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), $this->hash($otp), now()->addMinutes(self::TTL_MINUTES));

        // Bersihkan OTP polos peninggalan versi lama
        $user->forceFill(['otp_code' => null, 'otp_expires_at' => null])->save();

        return $otp;
    }

    public function consume(User $user, string $otp): bool
    {
        $stored = Cache::get($this->key($user));

        if (! $stored || ! hash_equals($stored, $this->hash($otp))) {
            return false;
        }

        $this->forget($user);

        return true;
    }

    public function forget(User $user): void
    {
        Cache::forget($this->key($user));
    }

    private function key(User $user): string
    {
        return 'otp:' . $user->id;
    }

    private function hash(string $otp): string
    {
        return hash_hmac('sha256', $otp, (string) config('app.key'));
    }
}
