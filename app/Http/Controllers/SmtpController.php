<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\MailSettings;
use Illuminate\Http\Request;

class SmtpController extends Controller
{
    public function edit(MailSettings $mail)
    {
        $mail->apply();

        // Password sengaja tidak pernah dikirim ke view
        return view('admin.smtp-setup', [
            'config' => [
                'mail_mailer'    => config('mail.default'),
                'mail_username'  => Setting::get('smtp_username', config('mail.mailers.smtp.username')),
                'mail_from_name' => Setting::get('smtp_from_name', config('mail.from.name')),
            ],
            'hasPassword' => (bool) Setting::getSecret('smtp_password'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'mail_username'  => ['required', 'email', 'max:255'],
            'mail_password'  => [Setting::getSecret('smtp_password') ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
        ]);

        Setting::set('smtp_username', $data['mail_username'], 'SMTP Username', 'email');
        Setting::set('smtp_from_name', $data['mail_from_name'], 'SMTP From Name');

        if (! empty($data['mail_password'])) {
            Setting::setSecret('smtp_password', str_replace(' ', '', $data['mail_password']), 'SMTP Password');
        }

        return redirect()->route('admin.smtp.setup')->with('success', 'Konfigurasi SMTP Gmail berhasil disimpan.');
    }
}
