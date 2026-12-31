<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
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
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\SearchController;
use App\Http\Controllers\Customer\TicketController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureBookingOwner;
use Illuminate\Support\Facades\Route;

Route::controller(\App\Http\Controllers\HomeController::class)->group(function () {
    Route::get('/', 'index')->name('home');
    Route::get('/promo', 'posts')->defaults('type', 'promo')->name('promo');
    Route::get('/info', 'posts')->defaults('type', 'article')->name('info');
    Route::get('/konten/{post}', 'post')->name('post.show');
});

Route::controller(\App\Http\Controllers\RentalController::class)->prefix('rental')->name('rental.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/cek', 'lookup')->name('lookup')->middleware('throttle:10,1');
    Route::get('/pesanan/{rental}', 'show')->name('show');
    Route::post('/pesanan/{rental}/bayar', 'pay')->name('pay')->middleware('throttle:booking');
    Route::post('/pesanan/{rental}/bukti', 'proof')->name('proof')->middleware('throttle:booking');
    Route::post('/pesanan/{rental}/batal', 'cancel')->name('cancel');
    Route::get('/{vehicle}', 'create')->name('create');
    Route::post('/{vehicle}', 'store')->name('store')->middleware('throttle:booking');
});
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/armada', [CatalogController::class, 'index'])->name('catalog');
Route::get('/armada/{vehicle}', [CatalogController::class, 'show'])->name('vehicle.show');
Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '(vehicles|posts)/[A-Za-z0-9._-]+')->name('media');
Route::get('/booking/{schedule}/{vehicle}', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking/{schedule}', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:booking');
Route::middleware(EnsureBookingOwner::class)->group(function () {
    Route::get('/payment/{booking}', [BookingController::class, 'payment'])->name('booking.payment');
    Route::post('/payment/{booking}/otp/request', [BookingController::class, 'requestOtp'])->name('booking.otp.request')->middleware('throttle:otp');
    Route::post('/payment/{booking}/otp/verify', [BookingController::class, 'verifyOtp'])->name('booking.otp.verify');
    Route::post('/payment/{booking}/pay', [BookingController::class, 'pay'])->name('booking.pay');
    Route::get('/payment/{booking}/ticket', [TicketController::class, 'ticket'])->name('booking.ticket');
    Route::get('/payment/{booking}/invoice', [TicketController::class, 'invoice'])->name('booking.invoice');
    Route::post('/payment/{booking}/payments/{payment}/proof', [BookingController::class, 'uploadProof'])->name('booking.proof.upload');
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
    Route::controller(\App\Http\Controllers\Admin\PostController::class)->prefix('posts')->name('posts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'save')->name('store');
        Route::post('/{post}', 'save')->name('update');
        Route::delete('/{post}', 'destroy')->name('destroy');
    });
    Route::controller(\App\Http\Controllers\Admin\SeatLayoutController::class)->prefix('seat-layouts')->name('seat-layouts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/seats/{seat}', 'toggle')->name('toggle');
    });
    Route::controller(\App\Http\Controllers\Admin\VehicleImageController::class)->prefix('vehicles/{vehicle}/images')->name('vehicles.images.')->scopeBindings()->group(function () {
        Route::post('/', 'store')->name('store');
        Route::patch('/{image}/primary', 'primary')->name('primary');
        Route::patch('/{image}/move', 'move')->name('move');
        Route::delete('/{image}', 'destroy')->name('destroy');
    });
    Route::resource('routes', RouteController::class)->except(['show']);
    Route::controller(\App\Http\Controllers\Admin\RentalController::class)->prefix('rentals')->name('rentals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/vehicles/{vehicle}/price', 'price')->name('price');
        Route::get('/{rental}/proof', 'proof')->name('proof');
        Route::post('/{rental}/{action}', 'action')->name('action');
    });
    Route::controller(\App\Http\Controllers\Admin\DataController::class)->group(function () {
        Route::get('/customers', 'customers')->name('customers.index');
        Route::get('/pickups', 'pickups')->name('pickups.index');
        Route::post('/pickups', 'savePickup')->name('pickups.store');
        Route::post('/pickups/{point}', 'savePickup')->name('pickups.update');
        Route::delete('/pickups/{point}', 'destroyPickup')->name('pickups.destroy');
        Route::get('/templates', 'templates')->name('templates.index');
        Route::post('/templates', 'saveTemplates')->name('templates.save');
    });
    Route::post('/bookings/{booking}/accept', [\App\Http\Controllers\Admin\BookingReviewController::class, 'accept'])->name('bookings.accept');
    Route::post('/bookings/{booking}/reject', [\App\Http\Controllers\Admin\BookingReviewController::class, 'reject'])->name('bookings.reject');
    Route::resource('tariffs', TariffController::class)->except(['show']);
    Route::resource('schedules', ScheduleController::class)->except(['show']);
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('/trips/{schedule}', [TripController::class, 'update'])->name('trips.update');
    Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in.index');
    Route::post('/check-in', [CheckInController::class, 'verify'])->name('check-in.verify');
    Route::get('/check-in/history', [CheckInController::class, 'history'])->name('check-in.history');
    Route::get('/cash-payments', [CashPaymentController::class, 'index'])->name('cash-payments.index');
    Route::get('/payments/{payment}/proof', [CashPaymentController::class, 'proof'])->name('payments.proof');
    Route::post('/payments/{payment}/verify', [CashPaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/reject', [CashPaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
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
