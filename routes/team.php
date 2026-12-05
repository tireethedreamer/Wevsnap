<?php

use App\Http\Controllers\Team\AuthController;
use App\Http\Controllers\Team\BookingController;
use App\Http\Controllers\Team\ClientController;
use App\Http\Controllers\Team\CrewController;
use App\Http\Controllers\Team\PortalController;
use App\Http\Controllers\Team\ProjectController;
use App\Http\Controllers\Team\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/tim/login', [AuthController::class, 'create'])->name('login');
    Route::post('/tim/login', [AuthController::class, 'store'])->middleware('throttle:20,1')->name('tim.login.store');
});
Route::prefix('tim')->name('tim.')->middleware(['auth', 'team.role'])->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::middleware('team.role:owner,admin')->group(function () {
        Route::get('/pelanggan', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/pelanggan/{client}/ubah', [ClientController::class, 'edit'])->name('clients.edit');
        Route::post('/pelanggan/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/booking/semua', [BookingController::class, 'index'])->name('bookings.all');
        Route::get('/booking/tambah', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/booking', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/booking/{booking}/terima', [BookingController::class, 'accept'])->name('bookings.accept');
        Route::post('/booking/{booking}/tolak', [BookingController::class, 'reject'])->name('bookings.reject');
        Route::post('/booking/{booking}/alternatif', [BookingController::class, 'alternative'])->name('bookings.alternative');
        Route::get('/kalender', [PortalController::class, 'calendar'])->name('calendar');
        Route::get('/laporan', [PortalController::class, 'report'])->name('reports');
        Route::get('/arsip', [ProjectController::class, 'index'])->name('archive');
        Route::get('/proyek', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/proyek/tambah', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/proyek', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/proyek/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/proyek/{project}/ubah', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::post('/proyek/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::post('/proyek/{project}/penugasan', [ProjectController::class, 'assign'])->name('assignments.store');
        Route::post('/hasil/{result}/terkirim', [ProjectController::class, 'deliver'])->name('results.deliver');
        Route::get('/kru', [CrewController::class, 'index'])->name('crew.index');
        Route::get('/kru/tambah', [CrewController::class, 'create'])->name('crew.create');
        Route::post('/kru', [CrewController::class, 'store'])->name('crew.store');
        Route::get('/kru/{member}', [CrewController::class, 'show'])->name('crew.show');
        Route::post('/kru/{member}', [CrewController::class, 'update'])->name('crew.update');
    });
    Route::middleware('team.role:editor')->group(function () {
        Route::get('/tugas', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tugas/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tugas/{task}/progres', [TaskController::class, 'show'])->name('tasks.progress');
        Route::get('/tugas/{task}/hasil', [TaskController::class, 'show'])->name('tasks.results');
        Route::post('/tugas/{task}/progres', [TaskController::class, 'update'])->name('tasks.update');
        Route::post('/tugas/{task}/checklist/{checklist}', [TaskController::class, 'checklist'])->name('checklist.update');
        Route::post('/tugas/{task}/hasil', [TaskController::class, 'result'])->name('results.store');
    });
});
