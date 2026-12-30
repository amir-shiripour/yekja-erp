<?php

use Illuminate\Support\Facades\Route;
use Modules\ContractForge\App\Http\Controllers\ContractAttachmentController;
use Modules\ContractForge\App\Http\Controllers\ContractController;
use Modules\ContractForge\App\Http\Controllers\ContractTemplateController;
use Modules\ContractForge\App\Http\Controllers\ContractRuleController;
use Modules\ContractForge\App\Http\Controllers\ContractSettingController;
use Modules\ContractForge\App\Http\Controllers\AutomationController;

Route::prefix('user')->name('user.')->middleware(['web', 'auth'])->group(function () {
    Route::prefix('contracts')->name('contracts.')->group(function () {
        // Core Contracts Routes
        Route::get('/', [ContractController::class, 'index'])->name('index')->middleware('can:contractforge.view');
        Route::get('/{contract}/show', [ContractController::class, 'show'])->name('show')->middleware('can:contractforge.view');
        Route::get('/{contract}/print', [ContractController::class, 'print'])->name('print');
        Route::get('/{contract}/pdf', [ContractController::class, 'pdf'])->name('pdf');
        Route::get('/{contract}/signature-image', [ContractController::class, 'signatureImage'])->name('signature_image');
        Route::post('/{contract}/send-to-sign', [ContractController::class, 'sendToSign'])->name('send_to_sign')->middleware('can:contractforge.manage');
        Route::post('/{contract}/cancel', [ContractController::class, 'cancel'])->name('cancel')->middleware('can:contractforge.manage');
        Route::post('/{contract}/regenerate', [ContractController::class, 'regenerate'])->name('regenerate')->middleware('can:contractforge.manage');
        Route::delete('/{contract}', [ContractController::class, 'destroy'])->name('destroy')->middleware('can:contractforge.manage');
        Route::post('/generate-manual', [ContractController::class, 'generateManual'])->name('generate_manual')->middleware('can:contractforge.manage');
        Route::get('/sub-accounts/search', [ContractController::class, 'searchSubAccounts'])
            ->name('sub_accounts.search')
            ->middleware('can:contractforge.manage');
        Route::get('/users/search', [ContractController::class, 'searchUsers'])
            ->name('users.search')
            ->middleware('can:contractforge.manage');

        // Template Management Routes
        Route::patch('/templates/{template}/toggle-active', [ContractTemplateController::class, 'toggleActive'])
            ->name('templates.toggle_active')
            ->middleware('can:contractforge.manage');
        Route::resource('templates', ContractTemplateController::class)->except(['show'])->names('templates')->middleware('can:contractforge.manage');

        // Attachment Management Routes (Stamp, Logo, Text, File Exhibits)
        Route::get('/attachments/{attachment}/download', [ContractAttachmentController::class, 'download'])
            ->name('attachments.download')
            ->middleware('can:contractforge.view');
        Route::resource('attachments', ContractAttachmentController::class)
            ->except(['show'])
            ->names('attachments')
            ->middleware('can:contractforge.manage');

        // Rule Management Routes
        Route::get('/rules/search-clients', [ContractRuleController::class, 'searchClients'])->name('rules.search_clients')->middleware('can:contractforge.manage');
        Route::resource('rules', ContractRuleController::class)->except(['show'])->names('rules')->middleware('can:contractforge.manage');

        // Module-owned automation list page (formerly the settings automation tab)
        Route::get('/automation', AutomationController::class)->name('automation.index');

        // Settings Route
        Route::get('/settings', [ContractSettingController::class, 'edit'])->name('settings.edit')->middleware('can:contractforge.settings.manage');
        Route::post('/settings', [ContractSettingController::class, 'update'])->name('settings.update')->middleware('can:contractforge.settings.manage');
    });
});
