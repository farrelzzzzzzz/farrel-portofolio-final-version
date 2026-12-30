<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const MSG_INVALID = 'Email atau password salah.';
    private const MSG_DENIED = 'Akun ini tidak memiliki akses admin.';
    private const MSG_UNCONFIRMED = 'Email akun ini belum dikonfirmasi.';
    private const MSG_BUSY = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
    private const MSG_UNAVAILABLE = 'Layanan login sedang tidak dapat dihubungi. Periksa koneksi lalu coba lagi.';

    public function show()
    {
        return auth()->check() ? redirect('/admin/dashboard') : view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.max'         => 'Email terlalu panjang.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = 'login:' . sha1(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."])
                ->onlyInput('email');
        }

        if ($error = $this->authenticate($credentials)) {
            // Gangguan layanan bukan kesalahan pengguna: jangan ikut mengunci akun
            if (in_array($error, [self::MSG_INVALID, self::MSG_DENIED], true)) {
                RateLimiter::hit($key, 60);
            }

            return back()->withErrors(['email' => $error])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        // Dicatat sejak login (hanya turunan hash, bukan password), agar ganti password mencabut sesi ini
        $guard = auth()->guard();
        $request->session()->put(
            'password_hash_' . auth()->getDefaultDriver(),
            $guard->hashPasswordForCookie($guard->user()->getAuthPassword())
        );

        return redirect()->intended('/admin/dashboard');
    }

    /** Login hanya lewat Supabase Auth. Mengembalikan null bila berhasil, atau pesan untuk pengguna. */
    private function authenticate(array $credentials): ?string
    {
        $config = config('integrations.supabase');

        // Supabase wajib aktif. Jangan diam-diam menerima login lokal jika konfigurasi kosong.
        if (empty($config['url']) || empty($config['anon_key']) || empty($config['admins'])) {
            logger()->error('Supabase Auth belum dikonfigurasi lengkap; login admin ditolak.');
            return self::MSG_UNAVAILABLE;
        }

        $email = Str::lower($credentials['email']);

        try {
            $response = Http::connectTimeout(5)->timeout(10)
                ->withHeaders(['apikey' => $config['anon_key']])
                ->post(rtrim($config['url'], '/').'/auth/v1/token?grant_type=password', $credentials);
        } catch (ConnectionException $e) {
            // Sengaja tanpa report(): stack trace dapat memuat argumen berisi password
            logger()->warning('Supabase Auth tidak dapat dihubungi (koneksi gagal atau timeout).');
            return self::MSG_UNAVAILABLE;
        }

        if (! $response->successful()) {
            $status = $response->status();
            $code = (string) ($response->json('error_code') ?? $response->json('error'));

            if ($status === 429) {
                return self::MSG_BUSY;
            }
            if ($code === 'email_not_confirmed') {
                return self::MSG_UNCONFIRMED;
            }
            if (in_array($status, [400, 422], true)) {
                return self::MSG_INVALID;
            }

            logger()->error('Supabase Auth mengembalikan status tak terduga.', ['status' => $status]);

            return self::MSG_UNAVAILABLE;
        }

        if (Str::lower((string) $response->json('user.email')) !== $email) {
            return self::MSG_UNAVAILABLE;
        }

        if (! in_array($email, $config['admins'], true)) {
            return self::MSG_DENIED;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name ??= 'Admin';
        // Hash lokal disamakan agar konfirmasi "current_password" di Settings tetap bekerja
        if (! $user->exists || ! Hash::check($credentials['password'], $user->password)) {
            $user->password = $credentials['password'];
        }
        $user->save();
        auth()->login($user);

        return null;
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
