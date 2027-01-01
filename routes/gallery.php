<?php

use App\Http\Controllers\ProjectGalleryController as Gallery;
use Illuminate\Support\Facades\Route;

// Media project Draft (disk privat); login diperiksa di controller
Route::get('/media/gallery/{media}', [Gallery::class, 'show'])->middleware('auth.session')->name('media.gallery');

Route::middleware(['auth', 'auth.session'])->prefix('admin/projects/{project}/media')->group(function () {
    Route::post('/', [Gallery::class, 'store'])->name('admin.media.store');
    Route::put('/order', [Gallery::class, 'order'])->name('admin.media.order');
    Route::delete('/primary', [Gallery::class, 'destroyPrimary'])->name('admin.media.primary.destroy');
    Route::post('/{media}/primary', [Gallery::class, 'primary'])->whereNumber('media')->name('admin.media.primary');
    Route::delete('/{media}', [Gallery::class, 'destroy'])->whereNumber('media')->name('admin.media.destroy');
});
