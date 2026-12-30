<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Project;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->createAdmin();

        // Data contoh hanya untuk database kosong, agar isi website yang ada tidak dicampuri
        if (! Project::exists()) {
            $this->call(ProjectSeeder::class);
        }
        if (! Certificate::exists()) {
            $this->call(CertificateSeeder::class);
        }
    }

    /** Admin hanya dibuat dari ADMIN_EMAIL + ADMIN_PASSWORD; akun yang sudah ada tidak diubah. */
    private function createAdmin(): void
    {
        $email = (string) config('auth.seed_admin.email');
        $password = (string) config('auth.seed_admin.password');

        if ($email === '' || $password === '') {
            $this->command?->warn('Akun admin tidak dibuat: isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env.');

            return;
        }

        // Huruf besar, kecil, dan angka wajib ada; kata umum ditolak walau panjang
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 12
            || ! preg_match('/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)
            || preg_match('/password|admin|qwerty|12345|farrel/i', $password)) {
            throw new \RuntimeException('ADMIN_EMAIL tidak valid atau ADMIN_PASSWORD lemah (min. 12 karakter, huruf besar, kecil, angka, bukan kata umum).');
        }

        User::firstOrCreate(['email' => $email], ['name' => 'Admin', 'password' => Hash::make($password)]);
    }
}
