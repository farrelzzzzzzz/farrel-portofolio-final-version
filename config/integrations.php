<?php
return [
    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'anon_key' => env('SUPABASE_ANON_KEY'),
        'admins' => array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('SUPABASE_ADMIN_EMAILS')))),
        'legacy_fallback' => (bool) env('AUTH_LEGACY_FALLBACK', false),
    ],
    // Layanan screenshot eksternal (opsional). Kosong = tidak dipakai; thumbnail dari Open Graph/favicon.
    'screenshot' => [
        'url' => env('SCREENSHOT_URL'), // harus memuat {url} dan mengembalikan gambar
        'key' => env('SCREENSHOT_API_KEY'),
        'key_header' => env('SCREENSHOT_API_KEY_HEADER', 'x-api-key'),
        'timeout' => (int) env('SCREENSHOT_TIMEOUT', 30),
    ],
    'blender_path' => env('BLENDER_PATH', 'C:\\Program Files\\Blender Foundation\\Blender 3.6\\blender.exe'),
    // File besar dilayani fungsi Node streaming (respons fungsi PHP dibatasi 4,5 MB)
    'stream_redirect' => (bool) env('DRIVE_STREAM_REDIRECT', env('VERCEL', false)),
    'drive' => [
        'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
        'folder_id' => env('GOOGLE_DRIVE_FOLDER_ID'),
        'folders' => [
            'magazines' => env('GOOGLE_DRIVE_FOLDER_MAGAZINES'),
            'models3d' => env('GOOGLE_DRIVE_FOLDER_3D'),
            'certificates' => env('GOOGLE_DRIVE_FOLDER_CERTIFICATES'),
            'project_images' => env('GOOGLE_DRIVE_FOLDER_IMAGES'),
            'videos' => env('GOOGLE_DRIVE_FOLDER_VIDEOS'),
        ],
    ],
];
