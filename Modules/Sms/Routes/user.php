<?php

use Illuminate\Support\Facades\Route;
use Modules\Sms\Http\Controllers\User\SmsSettingsController;
use Modules\Sms\Http\Controllers\User\SmsLogController;
use Modules\Sms\Http\Controllers\User\SmsSendController;
use Modules\Sms\Http\Controllers\User\AutomationController;

Route::middleware(['platform.module:sms', 'can:sms.settings.view'])
    ->prefix('sms')
    ->name('sms.')
    ->group(function () {
        // صفحه تنظیمات
        Route::get('/settings', [SmsSettingsController::class, 'index'])
            ->name('settings.index');

        Route::put('/settings', [SmsSettingsController::class, 'update'])
            ->name('settings.update')
            ->middleware('can:sms.settings.manage');

        // گزارشات و لیست پیامک‌ها
        Route::get('/logs', [SmsLogController::class, 'index'])
            ->name('logs.index')
            ->middleware('can:sms.messages.view');

        Route::post('/logs/{message}/resend', [SmsLogController::class, 'resend'])
            ->name('logs.resend')
            ->middleware('can:sms.messages.send');


        // ارسال دستی پیامک
        Route::get('/send', [SmsSendController::class, 'create'])
            ->name('send.create')
            ->middleware('can:sms.messages.send');

        Route::post('/send', [SmsSendController::class, 'store'])
            ->name('send.store')
            ->middleware('can:sms.messages.send');
    });

// Module-owned automation list page (formerly the settings automation tab).
// Kept outside the settings permission group so the workflow registry stays
// the single source of truth for read access.
Route::middleware(['platform.module:sms'])
    ->prefix('sms')
    ->name('sms.')
    ->group(function () {
        Route::get('/automation', AutomationController::class)->name('automation.index');
    });
