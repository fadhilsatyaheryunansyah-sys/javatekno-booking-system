<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer\SearchController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('search');
});

Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/booking/{schedule}/{vehicle}', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking/{schedule}', [BookingController::class, 'store'])->name('booking.store');
Route::get('/payment/{booking}', [BookingController::class, 'payment'])->name('booking.payment');
Route::post('/payment/{booking}/otp/request', [BookingController::class, 'requestOtp'])->name('booking.otp.request');
Route::post('/payment/{booking}/otp/verify', [BookingController::class, 'verifyOtp'])->name('booking.otp.verify');
Route::post('/payment/{booking}/pay', [BookingController::class, 'pay'])->name('booking.pay');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
