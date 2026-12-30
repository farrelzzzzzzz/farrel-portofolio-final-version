<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StageBRemainingTest extends TestCase
{
    use RefreshDatabase;

    private function seedAdmin(?string $email, ?string $password): void
    {
        config(['auth.seed_admin' => compact('email', 'password')]);
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
    }

    public function test_seeder_creates_no_admin_without_credentials(): void
    {
        $this->seedAdmin(null, null);

        $this->assertSame(0, User::count());
    }

    public function test_seeder_rejects_weak_password(): void
    {
        foreach (['password', 'Password12345', 'semuahurufkecil'] as $weak) {
            try {
                $this->seedAdmin('owner@example.test', $weak);
                $this->fail("Password lemah diterima: {$weak}");
            } catch (\RuntimeException) {
                $this->assertSame(0, User::count());
            }
        }
    }

    public function test_seeder_creates_admin_once_and_never_overwrites(): void
    {
        $this->seedAdmin('owner@example.test', 'Kunci-Kuat-2026x');
        $hash = User::sole()->password;
        $this->assertTrue(Hash::check('Kunci-Kuat-2026x', $hash));

        $this->seedAdmin('owner@example.test', 'Lain-Sekali-2027y');

        $this->assertSame($hash, User::sole()->password);
    }

    public function test_login_page_does_not_reveal_or_prefill_credentials(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertDontSee('password: password')
            ->assertDontSee('value="password"', false)
            ->assertDontSee('value="admin@farrel.com"', false);
    }

    public function test_cdn_scripts_and_styles_have_integrity(): void
    {
        $missing = [];
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            preg_match_all('#<(?:script|link)\b[^<>]*(?:src|href)="https://(?:cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net)/[^<>]*>#i', $file->getContents(), $m);
            foreach ($m[0] as $tag) {
                if (! str_contains($tag, 'integrity="sha384-') || ! str_contains($tag, 'crossorigin=')) {
                    $missing[] = $file->getRelativePathname() . ': ' . $tag;
                }
            }
        }

        $this->assertSame([], $missing);
        $this->assertFileExists(public_path('assets/pdfjs/pdf.worker.min.js'));
    }
}
