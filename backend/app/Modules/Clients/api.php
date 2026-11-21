<?php

use App\Modules\Clients\Http\Controllers\AddressController;
use App\Modules\Clients\Http\Controllers\AuthController;
use App\Modules\Clients\Http\Controllers\MeController;
use App\Modules\Clients\Http\Middleware\ValidateClientSession;
use Illuminate\Support\Facades\Route;

// Website accounts. Loaded by ClientsServiceProvider under /api/v1, name "api.", "api" middleware.

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:client-auth')->name('login');
    Route::post('/otp', [AuthController::class, 'sendCode'])->middleware('throttle:client-otp')->name('otp.send');
    Route::post('/otp/verify', [AuthController::class, 'verifyCode'])->middleware('throttle:client-auth')->name('otp.verify');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth:sanctum', ValidateClientSession::class])->group(function () {
    Route::get('/me', [MeController::class, 'show'])->name('me.show');
    Route::patch('/me', [MeController::class, 'update'])->name('me.update');
    Route::put('/me/password', [MeController::class, 'password'])->middleware('throttle:client-auth')->name('me.password');
    Route::put('/me/notifications', [MeController::class, 'notifications'])->name('me.notifications');

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
});
