<?php

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CekProgresController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PortofolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::get('/paket', [PaketController::class, 'index'])->name('paket.index');
Route::get('/paket/{paket}', [PaketController::class, 'show'])->name('paket.show');

Route::get('/portofolio', [PortofolioController::class, 'index'])->name('portofolio.index');

Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
Route::get('/booking/terkirim', [BookingController::class, 'terkirim'])->name('booking.terkirim');

Route::get('/cek-progres', [CekProgresController::class, 'form'])->name('cek-progres.form');
Route::post('/cek-progres', [CekProgresController::class, 'cek'])
    ->middleware('throttle:5,1')
    ->name('cek-progres.cek');

require __DIR__.'/team.php';
