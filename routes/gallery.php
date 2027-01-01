<?php

use App\Http\Controllers\ProjectGalleryController as Gallery;
use Illuminate\Support\Facades\Route;

// Media project Draft (disk privat); login diperiksa di controller
Route::get('/media/gallery/{media}', [Gallery::class, 'show'])->middleware('auth.session')->name('media.gallery');

Route::middleware(['auth', 'auth.session'])->prefix('admin/projects/{project}/media')->group(function () {
    Route::post('/', [Gallery::class, 'store'])->name('admin.media.store');
    Route::put('/order', [Gallery::class, 'order'])->name('admin.media.order');
    Route::delete('/{media}', [Gallery::class, 'destroy'])->name('admin.media.destroy');
});
