<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModerationController as AdminModerationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DemoAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\PaymentController as OwnerPaymentController;
use App\Http\Controllers\Owner\ScheduleController as OwnerScheduleController;
use App\Http\Controllers\Owner\VenueController as OwnerVenueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Player\WorkspaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SparringController;
use App\Http\Controllers\SparringJoinRequestController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VenuePhotoController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', HomeController::class)->name('home');
Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
Route::get('/venues/{venue}', [VenueController::class, 'show'])->name('venues.show');
Route::get('/venues/{venue}/slots', [VenueController::class, 'slots'])->name('venues.slots');
Route::get('/venues/{venue}/photo', [VenuePhotoController::class, 'show'])->name('venues.photo');
Route::get('/sparrings', [SparringController::class, 'index'])->name('sparrings.index');

// Autentikasi
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Pengalihan akun demo lokal untuk UAT
Route::post('/demo-login', [DemoAuthController::class, 'switchRole'])->name('demo.switch');

// Profil & Notifikasi Pengguna Terautentikasi
Route::middleware(['auth', 'role'])->group(function (): void {
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

// Pemesanan & Ajukan Sparring (Khusus Pemain)
Route::middleware(['auth', 'role:player'])->group(function (): void {
    Route::get('/player/workspace', [WorkspaceController::class, 'index'])->name('player.workspace');

    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
    Route::post('/bookings/{booking}/payment', [PaymentController::class, 'store'])->name('bookings.payment.store');
    Route::post('/bookings/{booking}/review', [ReviewController::class, 'store'])->name('bookings.reviews.store');

    Route::post('/sparrings', [SparringController::class, 'store'])->name('sparrings.store');
    Route::post('/sparrings/{sparring}/close', [SparringController::class, 'close'])->name('sparrings.close');
    Route::post('/sparrings/{sparring}/requests', [SparringJoinRequestController::class, 'store'])
        ->name('sparrings.requests.store');
    Route::post('/sparring-requests/{sparringRequest}/respond', [SparringJoinRequestController::class, 'respond'])
        ->name('sparring-requests.respond');
});

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function (): void {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::post('/venues', [OwnerVenueController::class, 'store'])->name('venues.store');
    Route::put('/venues/{venue}', [OwnerVenueController::class, 'update'])->name('venues.update');
    Route::post('/venues/{venue}/courts', [OwnerVenueController::class, 'storeCourt'])->name('courts.store');
    Route::put('/venues/{venue}/courts/{court}', [OwnerVenueController::class, 'updateCourt'])->name('courts.update');
    Route::put('/venues/{venue}/operating-hours', [OwnerScheduleController::class, 'updateHours'])->name('operating-hours.update');
    Route::post('/slot-blocks', [OwnerScheduleController::class, 'storeBlock'])->name('slot-blocks.store');
    Route::delete('/slot-blocks/{slotBlock}', [OwnerScheduleController::class, 'destroyBlock'])->name('slot-blocks.destroy');
    Route::post('/bookings/{booking}/payment', [OwnerPaymentController::class, 'decide'])->name('payments.decide');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::put('/venues/{venue}/status', [AdminModerationController::class, 'updateVenue'])->name('venues.status');
    Route::put('/users/{user}/status', [AdminModerationController::class, 'updateUser'])->name('users.status');
    Route::post('/sparrings/{sparring}/cancel', [AdminModerationController::class, 'cancelSparring'])->name('sparrings.cancel');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/payments/{payment}/proof', [PaymentController::class, 'showProof'])->name('payments.proof');
});
