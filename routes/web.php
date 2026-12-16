<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Company\AuditLogController as CompanyAuditLogController;
use App\Http\Controllers\Company\BookingController;
use App\Http\Controllers\Company\CalendarController;
use App\Http\Controllers\Company\ClosureController;
use App\Http\Controllers\Company\InvitationController;
use App\Http\Controllers\Company\MemberController;
use App\Http\Controllers\Company\ResourceController;
use App\Http\Controllers\Company\ResourcePhotoController;
use App\Http\Controllers\Company\ResourceTypeController;
use App\Http\Controllers\Company\RoleController;
use App\Http\Controllers\Company\ServiceController;
use App\Http\Controllers\Company\TimeslotController;
use App\Http\Controllers\Company\WorkingHoursController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\CompanyController as PlatformCompanyController;
use App\Http\Controllers\Platform\CompanyMemberController as PlatformCompanyMemberController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\ModuleController as PlatformModuleController;
use App\Http\Controllers\Platform\PlanController as PlatformPlanController;
use App\Http\Controllers\Platform\UserController as PlatformUserController;
use App\Http\Controllers\Site\BookingFlowController;
use App\Http\Controllers\Site\CompanyPageController;
use App\Http\Controllers\Site\ManageBookingController;
use App\Http\Controllers\Site\MyBookingsController;
use App\Http\Controllers\SwitchCompanyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Izbira jezika vmesnika (tudi za goste)
Route::post('locale', LocaleController::class)->name('locale.update');

// Prijava in registracija z enotnim računom (Google, Facebook); prijavljen uporabnik z njo poveže račun
Route::middleware('throttle:20,1')->where(['provider' => 'google|facebook'])->group(function () {
    Route::get('auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])->name('social.redirect');
    Route::get('auth/{provider}/callback', [SocialLoginController::class, 'callback'])->name('social.callback');
});

// Konec prevzema pogleda (prijavljen je prevzeti uporabnik, zato ne pod platformo)
Route::post('impersonation/leave', [ImpersonationController::class, 'stop'])->middleware('auth')->name('impersonation.leave');

// Vabilo v podjetje: stran je javna, sprejem zahteva prijavo s potrjenim e-naslovom vabila
Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}/accept', [AcceptInvitationController::class, 'accept'])
    ->middleware(['auth', 'verified'])->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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

        // Ponudba: tipi rezervacij, viri, storitve, termini in delovni čas
        Route::get('offer', [ResourceTypeController::class, 'index'])->can('services.view')->name('resource-types.index');
        Route::get('offer/create', [ResourceTypeController::class, 'create'])->can('services.create')->name('resource-types.create');
        Route::post('offer', [ResourceTypeController::class, 'store'])->can('services.create')->name('resource-types.store');
        Route::get('offer/{resourceType}', [ResourceTypeController::class, 'edit'])->can('services.view')->name('resource-types.edit');
        Route::put('offer/{resourceType}', [ResourceTypeController::class, 'update'])->can('services.edit')->name('resource-types.update');
        Route::delete('offer/{resourceType}', [ResourceTypeController::class, 'destroy'])->can('services.delete')->name('resource-types.destroy');

        Route::post('offer/{resourceType}/resources', [ResourceController::class, 'store'])->can('services.edit')->name('resources.store');
        Route::put('resources/{resource}', [ResourceController::class, 'update'])->can('services.edit')->name('resources.update');
        Route::delete('resources/{resource}', [ResourceController::class, 'destroy'])->can('services.edit')->name('resources.destroy');
        Route::post('resources/{resource}/photos', [ResourcePhotoController::class, 'store'])->can('services.edit')->name('resource-photos.store');
        Route::put('resources/{resource}/photos/order', [ResourcePhotoController::class, 'reorder'])->can('services.edit')->name('resource-photos.reorder');
        Route::delete('resource-photos/{photo}', [ResourcePhotoController::class, 'destroy'])->can('services.edit')->name('resource-photos.destroy');

        Route::post('offer/{resourceType}/services', [ServiceController::class, 'store'])->can('services.edit')->name('services.store');
        Route::put('services/{service}', [ServiceController::class, 'update'])->can('services.edit')->name('services.update');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->can('services.edit')->name('services.destroy');

        Route::post('offer/{resourceType}/timeslots', [TimeslotController::class, 'store'])->can('services.edit')->name('timeslots.store');
        Route::put('timeslots/{timeslot}', [TimeslotController::class, 'update'])->can('services.edit')->name('timeslots.update');
        Route::delete('timeslots/{timeslot}', [TimeslotController::class, 'destroy'])->can('services.edit')->name('timeslots.destroy');

        Route::put('offer/{resourceType}/working-hours', [WorkingHoursController::class, 'update'])->can('schedule.edit')->name('working-hours.update');

        // Rezervacije (osebje)
        Route::get('bookings', [BookingController::class, 'index'])->can('bookings.view')->name('bookings.index');
        Route::get('bookings/calendar', [CalendarController::class, 'index'])->can('bookings.view')->name('bookings.calendar');
        Route::get('bookings/create', [BookingController::class, 'create'])->can('bookings.create')->name('bookings.create');
        Route::get('bookings/availability/{resourceType}', [BookingController::class, 'availability'])->can('bookings.create')->name('bookings.availability');
        Route::post('bookings', [BookingController::class, 'store'])->can('bookings.create')->name('bookings.store');
        Route::get('bookings/{booking}', [BookingController::class, 'show'])->can('bookings.view')->name('bookings.show');
        Route::patch('bookings/{booking}', [BookingController::class, 'update'])->can('bookings.edit')->name('bookings.update');
        Route::post('bookings/{booking}/status', [BookingController::class, 'status'])->can('bookings.edit')->name('bookings.status');

        // Urnik: zaprtja in odsotnosti
        Route::get('schedule', [ClosureController::class, 'index'])->can('schedule.view')->name('schedule.index');
        Route::get('closures/affected', [ClosureController::class, 'affected'])->can('schedule.edit')->name('closures.affected');
        Route::post('closures', [ClosureController::class, 'store'])->can('schedule.edit')->name('closures.store');
        Route::delete('closures/{closure}', [ClosureController::class, 'destroy'])->can('schedule.edit')->name('closures.destroy');

        Route::get('audit', [CompanyAuditLogController::class, 'index'])->can('audit.view')->name('audit.index');
    });
});

