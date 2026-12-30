<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Notifications\OtpPasswordResetNotification;
use App\Services\MailSettings;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * Reset sandi lewat OTP (email atau WhatsApp).
 * Respons sengaja sama untuk email terdaftar maupun tidak.
 */
class OtpResetController extends Controller
{
    private const MAX_SENDS = 3;       // per email per 10 menit
    private const MAX_ATTEMPTS = 5;    // per email per 10 menit
    private const WINDOW = 600;

    public function __construct(private OtpService $otps) {}

    public function emailForm()
    {
        return view('admin.forgot-password');
    }

    public function whatsappForm()
    {
        return view('admin.reset-via-wa', ['recovery' => $this->maskedContacts()]);
    }

    public function sendEmail(Request $request, MailSettings $mail)
    {
        $user = $this->startRequest($request);

        if ($user) {
            $otp = $this->otps->issue($user);
            $mail->apply();
            $this->rememberDevOtp($request, config('mail.default') === 'log', $otp);

            // Dikirim setelah respons, agar waktu respons tidak membocorkan keberadaan akun
            defer(function () use ($user, $otp) {
                try {
                    Notification::send($user, new OtpPasswordResetNotification($otp));
                } catch (\Throwable $e) {
                    Log::error('OTP email send failed: ' . $e->getMessage());
                }
            })->always();
        }

        return redirect()->route('admin.forgot.password.verify')
            ->with('success', 'Jika email terdaftar, kode OTP sudah dikirim. Cek inbox atau folder spam.');
    }

    public function sendWhatsapp(Request $request)
    {
        $user = $this->startRequest($request);

        if ($user) {
            $otp = $this->otps->issue($user);
            $token = Setting::getSecret('fonnte_token');
            $target = Setting::get('admin_whatsapp');
            $this->rememberDevOtp($request, ! $token, $otp);

            if ($token && $target) {
                defer(function () use ($token, $target, $otp) {
                    try {
                        Http::timeout(10)->withHeaders(['Authorization' => $token])
                            ->post('https://api.fonnte.com/send', [
                                'target'  => $target,
                                'message' => "Kode OTP reset sandi: {$otp}\nBerlaku 10 menit. Jangan berikan kepada siapa pun.",
                            ]);
                    } catch (\Throwable $e) {
                        Log::error('Fonnte WA send failed: ' . $e->getMessage());
                    }
                })->always();
            }
        }

        return redirect()->route('admin.wa.reset.verify')
            ->with('success', 'Jika email terdaftar, kode OTP dikirim ke WhatsApp admin. Tidak menerima kode? Gunakan reset lewat email.');
    }

    public function verifyEmailForm(Request $request)
    {
        if (! $request->session()->has('reset_email')) {
            return redirect()->route('admin.forgot.password');
        }

        return view('admin.verify-otp', ['devOtp' => $this->devOtp($request)]);
    }

    public function verifyWhatsappForm(Request $request)
    {
        if (! $request->session()->has('reset_email')) {
            return redirect()->route('admin.wa.reset');
        }

        return view('admin.verify-wa-otp', [
            'devOtp'   => $this->devOtp($request),
            'recovery' => $this->maskedContacts(),
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['otp' => ['required', 'string', 'digits:6']]);
        $email = $request->session()->get('reset_email');

        if (! $email) {
            return redirect()->route('admin.forgot.password')->withErrors(['email' => 'Sesi habis, silakan ulangi.']);
        }

        $key = 'otp-attempts:' . sha1($email);
        $user = User::where('email', $email)->first();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            if ($user) {
                $this->otps->forget($user);
            }

            return back()->withErrors(['otp' => 'Terlalu banyak percobaan. Tunggu 10 menit lalu minta kode baru.']);
        }

        if (! $user || ! $this->otps->consume($user, $data['otp'])) {
            RateLimiter::hit($key, self::WINDOW);

            return back()->withErrors(['otp' => 'Kode OTP salah atau sudah kadaluarsa.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('dev_otp');
        $request->session()->regenerate();
        $request->session()->put('otp_verified', [
            'user_id' => $user->id,
            'expires' => now()->addMinutes(OtpService::TTL_MINUTES)->timestamp,
        ]);

        return redirect()->route('admin.forgot.password.reset');
    }

    public function resetForm(Request $request)
    {
        if (! $this->verifiedUser($request)) {
            return redirect()->route('admin.forgot.password');
        }

        return view('admin.reset-password');
    }

    public function reset(Request $request)
    {
        $user = $this->verifiedUser($request);

        if (! $user) {
            return redirect()->route('admin.forgot.password');
        }

        $data = $request->validate(['password' => StrongPassword::rules($user->email)]);

        $user->forceFill([
            'password'       => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->forget(['reset_email', 'otp_verified', 'dev_otp']);

        return redirect()->route('login')->with('success', 'Sandi berhasil diperbarui. Silakan login dengan sandi baru Anda.');
    }

    /** Mencatat permintaan dan mengembalikan user hanya jika OTP boleh dikirim. */
    private function startRequest(Request $request): ?User
    {
        $email = Str::lower($request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email']);
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $request->session()->forget(['otp_verified', 'dev_otp']);
        $request->session()->put('reset_email', $user->email ?? $email);

        $key = 'otp-send:' . sha1($email);
        if (RateLimiter::tooManyAttempts($key, self::MAX_SENDS)) {
            return null;
        }
        RateLimiter::hit($key, self::WINDOW);

        return $user;
    }

    private function verifiedUser(Request $request): ?User
    {
        $verified = $request->session()->get('otp_verified');

        if (! $verified || $verified['expires'] < now()->timestamp) {
            return null;
        }

        return User::find($verified['user_id']);
    }

    /** OTP di layar HANYA untuk development di komputer sendiri. */
    private function mayShowDevOtp(Request $request): bool
    {
        return app()->environment('local') && in_array($request->ip(), ['127.0.0.1', '::1'], true);
    }

    private function rememberDevOtp(Request $request, bool $notDelivered, string $otp): void
    {
        if ($notDelivered && $this->mayShowDevOtp($request)) {
            $request->session()->put('dev_otp', $otp);
        }
    }

    private function devOtp(Request $request): ?string
    {
        return $this->mayShowDevOtp($request) ? $request->session()->get('dev_otp') : null;
    }

    private function maskedContacts(): array
    {
        $label = (string) Setting::get('admin_whatsapp_label', '');

        return [
            'whatsapp_label' => $label === '' ? 'admin' : Str::mask($label, '*', 2, max(strlen($label) - 4, 0)),
        ];
    }
}
