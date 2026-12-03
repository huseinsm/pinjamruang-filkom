<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::middleware('auth')->group(function () {
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedule.index');
});

Route::middleware(['auth', 'bukan.admin'])->group(function () {
    Route::get('/beranda', [BookingController::class, 'home'])->name('home');
    Route::get('/pengajuan/buat', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/pengajuan', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/pengajuan', [BookingController::class, 'index'])->name('bookings.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/pengajuan/{booking}/surat', [BookingController::class, 'surat'])->name('bookings.surat');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('ruangan', RoomController::class)->except('show')->parameters(['ruangan' => 'room']);
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('jadwal');

    Route::get('/', [VerificationController::class, 'dashboard'])->name('dashboard');
    Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verifications.index');
    Route::post('/verifikasi/manual', [VerificationController::class, 'storeManual'])->name('verifications.manual');
    Route::get('/verifikasi/slot-terpakai', [VerificationController::class, 'usedSessions'])->name('verifications.used');
    Route::patch('/verifikasi/{booking}', [VerificationController::class, 'update'])->name('verifications.update');
    Route::delete('/verifikasi/status/{status}', [VerificationController::class, 'destroyStatus'])
        ->whereIn('status', ['disetujui', 'ditolak'])->name('verifications.destroyStatus');
    Route::delete('/verifikasi/{booking}', [VerificationController::class, 'destroy'])->name('verifications.destroy');
});
