<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Aturan password admin baru. Password lama yang sudah tersimpan tidak diperiksa ulang. */
class StrongPassword implements ValidationRule
{
    private const COMMON = 'password|passw|sandi|katasandi|rahasia|admin|administrator|qwerty|qwertyuiop|asdfghjkl'
        . '|welcome|letmein|iloveyou|indonesia|bismillah|sayang|farrel|portfolio|portofolio|changeme|secret';

    public function __construct(private ?string $email = null) {}

    /** Daftar aturan siap pakai untuk request validation. */
    public static function rules(?string $email): array
    {
        return ['required', 'string', 'max:72', Password::min(12)->mixedCase()->numbers(), new self($email), 'confirmed'];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $lower = Str::lower((string) $value);
        // "P@ssw0rd2026!" -> "password"; angka/simbol di ujung tidak membuatnya kuat
        $core = preg_replace('/[^a-z]/', '', strtr(
            preg_replace('/^[^a-z]+|[^a-z]+$/', '', $lower),
            ['@' => 'a', '0' => 'o', '1' => 'i', '3' => 'e', '$' => 's', '5' => 's']
        ));
        $name = Str::lower(Str::before((string) $this->email, '@'));

        $guessable = $core === ''
            || preg_match('/^(?:' . self::COMMON . ')+$/', $core)
            || str_contains('abcdefghijklmnopqrstuvwxyz', $core)
            || count(array_unique(str_split($lower))) < 5
            || (strlen($name) >= 4 && str_contains($lower, $name));

        if ($guessable) {
            $fail('Password terlalu mudah ditebak. Hindari kata umum, urutan, atau nama email.');
        }
    }
}
