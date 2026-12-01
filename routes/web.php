<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController as AdminInventory;
use App\Http\Controllers\Admin\MechanicController as AdminMechanic;
use App\Http\Controllers\Admin\OrderController as AdminOrder;
use App\Http\Controllers\Admin\PaymentController as AdminPayment;
use App\Http\Controllers\Admin\RecapController as AdminRecap;
use App\Http\Controllers\Admin\ReportController as AdminReport;
use App\Http\Controllers\Admin\ServiceController as AdminService;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\PaymentController as CustomerPayment;
use App\Http\Controllers\Customer\ReceiptController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Mechanic\DashboardController as MechanicDashboard;
use App\Http\Controllers\Mechanic\JobController;
use App\Http\Controllers\Mechanic\PaymentController as MechanicPayment;
use Illuminate\Support\Facades\Route;

// Publik (pelanggan, tanpa login)
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/pesan', [OrderController::class, 'store'])
    ->middleware('throttle:5,1')->name('orders.store');
Route::post('/lacak', [OrderController::class, 'lookup'])
    ->middleware('throttle:10,1')->name('orders.lookup');

Route::prefix('lacak/{orderNumber}')->where(['orderNumber' => '[A-Za-z0-9\-]+'])->group(function () {
    Route::get('/', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/status', [OrderController::class, 'status'])->name('orders.status');
    Route::post('/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('/bayar', [CustomerPayment::class, 'store'])
        ->middleware('throttle:20,1')->name('orders.pay');
    Route::post('/bayar/konfirmasi-qris', [CustomerPayment::class, 'confirmQris'])
        ->middleware('throttle:10,1')->name('orders.pay.qris');

    Route::get('/struk', [ReceiptController::class, 'show'])->name('orders.receipt');
    Route::get('/struk/pdf', [ReceiptController::class, 'pdf'])->name('orders.receipt.pdf');

    Route::post('/ulasan', [ReviewController::class, 'store'])
        ->middleware('throttle:10,1')->name('orders.review');
});

// Autentikasi staf
Route::get('/staf/masuk', [StaffLoginController::class, 'create'])->name('staff.login');
Route::post('/staf/masuk', [StaffLoginController::class, 'store'])
    ->middleware('throttle:6,1')->name('staff.login.submit');
Route::post('/staf/keluar', [StaffLoginController::class, 'destroy'])
    ->middleware('auth')->name('staff.logout');

    // Ubah kata sandi sendiri (semua peran staf)
Route::middleware(['auth', 'role:admin,cashier,mechanic'])->group(function () {
    Route::get('/staf/kata-sandi', [PasswordController::class, 'edit'])->name('staff.password.edit');
    Route::put('/staf/kata-sandi', [PasswordController::class, 'update'])
        ->middleware('throttle:10,1')->name('staff.password.update');
});

// Admin & kasir
Route::middleware(['auth', 'role:admin,cashier'])->prefix('admin')->group(function () {
    Route::get('/', [AdminDashboard::class, 'index'])->name('admin.dashboard');

    Route::prefix('order/{order}')->where(['order' => '[0-9]+'])->group(function () {
        Route::get('/', [AdminOrder::class, 'show'])->name('admin.orders.show');
        Route::post('/tugaskan', [AdminOrder::class, 'assign'])->name('admin.orders.assign');
        Route::post('/batalkan', [AdminOrder::class, 'cancel'])->name('admin.orders.cancel');
    });

    Route::post('/pembayaran/{payment}/konfirmasi', [AdminPayment::class, 'confirm'])
        ->where('payment', '[0-9]+')->name('admin.payments.confirm');

    Route::get('/rekap', [AdminRecap::class, 'index'])->name('admin.recap');

    // Laporan
    Route::get('/laporan', [AdminReport::class, 'index'])->name('admin.reports');
    Route::get('/laporan/ekspor', [AdminReport::class, 'export'])
        ->middleware('throttle:10,1')->name('admin.reports.export');

    // Inventori: lihat dan mutasi stok untuk admin & kasir
    Route::prefix('inventori')->name('admin.inventory.')->group(function () {
        Route::get('/', [AdminInventory::class, 'index'])->name('index');
        Route::get('/{part}', [AdminInventory::class, 'show'])->where('part', '[0-9]+')->name('show');
        Route::post('/{part}/stok', [AdminInventory::class, 'adjust'])->where('part', '[0-9]+')->name('adjust');

        // Ubah master data: hanya admin
        Route::middleware('role:admin')->group(function () {
            Route::get('/tambah', [AdminInventory::class, 'create'])->name('create');
            Route::post('/', [AdminInventory::class, 'store'])->name('store');
            Route::get('/{part}/ubah', [AdminInventory::class, 'edit'])->where('part', '[0-9]+')->name('edit');
            Route::put('/{part}', [AdminInventory::class, 'update'])->where('part', '[0-9]+')->name('update');
            Route::delete('/{part}', [AdminInventory::class, 'destroy'])->where('part', '[0-9]+')->name('destroy');
        });
    });

    // Katalog jasa: daftar bisa dilihat kasir
    Route::get('/katalog', [AdminService::class, 'index'])->name('admin.services.index');

    // Hanya admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/mekanik/{mechanic}/status', [AdminMechanic::class, 'toggle'])
            ->where('mechanic', '[0-9]+')->name('admin.mechanics.toggle');
        Route::resource('mekanik', AdminMechanic::class)
            ->parameters(['mekanik' => 'mechanic'])
            ->names('admin.mechanics');

        Route::post('/katalog/{service}/status', [AdminService::class, 'toggle'])
            ->where('service', '[0-9]+')->name('admin.services.toggle');
        Route::resource('katalog', AdminService::class)
            ->parameters(['katalog' => 'service'])
            ->except(['index', 'show'])
            ->names('admin.services');
    });
});

// Mekanik
Route::middleware(['auth', 'role:mechanic'])->prefix('mekanik')->name('mechanic.')->group(function () {
    Route::get('/', [MechanicDashboard::class, 'index'])->name('dashboard');
    Route::get('/pool-count', [MechanicDashboard::class, 'poolCount'])->name('pool-count');
    Route::post('/ketersediaan', [MechanicDashboard::class, 'toggleAvailability'])->name('availability');

    Route::post('/lokasi', [JobController::class, 'location'])
        ->middleware('throttle:30,1')->name('location');
    Route::delete('/foto/{photo}', [JobController::class, 'destroyPhoto'])
        ->where('photo', '[0-9]+')->name('photos.destroy');

    Route::prefix('order/{order}')->where(['order' => '[0-9]+'])->name('jobs.')->group(function () {
        Route::get('/', [JobController::class, 'show'])->name('show');
        Route::post('/terima', [JobController::class, 'accept'])->name('accept');
        Route::post('/tolak', [JobController::class, 'reject'])->name('reject');
        Route::post('/lepas', [JobController::class, 'release'])->name('release');
        Route::post('/status/{action}', [JobController::class, 'transition'])
            ->where('action', 'berangkat|tiba|mulai')->name('status');
        Route::put('/tagihan', [JobController::class, 'bill'])->name('bill');
        Route::post('/selesai', [JobController::class, 'complete'])->name('complete');
        Route::post('/foto', [JobController::class, 'storePhoto'])->name('photos.store');
        Route::post('/terima-tunai', [MechanicPayment::class, 'confirmCash'])->name('cash');
    });
});