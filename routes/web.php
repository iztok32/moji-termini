<?php

use App\Http\Controllers\SwitchCompanyController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::post('companies/{company}/switch', SwitchCompanyController::class)->name('companies.switch');

    // Poti podjetja: vsaka mora imeti ->can('<modul>.<akcija>') ali politiko (preveri RouteAuthorizationTest)
    Route::middleware('company')->prefix('company')->name('company.')->group(function () {
        //
    });
});

require __DIR__.'/settings.php';
