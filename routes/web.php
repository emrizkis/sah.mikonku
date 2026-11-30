<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuestController as AdminGuestController;
use App\Http\Controllers\Admin\InvitationController as AdminInvitationController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\RsvpController as AdminRsvpController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Public\InvitationController as PublicInvitationController;
use App\Http\Controllers\Public\RsvpController as PublicRsvpController;
use App\Services\InvitationUrlBuilder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Wedding Invitation Domain (e.g. sah.mikonku.com / sah.mikonku.localhost)
|--------------------------------------------------------------------------
*/
Route::domain((string) config('wedding.domains.invitation'))
    ->name('invitation.')
    ->group(function (): void {
        Route::get('/', [PublicInvitationController::class, 'showPrimary'])->name('primary');

        Route::get('/media/{path}', MediaController::class)
            ->where('path', '.*')
            ->name('media.show');

        Route::get('/{slug}/rsvps', [PublicRsvpController::class, 'index'])
            ->where('slug', '[a-z0-9-]+')
            ->middleware('throttle:rsvp-read')
            ->name('rsvps.index');

        Route::post('/{slug}/rsvps', [PublicRsvpController::class, 'store'])
            ->where('slug', '[a-z0-9-]+')
            ->middleware('throttle:rsvp-submit')
            ->name('rsvps.store');

        Route::get('/{slug}', [PublicInvitationController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('show');
    });

/*
|--------------------------------------------------------------------------
| Admin Panel Domain (e.g. mikonku.com / mikonku.localhost)
|--------------------------------------------------------------------------
*/
Route::domain((string) config('wedding.domains.admin'))
    ->name('admin.')
    ->group(function (): void {
        Route::get('/media/{path}', MediaController::class)
            ->where('path', '.*')
            ->name('media.show');

        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:admin-login')
            ->name('login.submit');

        Route::middleware(['auth', 'admin'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            Route::get('/', DashboardController::class)->name('dashboard');

            Route::resource('invitations', AdminInvitationController::class)->except(['show']);
            Route::patch('/invitations/{invitation}/primary', [AdminInvitationController::class, 'setPrimary'])
                ->name('invitations.primary');

            Route::get('/invitations/{invitation}/rsvps', [AdminRsvpController::class, 'index'])
                ->name('invitations.rsvps.index');
            Route::get('/invitations/{invitation}/rsvps/export', [AdminRsvpController::class, 'export'])
                ->name('invitations.rsvps.export');
            Route::patch('/invitations/{invitation}/rsvps/{rsvp}/toggle', [AdminRsvpController::class, 'toggleVisibility'])
                ->name('invitations.rsvps.toggle');
            Route::delete('/invitations/{invitation}/rsvps/{rsvp}', [AdminRsvpController::class, 'destroy'])
                ->name('invitations.rsvps.destroy');

            Route::get('/invitations/{invitation}/guests', [AdminGuestController::class, 'index'])
                ->name('invitations.guests.index');
            Route::post('/invitations/{invitation}/guests', [AdminGuestController::class, 'store'])
                ->name('invitations.guests.store');
            Route::post('/invitations/{invitation}/guests/bulk', [AdminGuestController::class, 'bulkImport'])
                ->name('invitations.guests.bulk');
            Route::patch('/invitations/{invitation}/guests/{guest}/toggle', [AdminGuestController::class, 'toggleSent'])
                ->name('invitations.guests.toggle');
            Route::delete('/invitations/{invitation}/guests/{guest}', [AdminGuestController::class, 'destroy'])
                ->name('invitations.guests.destroy');

            // Role Generator & Permission Management
            Route::middleware('permission:'.Permission::ManageRoles->value)->group(function (): void {
                Route::resource('roles', AdminRoleController::class)->except(['show']);
            });

            // Admin / Staff Account Management
            Route::middleware('permission:'.Permission::ManageUsers->value)->group(function (): void {
                Route::resource('users', AdminUserController::class)->except(['show']);
            });
        });
    });

/*
|--------------------------------------------------------------------------
| Local Dev Convenience Redirect (localhost / 127.0.0.1 -> Admin Domain)
|--------------------------------------------------------------------------
*/
if (app()->environment('local')) {
    foreach (['localhost', '127.0.0.1'] as $devHost) {
        Route::domain($devHost)->get('/', function (InvitationUrlBuilder $urls) {
            return redirect()->away($urls->adminBaseUrl());
        });
    }
}
