<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

/**
 * Konfigurasi SMTP dari panel admin disimpan di tabel settings (password terenkripsi),
 * bukan ditulis ke .env. Jika belum diisi, konfigurasi .env tetap dipakai.
 */
class MailSettings
{
    public function apply(): void
    {
        $username = Setting::get('smtp_username');
        $password = Setting::getSecret('smtp_password');

        if (! $username || ! $password) {
            return;
        }

        config([
            'mail.default'               => 'smtp',
            'mail.mailers.smtp.url'      => null,
            'mail.mailers.smtp.scheme'   => null,
            'mail.mailers.smtp.host'     => 'smtp.gmail.com',
            'mail.mailers.smtp.port'     => 587,
            'mail.mailers.smtp.username' => $username,
            'mail.mailers.smtp.password' => $password,
            'mail.from.address'          => $username,
            'mail.from.name'             => Setting::get('smtp_from_name', config('mail.from.name')),
        ]);

        Mail::purge('smtp');
    }
}
