<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{lang}', function (Request $request, string $lang) {
    abort_unless(in_array($lang, ['id', 'en'], true), 404);

    $request->session()->put('locale', $lang);
    app()->setLocale($lang);

    // Only redirect back to a URL on this same host.
    $previous = url()->previous();
    $previousHost = parse_url($previous, PHP_URL_HOST);

    if (! $previousHost || ! hash_equals($request->getHost(), $previousHost)) {
        $previous = route('portfolio.index');
    }

    return redirect()->to($previous);
})->name('locale.switch');
