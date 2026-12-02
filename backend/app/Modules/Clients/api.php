<?php

use App\Modules\Clients\Http\Controllers\AddressController;
use App\Modules\Clients\Http\Controllers\ApiKeyController;
use App\Modules\Clients\Http\Controllers\AuthController;
use App\Modules\Clients\Http\Controllers\MeController;
use App\Modules\Clients\Http\Controllers\TeamController;
use App\Modules\Clients\Http\Controllers\WalletController;
use App\Modules\Clients\Http\Middleware\SessionOnly;
use App\Modules\Clients\Http\Middleware\ValidateClientSession;
use Illuminate\Support\Facades\Route;

// Website accounts. Loaded by ClientsServiceProvider under /api/v1, name "api.", "api" middleware.

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:client-auth')->name('login');
    Route::post('/otp', [AuthController::class, 'sendCode'])->middleware('throttle:client-otp')->name('otp.send');
    Route::post('/otp/verify', [AuthController::class, 'verifyCode'])->middleware('throttle:client-auth')->name('otp.verify');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// The account itself: website session only (business API keys get 403 here).
Route::middleware(['auth:sanctum', ValidateClientSession::class, SessionOnly::class])->group(function () {
    Route::get('/me', [MeController::class, 'show'])->name('me.show');
    Route::patch('/me', [MeController::class, 'update'])->name('me.update');
    Route::put('/me/password', [MeController::class, 'password'])->middleware('throttle:client-auth')->name('me.password');
    Route::put('/me/notifications', [MeController::class, 'notifications'])->name('me.notifications');

    Route::middleware('client.can:addresses')->group(function () {
        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
    });

    Route::middleware('client.can:team')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->middleware('throttle:client-otp')->name('team.store');
        Route::patch('/team/{member}', [TeamController::class, 'update'])->whereNumber('member')->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->whereNumber('member')->name('team.destroy');
    });

    Route::get('/wallet', [WalletController::class, 'show'])->middleware('client.can:wallet.read')->name('wallet.show');
    Route::post('/wallet/top-up', [WalletController::class, 'topUp'])->middleware(['client.can:wallet.write', 'throttle:client-orders'])->name('wallet.top-up');
    Route::get('/payments/{uuid}', [WalletController::class, 'payment'])->whereUuid('uuid')->name('payments.show');
    Route::post('/payments/{uuid}/test-result', [WalletController::class, 'testResult'])->whereUuid('uuid')->middleware('throttle:client-orders')->name('payments.test-result');

    Route::middleware('client.can:api_keys')->group(function () {
        Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
        Route::delete('/api-keys/{key}', [ApiKeyController::class, 'destroy'])->whereNumber('key')->name('api-keys.destroy');
    });
});
