<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\NoIndexPrivate::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\ResolveDirectUploads::class,
            \App\Http\Middleware\AdminAsyncForm::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Rahasia tidak boleh ikut tersimpan di session saat validasi gagal
        $exceptions->dontFlash(['new_password', 'new_password_confirmation', 'mail_password', 'fonnte_token']);

        // Halaman login tidak boleh menampilkan error teknis mentah
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, $request) {
            if ($request->is('admin/login')) {
                return redirect('/admin/login')->withInput($request->only('email'))
                    ->withErrors(['email' => 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.']);
            }
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 419 && $request->is('admin/login')) {
                return redirect('/admin/login')->withInput($request->only('email'))
                    ->withErrors(['email' => 'Halaman sudah kedaluwarsa. Silakan masuk kembali.']);
            }
        });
        // Database (session, cache, akun) mati: tampilan sederhana tanpa bergantung pada session
        $exceptions->render(function (\PDOException $e, $request) {
            if ($request->is('admin/login')) {
                return response()->view('admin.login-unavailable', [], 503);
            }
        });
    })->create();
