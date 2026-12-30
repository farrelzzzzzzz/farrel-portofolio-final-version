<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Login admin dengan Supabase Auth TIRUAN (Http::fake). Tidak menyentuh project Supabase asli. */
class SupabaseLoginTest extends SecureTestCase
{
    private const PASS = 'SandiLama123';

    private string $mode = 'ok';

    protected function setUp(): void
    {
        parent::setUp();
        config(['integrations.supabase' => ['url' => 'https://uji.supabase.test', 'anon_key' => 'anon-uji', 'admins' => ['admin@example.test']]]);
        Http::preventStrayRequests();
        Http::fake(function (Request $r) {
            if ($this->mode === 'down') {
                throw new ConnectionException('cURL error 28: Operation timed out');
            }
            if ($this->mode !== 'ok') {
                return Http::response(['msg' => 'RAHASIA-TEKNIS'], (int) $this->mode);
            }
            $known = in_array($r['email'], ['admin@example.test', 'biasa@example.test'], true);

            return $known && $r['password'] === self::PASS
                ? Http::response(['access_token' => 'TOKEN-RAHASIA', 'user' => ['email' => $r['email']]])
                : Http::response(['error_code' => 'invalid_credentials'], 400);
        });
    }

    private function login(string $email = 'admin@example.test', string $password = self::PASS)
    {
        return $this->from('/admin/login')->post('/admin/login', compact('email', 'password'));
    }

    private function assertRejected($response, string $text): void
    {
        $response->assertRedirect('/admin/login')->assertSessionHasErrors('email');
        $this->assertStringContainsString($text, session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_success_session_dashboard_and_logout(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $before = session()->getId();
        $this->login()->assertRedirect('/admin/dashboard');
        $this->assertNotSame($before, session()->getId());
        $this->assertStringNotContainsString('TOKEN-RAHASIA', serialize(session()->all()));
        $this->assertStringNotContainsString(self::PASS, serialize(session()->all()));
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_wrong_password_and_unknown_email_look_the_same(): void
    {
        $this->assertRejected($this->login(password: 'salah'), 'Email atau password salah.');
        $this->assertRejected($this->login('tidakada@example.test'), 'Email atau password salah.');
    }

    public function test_non_admin_is_rejected(): void
    {
        $this->assertRejected($this->login('biasa@example.test'), 'tidak memiliki akses admin');
        $this->assertDatabaseMissing('users', ['email' => 'biasa@example.test']);
    }

    public function test_outage_shows_friendly_message_and_does_not_lock_account(): void
    {
        foreach (['down', '500', '401'] as $mode) {
            $this->mode = $mode;
            $this->assertRejected($this->login(), 'tidak dapat dihubungi');
            $this->assertRejected($this->login(), 'tidak dapat dihubungi');
        }
        $this->mode = '429';
        $this->assertRejected($this->login(), 'Terlalu banyak percobaan');
        $this->mode = 'ok';
        $this->login()->assertRedirect('/admin/dashboard');
    }

    public function test_five_wrong_passwords_lock_temporarily(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login(password: 'salah');
        }
        $this->assertRejected($this->login(), 'Coba lagi dalam');
        $this->travel(61)->seconds();
        $this->login()->assertRedirect('/admin/dashboard');
    }

    public function test_route_throttle_does_not_show_raw_429(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->login("u$i@example.test");
        }
        $this->assertRejected($this->login(), 'Terlalu banyak percobaan');
    }

    public function test_login_page_only_has_email_password_and_button(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('name="email"', false)->assertSee('name="password"', false)
            ->assertSee('Tampilkan password')
            ->assertDontSee('Lupa')->assertDontSee('Turnstile')->assertDontSee('forgot-password');
    }
}
