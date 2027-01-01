<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpResetController;
use App\Http\Controllers\ProjectMediaController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\MagazineController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SmtpController;
use App\Models\Certificate;
use App\Models\Magazine;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/locale.php';
require __DIR__.'/showcase.php';
require __DIR__.'/media.php';
require __DIR__.'/seo.php';
require __DIR__.'/gallery.php';

/*
|--------------------------------------------------------------------------
| PUBLIC WEB (Front-end / "Web Utama")
|--------------------------------------------------------------------------
| All of these pull from the same SQLite database that the admin writes to.
*/

Route::get('/', [AssetController::class, 'index'])->name('portfolio.index');

Route::get('/assets/{type?}', [AssetController::class, 'index'])
    ->where('type', '3d|image|video|figma|magazine|certificate|all')
    ->name('portfolio.assets');

// Backwards-compatible: /project/{slug} still works for project detail pages
Route::get('/project/{slug}', function ($slug) {
    $project = Project::where('slug', $slug)->firstOrFail();
    abort_if($project->status === 'Draft' && !auth()->check(), 404);
    $project->increment('views');
    return view('project-detail', compact('project'));
})->middleware('auth.session')->name('project.show');

// File project Draft (disk privat); pemeriksaan login ada di controller
Route::get('/media/projects/{project}/{field}/{name}', [ProjectMediaController::class, 'show'])
    ->where('field', 'thumbnail|model_file|video_file|pdf_file')
    ->middleware('auth.session')
    ->name('media.project');

Route::get('/certificates', function () {
    $certificates = Certificate::latest()->get();
    return view('certificates', compact('certificates'));
})->name('certificates');

Route::get('/certificates/{certificate}', function (Certificate $certificate) {
    \App\Support\Views::hit('certificate', $certificate->id);

    return view('certificate-show', compact('certificate'));
})->whereNumber('certificate')->name('certificates.show');

/*
|--------------------------------------------------------------------------
| MAGAZINE (DO NOT TOUCH — fixes IDM / HTTP 204 issue for PDF streaming)
|--------------------------------------------------------------------------
*/
Route::get('/magazine/{magazine}', [MagazineController::class, 'show'])->name('magazine.show');

Route::get('/magazine/{magazine}/pdf', [MagazineController::class, 'stream'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ])
    ->name('magazine.pdf');

/*
|--------------------------------------------------------------------------
| ADMIN AUTH & RESET SANDI (OTP)
|--------------------------------------------------------------------------
*/
Route::get('/admin/login', [LoginController::class, 'show'])->name('login');
Route::post('/admin/login', [LoginController::class, 'login'])->middleware('throttle:20,1,login');

Route::controller(OtpResetController::class)->prefix('admin')->group(function () {
    Route::get('/forgot-password', 'emailForm')->name('admin.forgot.password');
    Route::post('/forgot-password', 'sendEmail')->middleware('throttle:3,1,otp-send')->name('admin.forgot.password.send');
    Route::get('/verify-otp', 'verifyEmailForm')->name('admin.forgot.password.verify');
    Route::post('/verify-otp', 'verify')->middleware('throttle:10,1,otp-verify');
    Route::get('/reset-password', 'resetForm')->name('admin.forgot.password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:10,1,otp-reset');

    Route::get('/reset-via-wa', 'whatsappForm')->name('admin.wa.reset');
    Route::post('/reset-via-wa', 'sendWhatsapp')->middleware('throttle:3,1,otp-send')->name('admin.wa.reset.send');
    Route::get('/verify-wa-otp', 'verifyWhatsappForm')->name('admin.wa.reset.verify');
    Route::post('/verify-wa-otp', 'verify')->middleware('throttle:10,1,otp-verify');
});

