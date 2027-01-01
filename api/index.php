<?php

// Entry point Vercel. Filesystem hanya bisa ditulis di /tmp (sementara).
$storage = '/tmp/storage';
foreach (['app/public', 'app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
    is_dir("$storage/$dir") || mkdir("$storage/$dir", 0755, true);
}

foreach ([
    'LARAVEL_STORAGE_PATH' => $storage,
    'VIEW_COMPILED_PATH' => "$storage/framework/views",
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
] as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

// APP_URL kosong atau localhost: pakai domain produksi bawaan Vercel (canonical, sitemap, URL file)
$appUrl = (string) getenv('APP_URL');
$domain = (string) getenv('VERCEL_PROJECT_PRODUCTION_URL');
if ($domain !== '' && ($appUrl === '' || in_array(parse_url($appUrl, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))) {
    putenv("APP_URL=https://$domain");
    $_ENV['APP_URL'] = $_SERVER['APP_URL'] = "https://$domain";
}

$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['SCRIPT_NAME'] = '/index.php';

require __DIR__.'/../public/index.php';
