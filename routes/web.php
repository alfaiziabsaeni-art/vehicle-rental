<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\RegisterFormController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PassController;
use App\Http\Controllers\AdminVehicleController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    // KAN-5: tenant yang baru login/daftar langsung masuk ke katalog kendaraan
    if (request()->user()->role === 'tenant') {
        return redirect()->route('vehicles.index');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    // ===== Profile (bawaan Breeze) =====
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ===== Cek ketersediaan kendaraan (admin & field worker) =====
    Route::get('/vehicles/availability', [VehicleController::class, 'availability'])
        ->middleware('role:admin,field_worker')
        ->name('vehicles.availability');

    // =====================================================
    // TENANT (penyewa) -> hanya user dengan role "tenant"
    // =====================================================
    Route::middleware('role:tenant')->group(function () {

        // ===== Tenant: Katalog Kendaraan =====
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/{id}', [VehicleController::class, 'show'])->name('vehicles.show');

        // ===== Tenant: Register Form =====
        Route::get('/register-forms', [RegisterFormController::class, 'index'])->name('register-forms.index');
        Route::get('/register-forms/create', [RegisterFormController::class, 'create'])->name('register-forms.create');
        Route::post('/register-forms', [RegisterFormController::class, 'store'])->name('register-forms.store');

        // ===== Tenant: Appointment =====
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::get('/appointments/slots', [AppointmentController::class, 'slots'])->name('appointments.slots');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        // ===== Tenant: Payment =====
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{id}', [PaymentController::class, 'show'])->whereNumber('id')->name('payments.show');
        Route::post('/payments/{id}/check', [PaymentController::class, 'checkStatus'])->whereNumber('id')->name('payments.check');
        Route::get('/payments/{id}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

        // ===== Tenant: QR Pass (KAN-14) =====
        Route::get('/passes', [PassController::class, 'index'])->name('passes.index');
        Route::get('/passes/{id}', [PassController::class, 'show'])->whereNumber('id')->name('passes.show');
        Route::post('/passes/{id}/resend', [PassController::class, 'resend'])->whereNumber('id')->name('passes.resend');
    });

    // =====================================================
    // ADMIN -> hanya user dengan role "admin"
    // =====================================================
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {

        // ===== Admin: CRUD Kendaraan ===== (BARU)
        Route::resource('vehicles', AdminVehicleController::class)->except(['show']);

        Route::get('/register-forms', [RegisterFormController::class, 'adminIndex'])->name('register-forms.index');
        Route::get('/register-forms/{id}/edit', [RegisterFormController::class, 'edit'])->name('register-forms.edit');
        Route::put('/register-forms/{id}', [RegisterFormController::class, 'update'])->name('register-forms.update');
        Route::delete('/register-forms/{id}', [RegisterFormController::class, 'destroy'])->name('register-forms.destroy');

        Route::get('/appointments', [AppointmentController::class, 'adminIndex'])->name('appointments.index');

        Route::get('/payments', [PaymentController::class, 'adminIndex'])->name('payments.index');
        Route::put('/payments/{id}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
        Route::put('/payments/{id}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
    });

    // =====================================================
    // FIELD WORKER -> hanya user dengan role "field_worker"
    // =====================================================
    Route::prefix('fieldworker')->name('fieldworker.')->middleware('role:field_worker')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'fieldWorkerIndex'])->name('appointments.index');
        Route::put('/appointments/{id}/do', [AppointmentController::class, 'complete'])->name('appointments.do');
    });
});

// KAN-12: notifikasi pembayaran dari Midtrans (tanpa login, dicek pakai signature)
Route::post('/payments/midtrans/notification', [PaymentController::class, 'midtransNotification'])
    ->name('payments.midtrans.notification');
require __DIR__.'/auth.php';