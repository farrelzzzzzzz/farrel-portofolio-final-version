<?php

use App\Http\Controllers\WebShowcaseController as C;
use Illuminate\Support\Facades\Route;

Route::get('/web-showcase', [C::class, 'index'])->name('showcase.index');
Route::get('/web-showcase/{showcase}', [C::class, 'show'])->whereNumber('showcase')->name('showcase.show');
Route::get('/drive/{file}', [C::class, 'file'])->name('drive.file');

Route::middleware(['auth', 'auth.session'])->prefix('admin/web-showcase')->name('admin.showcase.')->group(function () {
    Route::get('/', [C::class, 'admin'])->name('index');
    Route::post('/', [C::class, 'save'])->name('store');
    Route::put('/{showcase}', [C::class, 'save'])->name('update');
    Route::patch('/{showcase}/toggle', [C::class, 'toggle'])->name('toggle');
    Route::post('/{showcase}/refresh', [C::class, 'refresh'])->name('refresh');
    Route::delete('/{showcase}', [C::class, 'destroy'])->name('destroy');
});
