<?php

use Illuminate\Support\Facades\Route;
use Kassakit\BillingPortal\Http\Controllers\PortalController;

Route::group([
    'prefix' => config('kassa.path', 'billing'),
    'middleware' => config('kassa.middleware', ['web', 'auth']),
    'as' => 'kassa.',
], function () {
    Route::get('/', [PortalController::class, 'show'])->name('show');
    Route::post('/subscribe', [PortalController::class, 'subscribe'])->name('subscribe');
    Route::get('/success', [PortalController::class, 'success'])->name('success');
});
