<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'label', 'type'];

    /** Nilai rahasia disimpan terenkripsi. Nilai lama yang masih polos tetap terbaca. */
    public static function getSecret(string $key): ?string
    {
        $value = static::get($key);

        if (! $value) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // Ciphertext dari APP_KEY lain tidak boleh dipakai sebagai nilai polos
            return str_starts_with($value, 'eyJpdiI6') ? null : $value;
        }
    }

    public static function setSecret(string $key, string $value, ?string $label = null): void
    {
        static::set($key, Crypt::encryptString($value), $label, 'secret');
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $setting = static::where('key', $key)->first();
        return $setting?->value ?? $default;
    }

    public static function set(string $key, ?string $value, ?string $label = null, string $type = 'text'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'label' => $label ?? ucfirst(str_replace('_', ' ', $key)), 'type' => $type]
        );
    }
}
