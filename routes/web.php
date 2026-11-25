<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

// EO Controllers
use App\Http\Controllers\EO\EOAuthController;
use App\Http\Controllers\EO\EOKycController;
use App\Http\Controllers\EO\EODashboardController;
use App\Http\Controllers\EO\EventController;
use App\Http\Controllers\EO\EoReportController;
use App\Http\Controllers\EO\PayoutController;

// Panitia Controllers
use App\Http\Controllers\Panitia\PanitiaAuthController;
use App\Http\Controllers\Panitia\PanitiaController;
use App\Http\Controllers\Panitia\PanitiaDashboardController;
use App\Http\Controllers\Panitia\PanitiaScanController;

// Admin Controllers
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminKycController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEventVerificationController;
use App\Http\Controllers\Admin\AdminPayoutController;
use App\Http\Controllers\Admin\MassRefundDisputeController;

// Payment & Checkout Controllers
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CheckoutController;

// PUBLIC ROUTES
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');

// DAFTAR & AUTENTIKASI EO
Route::middleware(['guest'])->group(function () {
    Route::get('/eo/login', [EOAuthController::class, 'login'])->name('eo.login');
    Route::post('/eo/login', [EOAuthController::class, 'authenticate'])->name('eo.login.authenticate');

    Route::get('/daftar-eo', [EOAuthController::class, 'register'])->name('eo.register');
    Route::post('/daftar-eo', [EOAuthController::class, 'store'])->name('eo.register.store');

    Route::get('/daftar-eo/otp', [EOKycController::class, 'otp'])->name('eo.otp');
    Route::post('/daftar-eo/otp', [EOKycController::class, 'verifyOtp'])->name('eo.otp.verify');

    Route::get('/daftar-eo/kyc', [EOKycController::class, 'kyc'])->name('eo.kyc');
    Route::post('/daftar-eo/kyc', [EOKycController::class, 'submitKyc'])->name('eo.kyc.submit');

    Route::get('/daftar-eo/pending', [EOKycController::class, 'pending'])->name('eo.pending');
});

// EO ROUTES (DASHBOARD, EVENT, LAPORAN & KELOLA PANITIA)
Route::group([], function () {
    Route::get('/eo/dashboard', [EODashboardController::class, 'dashboard'])->name('eo.dashboard');

    Route::get('/eo/events', [EventController::class, 'index'])->name('eo.events.index');
    Route::get('/eo/events/create', [EventController::class, 'create'])->name('eo.events.create');
    Route::post('/eo/events', [EventController::class, 'store'])->name('eo.events.store');
    Route::get('/eo/events/{id}', [EventController::class, 'eoShow'])->name('eo.events.show');
    Route::get('/eo/events/{event}/detail', [EventController::class, 'eoShow'])->name('eo.events.detail');
    Route::get('/eo/events/{id}/edit', [EventController::class, 'edit'])->name('eo.events.edit');
    Route::put('/eo/events/{id}', [EventController::class, 'update'])->name('eo.events.update');
    Route::post('/eo/events/{id}/submit', [EventController::class, 'submitForReview'])->name('eo.events.submit');

    // Laporan EO
    Route::get('/eo/reports', [EoReportController::class, 'index'])->name('eo.reports.index');
    Route::get('/eo/events/{id}/report', [EoReportController::class, 'salesReport'])->name('eo.reports.sales');

    // Payout EO
    Route::get('/eo/payout', [PayoutController::class, 'index'])->name('eo.payout.index');
    Route::post('/eo/payout/store', [PayoutController::class, 'store'])->name('eo.payout.store');

    // Manajemen Akun Panitia oleh EO
    Route::post('/panitia/store', [PanitiaController::class, 'store'])->name('panitia.store');
    Route::delete('/panitia/{id}', [PanitiaController::class, 'destroy'])->name('panitia.destroy');

    Route::post('/eo/logout', [EOAuthController::class, 'logout'])->name('eo.logout');
});

