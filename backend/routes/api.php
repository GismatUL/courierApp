<?php

use Illuminate\Support\Facades\Route;

/*
 * Public API for frontend/ (prefix /api/v1). Each module adds its own endpoints in
 * app/Modules/<Name>/api.php; only cross-module routes belong here.
 */

Route::get('/', fn () => ['data' => ['name' => config('app.name'), 'version' => 'v1']])->name('api.index');
