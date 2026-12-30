<?php

use App\Services\MediaStream;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Hanya disk "public"; file Draft (disk "local") tidak pernah dilayani dari sini.
$serve = function (Request $request, string $path) {
    abort_if(str_contains($path, '..') || str_contains($path, '\\')
        || preg_match('#(^|/)\.|\.(php\d*|phtml|phar|html?|xhtml|svg|js)$#i', $path), 404);

    return MediaStream::respond($request, 'public', $path, ['Cache-Control' => 'public, max-age=300']);
};

Route::get('/storage/{path}', $serve)->where('path', '.*');