// PANITIA ROUTES
Route::middleware(['guest'])->group(function () {
    Route::get('/login-panitia', [PanitiaAuthController::class, 'login'])->name('panitia.login');
    Route::post('/login-panitia', [PanitiaAuthController::class, 'authenticate'])->name('panitia.login.authenticate');
});

Route::middleware(['auth'])->prefix('panitia')->name('panitia.')->group(function () {
    Route::get('/scan', [PanitiaScanController::class, 'index'])->name('scan.index');
    Route::post('panitia/scan/process', [PanitiaScanController::class, 'processScan'])->name('scan.process');
});

Route::group([], function () {
    Route::get('/panitia/dashboard', [PanitiaDashboardController::class, 'index'])->name('panitia.dashboard');
    Route::post('/logout-panitia', [PanitiaAuthController::class, 'logout'])->name('panitia.logout');
});

// ADMIN ROUTES
Route::middleware(['guest'])->group(function () {
    Route::get('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login');
    Route::post('/admin/authenticate', [AdminAuthController::class, 'authenticate'])->name('admin.authenticate');
});

Route::group([], function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'dashboard'])->name('admin.dashboard');

    Route::get('/admin/kyc', [AdminKycController::class, 'index'])->name('admin.kyc.index');
    Route::get('/admin/kyc/{id}', [AdminKycController::class, 'show'])->name('admin.kyc.show');
    Route::get('/admin/kyc/{id}/documents/{type}', [AdminKycController::class, 'document'])->name('admin.kyc.document');
    Route::post('/admin/kyc/{id}/approve', [AdminKycController::class, 'approve'])->name('admin.kyc.approve');
    Route::post('/admin/kyc/{id}/reject', [AdminKycController::class, 'reject'])->name('admin.kyc.reject');

    Route::get('/admin/event-verification', [AdminEventVerificationController::class, 'index'])->name('admin.event-verification.index');
    Route::get('/admin/event-verification/{id}', [AdminEventVerificationController::class, 'show'])->name('admin.event-verification.show');
    Route::post('/admin/event-verification/{id}/publish', [AdminEventVerificationController::class, 'publish'])->name('admin.event-verification.publish');
    Route::post('/admin/event-verification/{id}/reject', [AdminEventVerificationController::class, 'reject'])->name('admin.event-verification.reject');

    // Rute Audit Payout & Approval Transfer Dana
    Route::get('/admin/payout', [AdminPayoutController::class, 'index'])->name('admin.payout.index');
    Route::get('/admin/payout/{id}', [AdminPayoutController::class, 'show'])->name('admin.payout.show');
    Route::post('/admin/payout/{id}/approve', [AdminPayoutController::class, 'approve'])->name('admin.payout.approve');
    Route::post('/admin/payout/{id}/reject', [AdminPayoutController::class, 'reject'])->name('admin.payout.reject');

    // Rute Mass Refund & Sengketa
   Route::get('/admin/mass-refund', [MassRefundDisputeController::class, 'index'])->name('admin.mass-refund.index');
    Route::get('/admin/mass-refund/{id}', [MassRefundDisputeController::class, 'show'])->name('admin.mass-refund.show');
    Route::post('/admin/mass-refund/queue', [MassRefundDisputeController::class, 'queueFromOrder'])->name('admin.mass-refund.queue');
    Route::post('/admin/mass-refund/execute', [MassRefundDisputeController::class, 'execute'])->name('admin.mass-refund.execute');

    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

// CHECKOUT & PAYMENT ROUTES
Route::group([], function () {
    Route::get('/events/{slug}/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::post('/checkout/process', [PaymentController::class, 'store'])->name('payment.process');
    Route::post('/midtrans/callback', [PaymentController::class, 'callback'])->name('midtrans.callback');
    Route::get('/orders/{orderCode}/ticket', [PaymentController::class, 'showTicket'])->name('orders.ticket');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/payment/checkout', [PaymentController::class, 'checkout'])->name('checkout');
    Route::get('/payment/finish', [PaymentController::class, 'finish'])->name('payment.finish');
});
