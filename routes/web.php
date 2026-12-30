<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CashPaymentController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\TariffController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\TripController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingLookupController;
use App\Http\Controllers\Customer\SearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureBookingOwner;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('search');
});

Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/booking/{schedule}/{vehicle}', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking/{schedule}', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:booking');
Route::middleware(EnsureBookingOwner::class)->group(function () {
    Route::get('/payment/{booking}', [BookingController::class, 'payment'])->name('booking.payment');
    Route::post('/payment/{booking}/otp/request', [BookingController::class, 'requestOtp'])->name('booking.otp.request')->middleware('throttle:otp');
    Route::post('/payment/{booking}/otp/verify', [BookingController::class, 'verifyOtp'])->name('booking.otp.verify');
    Route::post('/payment/{booking}/pay', [BookingController::class, 'pay'])->name('booking.pay');
    Route::post('/payment/{booking}/settle', [BookingController::class, 'settle'])->name('booking.settle');
    Route::post('/payment/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel.own');
});
Route::get('/cek-booking', [BookingLookupController::class, 'show'])->name('booking.lookup');
Route::post('/cek-booking', [BookingLookupController::class, 'find'])->name('booking.lookup.find')->middleware('throttle:10,1');
Route::post('/booking/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel')->middleware('signed');
Route::post('/payment/{booking}/confirm-cash', [BookingController::class, 'confirmCash'])
    ->middleware(['auth', 'super.admin'])
    ->name('booking.confirm-cash');
Route::post('/webhooks/payment', [BookingController::class, 'paymentWebhook'])->name('payment.webhook')->middleware('throttle:payment-webhook');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'super.admin'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'super.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('vehicles', VehicleController::class)->except(['show']);
    Route::resource('routes', RouteController::class)->except(['show']);
    Route::resource('tariffs', TariffController::class)->except(['show']);
    Route::resource('schedules', ScheduleController::class)->except(['show']);
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('/trips/{schedule}', [TripController::class, 'update'])->name('trips.update');
    Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in.index');
    Route::post('/check-in', [CheckInController::class, 'verify'])->name('check-in.verify');
    Route::get('/cash-payments', [CashPaymentController::class, 'index'])->name('cash-payments.index');
    Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
    Route::post('/bookings/{booking}/refunds', [RefundController::class, 'store'])->name('refunds.store');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'create'])->name('backups.create');
    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/retry', [NotificationController::class, 'retry'])->name('notifications.retry');
});

require __DIR__.'/auth.php';
