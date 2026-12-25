<?php

use Illuminate\Support\Facades\Route;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

// Without the "web" group: no session, and a test send has no CSRF token
Route::prefix((string) config('letterpress-dev.path'))->group(static function (): void {
    $email = '[A-Za-z0-9_.-]+';

    Route::get('/', [EmailPreviewController::class, 'index'])->name(EmailPreviewController::ROUTE_INDEX);
    Route::get('/assets/{file}', [EmailPreviewController::class, 'asset'])->where('file', '[a-z]+\.min\.js')->name(EmailPreviewController::ROUTE_ASSET);
    Route::get('/{email}', [EmailPreviewController::class, 'email'])->where('email', $email)->name(EmailPreviewController::ROUTE_EMAIL);
    Route::get('/{email}/html', [EmailPreviewController::class, 'html'])->where('email', $email)->name(EmailPreviewController::ROUTE_HTML);
    Route::get('/{email}/text', [EmailPreviewController::class, 'text'])->where('email', $email)->name(EmailPreviewController::ROUTE_TEXT);
    Route::get('/{email}/status', [EmailPreviewController::class, 'status'])->where('email', $email)->name(EmailPreviewController::ROUTE_STATUS);
    Route::post('/{email}/send', [EmailPreviewController::class, 'send'])->where('email', $email)->name(EmailPreviewController::ROUTE_SEND);
});
