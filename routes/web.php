<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/live', [DashboardController::class, 'live'])->name('dashboard.live');

    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalog/{book:slug}', [CatalogController::class, 'show'])->name('catalog.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/peminjaman', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/peminjaman/baru', [LoanController::class, 'createOwn'])->name('loans.create');
    Route::post('/peminjaman', [LoanController::class, 'store'])->name('loans.store');
    Route::get('/peminjaman/{loan}', [LoanController::class, 'show'])->name('loans.show');
    Route::post('/katalog/{book}/reservasi', [ReservationController::class, 'store'])->name('reservations.store');
    Route::delete('/reservasi/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');

    Route::get('/denda', [FineController::class, 'index'])->name('fines.index');
    Route::get('/denda/{fine}', [FineController::class, 'show'])->name('fines.show');
    Route::post('/denda/{fine}/bayar', [FineController::class, 'pay'])->name('fines.pay');
    Route::post('/denda/{fine}/bayar-online', [FineController::class, 'payOnline'])->name('fines.pay-online');

    Route::get('/pembayaran/{payment}/sandbox', [PaymentController::class, 'checkout'])->name('payments.checkout');
    Route::post('/pembayaran/{payment}/sandbox', [PaymentController::class, 'complete'])->name('payments.complete');
});

Route::post('/payments/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook');

Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('categories', CategoryController::class)->except('show');
    Route::get('books/lookup', [BookController::class, 'lookup'])->name('books.lookup');
    Route::get('books/export', [BookController::class, 'export'])->name('books.export');
    Route::get('books/import', [BookController::class, 'importView'])->name('books.import-view');
    Route::post('books/import', [BookController::class, 'import'])->name('books.import');
    Route::resource('books', BookController::class);
    Route::get('members/export', [MemberController::class, 'export'])->name('members.export');
    Route::get('members/import', [MemberController::class, 'importView'])->name('members.import-view');
    Route::post('members/import', [MemberController::class, 'import'])->name('members.import');
    Route::resource('members', MemberController::class);

    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::delete('reservations/{reservation}', [ReservationController::class, 'adminCancel'])->name('reservations.cancel');
    Route::post('reservations/expire-stale', [ReservationController::class, 'expire'])->name('reservations.expire-stale');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('loans/create', [LoanController::class, 'create'])->name('loans.create');
    Route::post('loans', [LoanController::class, 'adminStore'])->name('loans.store');
    Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
    Route::post('loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
    Route::post('loans/{loan}/lost', [LoanController::class, 'markLost'])->name('loans.lost');

    Route::get('fines', [FineController::class, 'index'])->name('fines.index');
    Route::get('fines/{fine}', [FineController::class, 'show'])->name('fines.show');
    Route::post('fine-payments/{payment}/verify', [FineController::class, 'verify'])->name('payments.verify');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('activities', [ActivityController::class, 'index'])->name('activities.index');
});
