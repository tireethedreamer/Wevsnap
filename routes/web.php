<?php

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CekProgresController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PortofolioController;
use App\Http\Controllers\TeamAuthController;
use App\Http\Controllers\TeamBookingController;
use Illuminate\Support\Facades\Route;

Route::get('/tim/login', [TeamAuthController::class, 'create'])
    ->middleware('guest')
    ->name('tim.login');
Route::post('/tim/login', [TeamAuthController::class, 'store'])
    ->middleware(['guest', 'throttle:team-login'])
    ->name('tim.login.store');
Route::post('/tim/logout', [TeamAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('tim.logout');
Route::get('/tim/dashboard', [TeamAuthController::class, 'dashboard'])
    ->middleware('auth')
    ->name('tim.dashboard');
Route::middleware('auth')->prefix('tim/bookings')->name('tim.bookings.')->group(function (): void {
    Route::get('/', [TeamBookingController::class, 'index'])->name('index');
    Route::get('/{booking}', [TeamBookingController::class, 'show'])->name('show');
});

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::get('/paket', [PaketController::class, 'index'])->name('paket.index');
Route::get('/paket/{paket}', [PaketController::class, 'show'])->name('paket.show');

Route::get('/portofolio', [PortofolioController::class, 'index'])->name('portofolio.index');

Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::get('/booking/terkirim', [BookingController::class, 'terkirim'])->name('booking.terkirim');

Route::get('/cek-progres', [CekProgresController::class, 'form'])->name('cek-progres.form');
Route::post('/cek-progres', [CekProgresController::class, 'cek'])->name('cek-progres.cek');
