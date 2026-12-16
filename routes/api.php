<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingFlowController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\CompanySwitchController;
use App\Http\Controllers\Api\V1\MyBookingsController;
use App\Http\Controllers\Api\V1\StaffController;
use Illuminate\Support\Facades\Route;

// API za mobilno aplikacijo (expo-project). Prijava z žetonom Sanctum v glavi Authorization: Bearer.
// Vse poti imajo vsaj tri dele (api/v1/…), da jih ne prekrije stran podjetja /{podjetje}/{ponudba}.
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('auth/register', [AuthController::class, 'register'])->name('auth.register');
    });

    // Javno: imenik podjetij, ponudba in razpoložljivost
    Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('companies/{company:slug}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('companies/{company:slug}/offers/{type}', [BookingFlowController::class, 'show'])->name('offers.show');
    Route::get('companies/{company:slug}/offers/{type}/availability', [BookingFlowController::class, 'availability'])
        ->middleware('throttle:120,1')->name('offers.availability');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/email/verification-notification', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')->name('auth.verification.send');

        Route::post('companies/{company:slug}/offers/{type}/bookings', [BookingFlowController::class, 'store'])
            ->middleware('throttle:20,1')->name('offers.book');

        Route::get('my/bookings', [MyBookingsController::class, 'index'])->name('my.bookings.index');
        Route::get('my/bookings/{reference}', [MyBookingsController::class, 'show'])->name('my.bookings.show');
        Route::post('my/bookings/{reference}/cancel', [MyBookingsController::class, 'cancel'])
            ->middleware('throttle:20,1')->name('my.bookings.cancel');

        // Osebje: aktivno podjetje in njegove rezervacije (enake pravice kot na spletu)
        Route::middleware('verified')->group(function () {
            Route::post('my/companies/{company}/switch', CompanySwitchController::class)->name('my.companies.switch');

            Route::middleware('company')->prefix('company')->name('company.')->group(function () {
                Route::get('bookings', [StaffController::class, 'index'])->can('bookings.view')->name('bookings.index');
                Route::get('bookings/{booking}', [StaffController::class, 'show'])->can('bookings.view')->name('bookings.show');
                Route::post('bookings/{booking}/status', [StaffController::class, 'status'])->can('bookings.edit')->name('bookings.status');
            });
        });
    });
});
