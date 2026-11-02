<?php

use App\Http\Controllers\Api\PublicBookingApiController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerHubController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestAccessController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceCustomerController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Public booking surfaces (guest-first, no account required)
|--------------------------------------------------------------------------
*/
Route::get('/b/{workspace:slug}', [PublicBookingController::class, 'showBusiness'])->name('public.business');
Route::get('/b/{workspace:slug}/s/{service:slug}', [PublicBookingController::class, 'showService'])->name('public.service');
Route::get('/b/{workspace:slug}/s/{service:slug}/availability', [PublicBookingController::class, 'availability'])
    ->middleware('throttle:60,1')
    ->name('public.availability');
Route::post('/b/{workspace:slug}/s/{service:slug}/requests', [PublicBookingController::class, 'store'])
    ->middleware('throttle:public-booking')
    ->name('public.requests.store');

Route::get('/access/{token}', [GuestAccessController::class, 'show'])->name('access.show');
Route::post('/access/{token}/quotations/{quotation}/accept', [GuestAccessController::class, 'acceptQuotation'])
    ->middleware('throttle:20,1')
    ->name('access.quotations.accept');
Route::post('/access/{token}/quotations/{quotation}/decline', [GuestAccessController::class, 'declineQuotation'])
    ->middleware('throttle:20,1')
    ->name('access.quotations.decline');

/*
|--------------------------------------------------------------------------
| Customer account and Customer Hub (optional, free, separate guard)
|--------------------------------------------------------------------------
*/
Route::middleware('guest:customer')->group(function () {
    Route::get('/customer/login', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
    Route::post('/customer/login', [CustomerAuthController::class, 'login'])->name('customer.login.store');
    Route::get('/customer/register', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
    Route::post('/customer/register', [CustomerAuthController::class, 'register'])->name('customer.register.store');
});

Route::post('/customer/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth:customer')
    ->name('customer.logout');

Route::get('/customer/verify-email/{id}/{hash}', [CustomerAuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('customer.verification.verify');

Route::get('/customer/verify', [CustomerAuthController::class, 'verificationNotice'])
    ->middleware('auth:customer')
    ->name('customer.verification.notice');

Route::post('/customer/email/verification-notification', [CustomerAuthController::class, 'resendVerification'])
    ->middleware(['auth:customer', 'throttle:6,1'])
    ->name('customer.verification.send');

Route::middleware(['auth:customer', 'customer.verified'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/hub', [CustomerHubController::class, 'index'])->name('hub.index');
    Route::get('/hub/bookings/{booking}', [CustomerHubController::class, 'show'])->name('hub.show');
    Route::post('/hub/claim', [CustomerHubController::class, 'claim'])->name('hub.claim');
});

/*
|--------------------------------------------------------------------------
| Platform workspace owner surfaces
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');
    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::get('/workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');

    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
});

Route::middleware(['auth', 'verified', 'workspace'])
    ->prefix('w/{workspace:slug}')
    ->name('workspace.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
        Route::patch('/settings', [WorkspaceController::class, 'update'])->name('settings.update');
        Route::get('/settings/subscription', [WorkspaceController::class, 'subscription'])->name('subscription');
        Route::post('/settings/subscription', [WorkspaceController::class, 'changeSubscription'])->name('subscription.update');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team/invitations', [InvitationController::class, 'store'])->name('team.invitations.store');
        Route::delete('/team/invitations/{invitation}', [InvitationController::class, 'revoke'])->name('team.invitations.revoke');
        Route::patch('/team/members/{membership}', [TeamController::class, 'updateRole'])->name('team.members.update');
        Route::delete('/team/members/{membership}', [TeamController::class, 'destroy'])->name('team.members.destroy');

        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::patch('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::post('/services/{service}/publish', [ServiceController::class, 'publish'])->name('services.publish');
        Route::post('/services/{service}/unpublish', [ServiceController::class, 'unpublish'])->name('services.unpublish');
        Route::post('/services/{service}/archive', [ServiceController::class, 'archive'])->name('services.archive');

        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->name('inquiries.show');
        Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
        Route::post('/inquiries/{inquiry}/quotations', [QuotationController::class, 'store'])->name('inquiries.quotations.store');

        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::patch('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::post('/quotations/{quotation}/send', [QuotationController::class, 'send'])->name('quotations.send');

        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
        Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');

        Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
        Route::patch('/jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
        Route::post('/jobs/{job}/status', [JobController::class, 'updateStatus'])->name('jobs.status');
        Route::post('/jobs/{job}/assignments', [JobController::class, 'assign'])->name('jobs.assignments.store');
        Route::delete('/jobs/{job}/assignments/{assignment}', [JobController::class, 'unassign'])->name('jobs.assignments.destroy');
        Route::post('/jobs/{job}/tasks', [JobController::class, 'storeTask'])->name('jobs.tasks.store');
        Route::patch('/jobs/{job}/tasks/{task}', [JobController::class, 'updateTask'])->name('jobs.tasks.update');
        Route::delete('/jobs/{job}/tasks/{task}', [JobController::class, 'destroyTask'])->name('jobs.tasks.destroy');
        Route::post('/jobs/{job}/delivery-links', [JobController::class, 'storeDeliveryLink'])->name('jobs.links.store');
        Route::delete('/jobs/{job}/delivery-links/{link}', [JobController::class, 'destroyDeliveryLink'])->name('jobs.links.destroy');

        Route::get('/customers', [WorkspaceCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [WorkspaceCustomerController::class, 'show'])->name('customers.show');
        Route::patch('/customers/{customer}', [WorkspaceCustomerController::class, 'update'])->name('customers.update');

        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');
        Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
        Route::post('/invoices/{invoice}/schedules', [InvoiceController::class, 'storeSchedule'])->name('invoices.schedules.store');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');
        Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

/*
|--------------------------------------------------------------------------
| Public JSON API (same domain services as Inertia forms)
|--------------------------------------------------------------------------
*/
Route::prefix('api/v1/public')->name('api.public.')->group(function () {
    Route::get('/{workspace:slug}/services/{service:slug}/availability', [PublicBookingApiController::class, 'availability'])
        ->middleware('throttle:60,1')
        ->name('availability');
    Route::post('/{workspace:slug}/services/{service:slug}/requests', [PublicBookingApiController::class, 'store'])
        ->middleware('throttle:public-booking')
        ->name('requests.store');
    Route::get('/access/{token}', [PublicBookingApiController::class, 'access'])
        ->middleware('throttle:60,1')
        ->name('access');
});

require __DIR__.'/settings.php';
