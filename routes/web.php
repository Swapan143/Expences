<?php

use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('admin.login');
});

Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('manifest');
Route::get('offline', [PwaController::class, 'offline'])->name('offline');
