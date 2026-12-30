<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Storage::extend('gdrive', function ($app, array $config) {
            $adapter = new \App\Services\DriveAdapter($app->make(\App\Services\GoogleDrive::class), $config['bucket'], $config['legacy_root']);

            return new \Illuminate\Filesystem\FilesystemAdapter(new \League\Flysystem\Filesystem($adapter), $adapter, $config);
        });

        //
    }
}