// Administracija platforme (samo superadmin)
Route::middleware(['auth', 'verified', 'superadmin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', PlatformDashboardController::class)->name('dashboard');
    Route::get('companies', [PlatformCompanyController::class, 'index'])->name('companies.index');
    Route::post('companies', [PlatformCompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [PlatformCompanyController::class, 'edit'])->name('companies.edit');
    Route::put('companies/{company}', [PlatformCompanyController::class, 'update'])->name('companies.update');
    Route::put('companies/{company}/modules', [PlatformCompanyController::class, 'updateModules'])->name('companies.modules.update');
    Route::patch('companies/{company}/members/{member}', [PlatformCompanyMemberController::class, 'update'])->name('companies.members.update');
    Route::delete('companies/{company}/members/{member}', [PlatformCompanyMemberController::class, 'destroy'])->name('companies.members.destroy');
    Route::post('companies/{company}/invitations', [PlatformCompanyMemberController::class, 'invite'])->name('companies.invitations.store');
    Route::post('companies/{company}/invitations/{invitation}/resend', [PlatformCompanyMemberController::class, 'resendInvitation'])->name('companies.invitations.resend');
    Route::delete('companies/{company}/invitations/{invitation}', [PlatformCompanyMemberController::class, 'cancelInvitation'])->name('companies.invitations.destroy');

    Route::get('users', [PlatformUserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}', [PlatformUserController::class, 'update'])->name('users.update');
    Route::get('companies/{company}/impersonation-targets', [ImpersonationController::class, 'targets'])->name('companies.impersonation-targets');
    Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');

    Route::get('plans', [PlatformPlanController::class, 'index'])->name('plans.index');
    Route::get('plans/create', [PlatformPlanController::class, 'create'])->name('plans.create');
    Route::post('plans', [PlatformPlanController::class, 'store'])->name('plans.store');
    Route::get('plans/{plan}', [PlatformPlanController::class, 'edit'])->name('plans.edit');
    Route::put('plans/{plan}', [PlatformPlanController::class, 'update'])->name('plans.update');
    Route::delete('plans/{plan}', [PlatformPlanController::class, 'destroy'])->name('plans.destroy');

    Route::get('modules', [PlatformModuleController::class, 'index'])->name('modules.index');
    Route::get('audit', [PlatformAuditLogController::class, 'index'])->name('audit.index');
});

require __DIR__.'/settings.php';

// ── Javne strani podjetij ──
// Ogled in odpoved rezervacije: prijavljena stranka ali gost s skrivnim žetonom v povezavi
Route::get('booking/{reference}', [ManageBookingController::class, 'show'])->name('bookings.manage');
Route::post('booking/{reference}/cancel', [ManageBookingController::class, 'cancel'])
    ->middleware('throttle:20,1')->name('bookings.cancel');

Route::get('my-bookings', [MyBookingsController::class, 'index'])->middleware('auth')->name('my-bookings');

// Stran podjetja na poti /{slug}; mora biti zadnja, da ne prekrije poti aplikacije
// (slug podjetja ne sme sovpadati s prvim delom katere koli poti – CompanySlug)
Route::where(['company' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'type' => '[a-z0-9]+(?:-[a-z0-9]+)*'])->group(function () {
    Route::get('{company:slug}', [CompanyPageController::class, 'show'])->name('site.company');
    Route::get('{company:slug}/{type}', [BookingFlowController::class, 'show'])->name('site.book');
    Route::get('{company:slug}/{type}/availability', [BookingFlowController::class, 'availability'])
        ->middleware('throttle:120,1')->name('site.availability');
    Route::post('{company:slug}/{type}', [BookingFlowController::class, 'store'])
        ->middleware('throttle:20,1')->name('site.store');
});
