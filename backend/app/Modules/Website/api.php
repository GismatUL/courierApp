<?php

use App\Modules\Website\Http\Controllers\ContentController;
use App\Modules\Website\Http\Controllers\InquiryController;
use Illuminate\Support\Facades\Route;

// Public website endpoints. Loaded by WebsiteServiceProvider under /api/v1, name "api.", "api" middleware.

Route::get('/cities', [ContentController::class, 'cities'])->name('cities.index');
Route::get('/faq', [ContentController::class, 'faq'])->name('faq.index');

Route::middleware('throttle:website-forms')->group(function () {
    Route::post('/business-leads', [InquiryController::class, 'storeBusinessLead'])->name('business-leads.store');
    Route::post('/courier-applications', [InquiryController::class, 'storeCourierApplication'])->name('courier-applications.store');
});

// The applicant's SMS code; same per-address limits as the website sign-in codes.
Route::post('/courier-applications/resend', [InquiryController::class, 'resendCourierCode'])->middleware('throttle:client-otp')->name('courier-applications.resend');
Route::post('/courier-applications/verify', [InquiryController::class, 'verifyCourierPhone'])->middleware('throttle:client-auth')->name('courier-applications.verify');
