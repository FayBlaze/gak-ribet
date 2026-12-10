<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\BuildingAdmin\BuildingAdminDashboardController;
use App\Http\Controllers\BuildingAdmin\ReservationApprovalController;
use App\Http\Controllers\BuildingAdmin\RoomController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Organization\OrganizationDashboardController;
use App\Http\Controllers\Organization\OrganizationProfileController;
use App\Http\Controllers\Organization\ReservationController;
use App\Http\Controllers\PublicApplicationController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\SuperAdmin\BuildingController;
use App\Http\Controllers\SuperAdmin\OrganizationAccountController;
use App\Http\Controllers\SuperAdmin\OrganizationApplicationController;
use App\Http\Controllers\SuperAdmin\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\UserController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::name('public.')->group(function () {
    Route::get('/', [PublicCatalogController::class, 'home'])->name('home');
    Route::get('/gedung', [PublicCatalogController::class, 'buildings'])->name('buildings.index');
    Route::get('/gedung/{building:slug}', [PublicCatalogController::class, 'showBuilding'])->name('buildings.show');
    Route::get('/api/availability', [PublicCatalogController::class, 'availability'])->name('availability');

    Route::get('/registrasi-organisasi', [PublicApplicationController::class, 'create'])->name('applications.create');
    Route::post('/registrasi-organisasi', [PublicApplicationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('applications.store');
});

// Authentication Routes (No self-registration!)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Force password change on first login
    Route::get('/ganti-password-awal', [ForcePasswordChangeController::class, 'edit'])->name('password.force.edit');
    Route::put('/ganti-password-awal', [ForcePasswordChangeController::class, 'update'])->name('password.force.update');

    // Authenticated & Password-Verified Routes
    Route::middleware('password.changed')->group(function () {
        Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Super Admin
        Route::prefix('super-admin')
            ->name('super-admin.')
            ->middleware('role:super_admin')
            ->group(function () {
                Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

                Route::resource('buildings', BuildingController::class)->except(['show']);

                Route::get('applications', [OrganizationApplicationController::class, 'index'])->name('applications.index');
                Route::get('applications/{application}', [OrganizationApplicationController::class, 'show'])->name('applications.show');
                Route::post('applications/{application}/approve', [OrganizationApplicationController::class, 'approve'])->name('applications.approve');
                Route::post('applications/{application}/reject', [OrganizationApplicationController::class, 'reject'])->name('applications.reject');
                Route::get('applications/{application}/document', [OrganizationApplicationController::class, 'downloadDocument'])->name('applications.document');

                Route::get('organizations/{organization}/accounts/create', [OrganizationAccountController::class, 'create'])->name('organizations.accounts.create');
                Route::post('organizations/{organization}/accounts', [OrganizationAccountController::class, 'store'])->name('organizations.accounts.store');

                Route::get('users', [UserController::class, 'index'])->name('users.index');
                Route::get('users/create', [UserController::class, 'create'])->name('users.create');
                Route::post('users', [UserController::class, 'store'])->name('users.store');
                Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
            });

        // Building Admin Dashboard
        Route::prefix('building-admin')
            ->name('building-admin.')
            ->middleware('role:building_admin')
            ->group(function () {
                Route::get('/dashboard', [BuildingAdminDashboardController::class, 'index'])->name('dashboard');
            });

        // Shared Management Scope (Super Admin + Building Admin with Policy scoping)
        Route::prefix('manage')
            ->name('manage.')
            ->middleware('role:super_admin,building_admin')
            ->group(function () {
                Route::resource('rooms', RoomController::class)->except(['show']);

                Route::get('reservations', [ReservationApprovalController::class, 'index'])->name('reservations.index');
                Route::get('reservations/{reservation}', [ReservationApprovalController::class, 'show'])->name('reservations.show');
                Route::post('reservations/{reservation}/approve', [ReservationApprovalController::class, 'approve'])->name('reservations.approve');
                Route::post('reservations/{reservation}/reject', [ReservationApprovalController::class, 'reject'])->name('reservations.reject');
            });

        // Organization User
        Route::prefix('organization')
            ->name('organization.')
            ->middleware('role:organization_user')
            ->group(function () {
                Route::get('/dashboard', [OrganizationDashboardController::class, 'index'])->name('dashboard');
                Route::get('/profile', [OrganizationProfileController::class, 'edit'])->name('profile.edit');
                Route::put('/profile', [OrganizationProfileController::class, 'update'])->name('profile.update');

                Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
                Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
                Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
                Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
                Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
            });
    });
});