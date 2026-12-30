<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use Illuminate\Support\Facades\Hash;

/** Perbaikan akhir Tahap B: pencabutan sesi, kekuatan password, dan autentikasi ulang. */
class StageBAccountTest extends SecureTestCase
{
    private const OLD = 'SandiLama123';
    private const NEW = 'Kunci-Panjang-2027x';

    private function login(string $password = self::OLD)
    {
        return $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => $password]);
    }

    private function changeElsewhere(): void
    {
        $this->admin->forceFill(['password' => Hash::make(self::NEW)])->save();
        auth()->forgetGuards(); // request berikutnya membaca user dari database
    }

    private function project(string $status): Project
    {
        return Project::create(['title' => "P $status", 'slug' => strtolower($status), 'category' => 'Web Development', 'status' => $status]);
    }

    public function test_login_records_password_hash_without_plain_password(): void
    {
        $this->login()->assertRedirect('/admin/dashboard');

        $this->assertNotEmpty(session('password_hash_web'));
        $this->assertStringNotContainsString(self::OLD, serialize(session()->all()));
    }

    public function test_failed_login_creates_no_session_auth(): void
    {
        $this->login('salah-sekali')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull(session('password_hash_web'));
    }

    public function test_session_that_never_opened_admin_is_revoked_after_password_change(): void
    {
        $this->login(); // sengaja tidak mengikuti redirect ke dashboard
        $this->changeElsewhere();

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_revoked_session_cannot_view_draft_but_published_stays_public(): void
    {
        $this->project('Draft');
        $this->project('Published');

        $this->get('/project/published')->assertOk();
        $this->get('/project/draft')->assertNotFound();

        $this->login();
        $this->get('/project/draft')->assertOk();
        $this->changeElsewhere();

        $this->get('/project/draft')->assertRedirect(route('login'));
        $this->get('/project/draft')->assertNotFound();
        $this->get('/project/published')->assertOk();
    }

    public function test_old_password_is_rejected_after_change_via_settings(): void
    {
        $this->login();
        $this->put('/admin/settings/credentials', [
            'login_email' => 'admin@example.test', 'current_password' => self::OLD,
            'new_password' => self::NEW, 'new_password_confirmation' => self::NEW,
        ])->assertSessionHasNoErrors();
        $this->get('/admin/dashboard')->assertOk(); // sesi pemilik tetap aktif
        $this->post('/admin/logout');

        $this->login()->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->login(self::NEW)->assertRedirect('/admin/dashboard');
    }

    public function test_weak_passwords_are_rejected_in_settings_and_not_flashed(): void
    {
        $this->actingAs($this->admin);

        foreach (['password', '12345678', 'Password12345', 'P@ssw0rd2026!', 'Qwertyuiop123', 'Abcdefgh123456',
            'AdminAdmin123', 'Pendek1Aa', 'Aaaaaaaaaaa1'] as $i => $weak) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.9.0.$i"]);
            cache()->flush(); // lewati throttle reauth, yang diuji di test lain
            $this->put('/admin/settings/credentials', [
                'login_email' => 'admin@example.test', 'current_password' => self::OLD,
                'new_password' => $weak, 'new_password_confirmation' => $weak,
            ])->assertSessionHasErrors('new_password');

            $this->assertNull(session('_old_input.new_password'), 'Password tidak boleh tersimpan di session');
            $this->assertNull(session('_old_input.current_password'));
        }

        $this->assertTrue(Hash::check(self::OLD, $this->admin->fresh()->password));
    }

    public function test_weak_password_is_rejected_on_otp_reset(): void
    {
        $this->withSession(['otp_verified' => ['user_id' => $this->admin->id, 'expires' => now()->addMinutes(5)->timestamp]])
            ->post('/admin/reset-password', ['password' => 'Password12345', 'password_confirmation' => 'Password12345'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $this->admin->fresh()->password));
    }

    public function test_email_contacts_token_and_smtp_require_current_password(): void
    {
        Setting::set('admin_whatsapp', '628111');
        $this->actingAs($this->admin);
        $contacts = ['admin_whatsapp' => '628999', 'admin_whatsapp_label' => '0899', 'admin_email' => 'jahat@example.test', 'fonnte_token' => 'token-jahat'];
        $smtp = ['mail_username' => 'jahat@example.test', 'mail_password' => 'app-password-jahat', 'mail_from_name' => 'X'];

        foreach ([[], ['current_password' => 'salah-sekali']] as $auth) {
            $this->put('/admin/settings/credentials', ['login_email' => 'jahat@example.test'] + $auth)->assertSessionHasErrors('current_password');
            $this->post('/admin/settings', $contacts + $auth)->assertSessionHasErrors('current_password');
            $this->post('/admin/settings', $contacts + ['remove_fonnte_token' => 1] + $auth)->assertSessionHasErrors('current_password');
            $this->post('/admin/smtp-setup', $smtp + $auth)->assertSessionHasErrors('current_password');
            $this->assertNull(session('_old_input.fonnte_token'));
            $this->assertNull(session('_old_input.mail_password'));
        }

        $this->assertSame('admin@example.test', $this->admin->fresh()->email);
        $this->assertSame('628111', Setting::get('admin_whatsapp'));
        $this->assertNull(Setting::get('fonnte_token'));
        $this->assertNull(Setting::get('smtp_username'));

        $this->post('/admin/settings', $contacts + ['current_password' => self::OLD])->assertSessionHasNoErrors();
        $this->put('/admin/settings/credentials', ['login_email' => 'baru@example.test', 'current_password' => self::OLD])->assertSessionHasNoErrors();
        $this->assertSame('628999', Setting::get('admin_whatsapp'));
        $this->assertSame('baru@example.test', $this->admin->fresh()->email);
    }

    public function test_password_reconfirmation_is_rate_limited(): void
    {
        $this->actingAs($this->admin);
        for ($i = 0; $i < 10; $i++) {
            $this->put('/admin/settings/credentials', ['login_email' => 'x@example.test', 'current_password' => "tebak$i"]);
        }

        $this->put('/admin/settings/credentials', ['login_email' => 'x@example.test', 'current_password' => self::OLD])->assertStatus(429);
    }

    public function test_forms_ask_for_current_password(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame(2, substr_count($this->get('/admin/settings')->assertOk()->getContent(), 'name="current_password"'));
        $this->get('/admin/smtp-setup')->assertOk()->assertSee('name="current_password"', false);
    }
}