/*
|--------------------------------------------------------------------------
| ADMIN (CRUD) — Single source of truth for portfolio data
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'auth.session'])->group(function () {

    // Sesi Direct Upload browser -> Google Drive
    Route::post('/admin/uploads/session', \App\Http\Controllers\DirectUploadController::class)
        ->middleware('throttle:60,1,upload-session')->name('admin.uploads.session');

    // ----- Dashboard -----
    Route::get('/admin/dashboard', function () {
        $projects     = Project::latest()->get();
        $certificates = Certificate::latest()->get();
        $magazines    = Magazine::latest()->get();

        $websites = \App\Models\WebShowcase::with('thumbnail')->latest()->get();

        // Statistik memakai pengelompokan yang sama dengan filter kartu
        $byFilter = $projects->countBy(fn ($p) => ProjectController::filterKey($p->category));
        $stats = [
            'total'       => $projects->count() + $certificates->count() + $magazines->count() + $websites->count(),
            '3d'          => $byFilter->get('3d', 0),
            'image'       => $byFilter->get('image', 0),
            'video'       => $byFilter->get('video', 0),
            'figma'       => $byFilter->get('figma', 0),
            'canva'       => $byFilter->get('canva', 0),
            'magazine'    => $magazines->count(),
            'certificate' => $certificates->count(),
            'website'     => $websites->count() + $byFilter->get('website', 0),
        ];

        return view('admin.dashboard', compact(
            'projects', 'certificates', 'magazines', 'websites', 'stats'
        ));
    })->name('admin.dashboard');

    // ----- Daftar aset per kategori -----
    Route::get('/admin/assets/{type}', \App\Http\Controllers\AdminAssetController::class)
        ->whereIn('type', ['3d', 'image', 'video', 'figma', 'canva', 'magazine', 'certificate', 'website', 'other'])
        ->name('admin.assets');

    // ----- Projects (3D / Image / Video / Figma) -----
    Route::post('/admin/projects',                  [ProjectController::class, 'store'])->name('admin.projects.store');
    Route::get('/admin/projects/{project}/edit',    [ProjectController::class, 'edit'])->name('admin.projects.edit');
    Route::put('/admin/projects/{project}',         [ProjectController::class, 'update'])->name('admin.projects.update');
    Route::delete('/admin/projects/{project}',      [ProjectController::class, 'destroy'])->name('admin.projects.destroy');

    // ----- Certificates -----
    Route::post('/admin/certificates',                  [CertificateController::class, 'store'])->name('admin.certificates.store');
    Route::get('/admin/certificates/{certificate}/edit',  [CertificateController::class, 'edit'])->name('admin.certificates.edit');
    Route::put('/admin/certificates/{certificate}',     [CertificateController::class, 'update'])->name('admin.certificates.update');
    Route::delete('/admin/certificates/{certificate}',  [CertificateController::class, 'destroy'])->name('admin.certificates.destroy');

    // ----- Magazines -----
    Route::get('/admin/magazines',                  [MagazineController::class, 'index'])->name('admin.magazines.index');
    Route::get('/admin/magazines/create',           [MagazineController::class, 'create'])->name('admin.magazines.create');
    Route::post('/admin/magazines',                 [MagazineController::class, 'store'])->name('admin.magazines.store');
    Route::get('/admin/magazines/{magazine}/edit',  [MagazineController::class, 'edit'])->name('admin.magazines.edit');
    Route::put('/admin/magazines/{magazine}',       [MagazineController::class, 'update'])->name('admin.magazines.update');
    Route::delete('/admin/magazines/{magazine}',    [MagazineController::class, 'destroy'])->name('admin.magazines.destroy');

    // ----- Logout -----
    Route::post('/admin/logout', [LoginController::class, 'logout'])->name('admin.logout');

    // ----- Settings (Dynamic contact info for forgot password) -----
    Route::get('/admin/settings', function () {
        $settings = [
            'admin_whatsapp'   => Setting::get('admin_whatsapp', '6289666882598'),
            'admin_email'      => Setting::get('admin_email', 'admin@farrel.com'),
            'admin_whatsapp_label' => Setting::get('admin_whatsapp_label', '0896666882598'),
            'has_fonnte_token' => (bool) Setting::getSecret('fonnte_token'),
        ];
        return view('admin.settings', compact('settings'));
    })->name('admin.settings');

    // ----- SMTP Setup (Gmail) -----
    Route::get('/admin/smtp-setup', [SmtpController::class, 'edit'])->name('admin.smtp.setup');
    Route::post('/admin/smtp-setup', [SmtpController::class, 'update'])->middleware('throttle:10,1,reauth')->name('admin.smtp.update');

    // Kontak pemulihan hanya untuk admin yang sudah login
    Route::get('/admin/recovery-contacts', function () {
        return response()->json([
            'whatsapp'       => Setting::get('admin_whatsapp'),
            'whatsapp_label' => Setting::get('admin_whatsapp_label'),
            'email'          => Setting::get('admin_email'),
        ]);
    })->name('admin.recovery.contacts');

    Route::post('/admin/settings', function (Request $request) {
        $data = $request->validate([
            'admin_whatsapp'        => ['required', 'string', 'max:30'],
            'admin_whatsapp_label'  => ['required', 'string', 'max:30'],
            'admin_email'           => ['required', 'email', 'max:255'],
            'fonnte_token'          => ['nullable', 'string', 'max:255'],
            'current_password'      => ['required', 'current_password'],
        ]);
        // Sanitize whatsapp number to digits only (international format, e.g. 6289...)
        $digits = preg_replace('/[^0-9]/', '', $data['admin_whatsapp']);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        Setting::set('admin_whatsapp', $digits, 'WhatsApp Number (Intl)', 'text');
        Setting::set('admin_whatsapp_label', $data['admin_whatsapp_label'], 'WhatsApp Display Label', 'text');
        Setting::set('admin_email', $data['admin_email'], 'Recovery Email', 'email');
        // Kosong = pertahankan token lama
        if ($request->boolean('remove_fonnte_token')) {
            Setting::set('fonnte_token', '', 'Fonnte API Token (WhatsApp Gateway)');
        } elseif (! empty($data['fonnte_token'])) {
            Setting::setSecret('fonnte_token', $data['fonnte_token'], 'Fonnte API Token (WhatsApp Gateway)');
        }
        return redirect()->route('admin.settings')->with('success', 'Kontak pemulihan & konfigurasi WhatsApp berhasil diperbarui.');
    })->middleware('throttle:10,1,reauth')->name('admin.settings.update');

    // ----- Update Admin Login Credentials (Email & Password) -----
    Route::put('/admin/settings/credentials', function (Request $request) {
        $user = auth()->user();
        $rules = [
            'login_email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'current_password' => ['required', 'current_password'],
        ];
        $messages = [
            'login_email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'current_password.current_password' => 'Password saat ini salah.',
        ];

        if ($request->filled('new_password')) {
            $rules['new_password'] = \App\Rules\StrongPassword::rules($request->input('login_email'));
        }

        $data = $request->validate($rules, $messages);

        if ($request->filled('new_password')) {
            $user->password = \Hash::make($data['new_password']);
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
        }

        $user->email = $data['login_email'];
        $user->save();

        return redirect()->route('admin.settings')->with('success', 'Akun login (email & password) berhasil diperbarui.');
    })->middleware('throttle:10,1,reauth')->name('admin.credentials.update');
});
