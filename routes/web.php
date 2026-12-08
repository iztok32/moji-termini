<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\Company\InvitationController;
use App\Http\Controllers\Company\MemberController;
use App\Http\Controllers\Company\RoleController;
use App\Http\Controllers\SwitchCompanyController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Vabilo v podjetje: stran je javna, sprejem zahteva prijavo s potrjenim e-naslovom vabila
Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}/accept', [AcceptInvitationController::class, 'accept'])
    ->middleware(['auth', 'verified'])->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::post('companies/{company}/switch', SwitchCompanyController::class)->name('companies.switch');

    // Poti podjetja: vsaka mora imeti ->can('<modul>.<akcija>') (preveri RouteAuthorizationTest).
    // Modeli podjetja se razrešijo z globalnim scope-om, zato je zapis iz drugega podjetja 404.
    Route::middleware('company')->prefix('company')->name('company.')->group(function () {
        Route::get('members', [MemberController::class, 'index'])->can('members.view')->name('members.index');
        Route::patch('members/{member}', [MemberController::class, 'update'])->can('members.edit')->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])->can('members.remove')->name('members.destroy');

        Route::post('invitations', [InvitationController::class, 'store'])->can('members.invite')->name('invitations.store');
        Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->can('members.invite')->name('invitations.resend');
        Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->can('members.invite')->name('invitations.destroy');

        Route::get('roles', [RoleController::class, 'index'])->can('roles.view')->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->can('roles.manage')->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->can('roles.manage')->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->can('roles.manage')->name('roles.destroy');
    });
});

require __DIR__.'/settings.php';
