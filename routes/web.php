<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\Company\AuditLogController as CompanyAuditLogController;
use App\Http\Controllers\Company\InvitationController;
use App\Http\Controllers\Company\MemberController;
use App\Http\Controllers\Company\RoleController;
use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\CompanyController as PlatformCompanyController;
use App\Http\Controllers\Platform\ModuleController as PlatformModuleController;
use App\Http\Controllers\Platform\UserController as PlatformUserController;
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

        Route::get('audit', [CompanyAuditLogController::class, 'index'])->can('audit.view')->name('audit.index');
    });
});

// Administracija platforme (samo superadmin)
Route::middleware(['auth', 'verified', 'superadmin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('companies', [PlatformCompanyController::class, 'index'])->name('companies.index');
    Route::post('companies', [PlatformCompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [PlatformCompanyController::class, 'edit'])->name('companies.edit');
    Route::put('companies/{company}', [PlatformCompanyController::class, 'update'])->name('companies.update');
    Route::put('companies/{company}/modules', [PlatformCompanyController::class, 'updateModules'])->name('companies.modules.update');

    Route::get('users', [PlatformUserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}', [PlatformUserController::class, 'update'])->name('users.update');

    Route::get('modules', [PlatformModuleController::class, 'index'])->name('modules.index');
    Route::get('audit', [PlatformAuditLogController::class, 'index'])->name('audit.index');
});

require __DIR__.'/settings.php';
