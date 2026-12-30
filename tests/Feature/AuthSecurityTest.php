<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Notifications\OtpPasswordResetNotification;
use App\Services\MailSettings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class AuthSecurityTest extends SecureTestCase
{
    private function requestOtp(string $email = 'admin@example.test'): ?string
    {
        $otp = null;
        $this->post('/admin/forgot-password', ['email' => $email])->assertRedirect(route('admin.forgot.password.verify'));
        Notification::assertSentTo($this->admin, OtpPasswordResetNotification::class, function ($n) use (&$otp) {
            $otp = $n->otp;

            return true;
        });

        return $otp;
    }

    public function test_admin_routes_require_login(): void
    {
        $gets = ['/admin/dashboard', '/admin/settings', '/admin/smtp-setup', '/admin/magazines', '/admin/magazines/create',
            '/admin/recovery-contacts'];
        foreach ($gets as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $writes = [['post', '/admin/projects'], ['put', '/admin/projects/1'], ['delete', '/admin/projects/1'],
            ['post', '/admin/certificates'], ['post', '/admin/magazines'], ['post', '/admin/settings'],
            ['put', '/admin/settings/credentials'], ['post', '/admin/smtp-setup']];
        foreach ($writes as [$method, $url]) {
            $this->$method($url)->assertRedirect();
            $this->assertGuest();
        }
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_login_is_locked_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'salah']);
        }
        $this->post('/admin/login', ['email' => 'ADMIN@example.test', 'password' => 'SandiLama123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'SandiLama123'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_regenerates_session_and_logout_ends_it(): void
    {
        $this->get('/admin/login');
        $before = session()->getId();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'SandiLama123']);
        $this->assertNotSame($before, session()->getId());
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_session_with_stale_password_hash_is_logged_out(): void
    {
        $this->actingAs($this->admin)->withSession(['password_hash_web' => 'sandi-lama'])
            ->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_changing_own_password_keeps_current_session(): void
    {
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'SandiLama123']);
        $this->put('/admin/settings/credentials', [
            'login_email' => 'admin@example.test', 'current_password' => 'SandiLama123',
            'new_password' => 'SandiBaru123', 'new_password_confirmation' => 'SandiBaru123',
        ])->assertSessionHasNoErrors();
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_reset_is_impossible_without_otp(): void
    {
        $this->requestOtp();
        $this->get('/admin/reset-password')->assertRedirect(route('admin.forgot.password'));
        $this->post('/admin/reset-password', ['password' => 'Penyerang123', 'password_confirmation' => 'Penyerang123']);
        $this->assertTrue(Hash::check('SandiLama123', $this->admin->fresh()->password));
    }

    public function test_otp_is_not_stored_in_plaintext_and_is_single_use(): void
    {
        $otp = $this->requestOtp();
        $this->assertNull($this->admin->fresh()->otp_code);
        $this->assertNotSame($otp, cache()->get('otp:' . $this->admin->id));
        $this->assertNotContains($otp, session()->all(), 'OTP tidak boleh ada di session');

        $this->post('/admin/verify-otp', ['otp' => $otp])->assertRedirect(route('admin.forgot.password.reset'));
        $this->post('/admin/reset-password', ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('SandiBaru123', $this->admin->fresh()->password));

        $this->withSession(['reset_email' => 'admin@example.test'])
            ->post('/admin/verify-otp', ['otp' => $otp])->assertSessionHasErrors('otp');
        $this->get('/admin/reset-password')->assertRedirect(route('admin.forgot.password'));
    }

    public function test_wrong_otp_is_rejected_and_attempts_are_limited(): void
    {
        $otp = $this->requestOtp();
        $wrong = $otp === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/verify-otp', ['otp' => $wrong])->assertSessionHasErrors('otp');
        }
        $this->post('/admin/verify-otp', ['otp' => $otp])->assertSessionHasErrors('otp');
        $this->assertNull(cache()->get('otp:' . $this->admin->id));
        $this->get('/admin/reset-password')->assertRedirect(route('admin.forgot.password'));
    }

    public function test_expired_otp_is_rejected(): void
    {
        $otp = $this->requestOtp();
        $this->travel(11)->minutes();
        $this->post('/admin/verify-otp', ['otp' => $otp])->assertSessionHasErrors('otp');
    }

    public function test_otp_requests_are_limited_per_email_across_ips(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])
                ->post('/admin/forgot-password', ['email' => 'admin@example.test'])->assertRedirect();
        }
        Notification::assertSentToTimes($this->admin, OtpPasswordResetNotification::class, 3);
    }

    public function test_unknown_email_gets_the_same_response(): void
    {
        foreach (['/admin/forgot-password', '/admin/reset-via-wa'] as $i => $url) {
            $known = $this->withServerVariables(['REMOTE_ADDR' => "10.1.$i.1"])->post($url, ['email' => 'admin@example.test']);
            $knownMessage = session('success');
            $unknown = $this->withServerVariables(['REMOTE_ADDR' => "10.1.$i.2"])->post($url, ['email' => 'tidakada@example.test']);
            $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
            $this->assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
            $this->assertSame($knownMessage, session('success'));
            $unknown->assertSessionHasNoErrors();
        }
    }

    public function test_dev_otp_never_shows_outside_local_environment(): void
    {
        config(['mail.default' => 'log']);
        $this->post('/admin/reset-via-wa', ['email' => 'admin@example.test']);
        $this->assertNull(session('dev_otp'));
        $this->get('/admin/verify-wa-otp')->assertOk()->assertViewHas('devOtp', null);
    }

    public function test_recovery_number_is_masked_for_guests(): void
    {
        Setting::set('admin_whatsapp', '628123456789');
        Setting::set('admin_whatsapp_label', '08123456789');
        $this->get('/admin/reset-via-wa')->assertOk()->assertDontSee('08123456789')->assertDontSee('628123456789');
    }

    public function test_smtp_password_is_encrypted_hidden_and_env_untouched(): void
    {
        $env = base_path('.env');
        $before = is_file($env) ? hash_file('sha256', $env) : null;
        $this->actingAs($this->admin)->post('/admin/smtp-setup', [
            'mail_username' => 'kirim@example.test', 'mail_password' => 'rahasia-sekali-123', 'mail_from_name' => 'Admin', 'current_password' => 'SandiLama123',
        ])->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('rahasia', Setting::get('smtp_password'));
        $this->get('/admin/smtp-setup')->assertOk()->assertDontSee('rahasia-sekali-123');
        $this->assertSame($before, is_file($env) ? hash_file('sha256', $env) : null);

        // Kosong = pertahankan password lama
        $this->post('/admin/smtp-setup', ['mail_username' => 'kirim@example.test', 'mail_password' => '', 'mail_from_name' => 'Admin', 'current_password' => 'SandiLama123'])
            ->assertSessionHasNoErrors();
        app(MailSettings::class)->apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('rahasia-sekali-123', config('mail.mailers.smtp.password'));

        $this->post('/admin/smtp-setup', ['mail_username' => 'kirim@example.test', 'mail_from_name' => "A\nAPP_DEBUG=true", 'current_password' => 'SandiLama123'])
            ->assertSessionHasErrors('mail_from_name');
    }

    public function test_fonnte_token_is_encrypted_hidden_and_used(): void
    {
        Http::fake();
        $form = ['admin_whatsapp' => '08123456789', 'admin_whatsapp_label' => '08123456789', 'admin_email' => 'a@example.test', 'current_password' => 'SandiLama123'];
        $this->actingAs($this->admin)->post('/admin/settings', $form + ['fonnte_token' => 'token-rahasia-xyz']);
        $this->post('/admin/settings', $form);
        $this->assertStringNotContainsString('rahasia', Setting::get('fonnte_token'));
        $this->assertSame('token-rahasia-xyz', Setting::getSecret('fonnte_token'));
        $this->get('/admin/settings')->assertOk()->assertDontSee('token-rahasia-xyz');

        auth()->logout();
        $this->post('/admin/reset-via-wa', ['email' => 'admin@example.test']);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'token-rahasia-xyz'));
    }
}
