<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiscussionController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\MeetingController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('meetings', [MeetingController::class, 'store'])->name('meetings.store');

    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('chat/with/{user}', [ChatController::class, 'with'])->name('chat.with');
    Route::get('chat/{conversation}', [ChatController::class, 'index'])->name('chat.show');
    Route::get('chat/{conversation}/messages', [ChatController::class, 'messages'])->name('chat.messages.index');
    Route::post('chat/{conversation}/messages', [ChatController::class, 'store'])->name('chat.messages.store');

    Route::get('discussions', [DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('discussions/create', [DiscussionController::class, 'create'])->name('discussions.create');
    Route::post('discussions', [DiscussionController::class, 'store'])->name('discussions.store');
    Route::get('discussions/{discussion}', [DiscussionController::class, 'show'])->name('discussions.show');
    Route::post('discussions/{discussion}/replies', [DiscussionController::class, 'reply'])->name('discussions.reply');
    Route::delete('discussions/{discussion}', [DiscussionController::class, 'destroy'])->name('discussions.destroy');

    Route::get('expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
    Route::post('expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
    Route::post('expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    Route::resource('expenses', ExpenseController::class)->except(['show']);

    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    Route::middleware('role:super_admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
