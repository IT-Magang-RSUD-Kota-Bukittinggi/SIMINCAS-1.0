<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\BerkasController;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->dashboardRouteName());
});

Route::middleware(['auth', 'role:super_admin,admin_casemix,admin_unit'])
    ->get('/dashboard', function () {
        return redirect()->route(auth()->user()->dashboardRouteName());
    })
    ->name('dashboard');

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdmin'])
            ->name('dashboard');

        Route::get('/akun', [DashboardController::class, 'akun'])->name('akun.index');
        Route::prefix('laporan')->name('laporan.')->controller(ReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/unit', 'perUnit')->name('unit');
            Route::get('/unit/{unit}', 'detailUnit')->whereNumber('unit')->name('detail-unit');
            Route::get('/kunjungan', 'perKunjungan')->name('kunjungan');
            Route::get('/export', 'export')->name('export');
});

        Route::get('/berkas', [DashboardController::class, 'berkas'])->name('berkas.index');

        Route::prefix('unit')->name('unit.')->group(function () {
            Route::get('/', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Semua')
                ->name('index');
            Route::get('/poli', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Poli')
                ->name('poli');
            Route::get('/ranap', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Ranap')
                ->name('ranap');
            Route::get('/igd', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'IGD')
                ->name('igd');
        });
    });

Route::middleware(['auth', 'role:admin_casemix'])
    ->prefix('casemix')
    ->name('casemix.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'casemix'])
            ->name('dashboard');

        Route::get('/laporan', [DashboardController::class, 'laporan'])->name('laporan.index');
        Route::get('/berkas', [DashboardController::class, 'berkas'])->name('berkas.index');

        Route::prefix('unit')->name('unit.')->group(function () {
            Route::get('/', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Semua')
                ->name('index');
            Route::get('/poli', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Poli')
                ->name('poli');
            Route::get('/ranap', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'Ranap')
                ->name('ranap');
            Route::get('/igd', [DashboardController::class, 'unitCategory'])
                ->defaults('category', 'IGD')
                ->name('igd');
        });
    });

Route::middleware(['auth', 'role:admin_unit'])
    ->prefix('unit')
    ->name('unit.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'unit'])
            ->name('dashboard');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::prefix('kelola-berkas')->name('berkas.')->group(function () {
    Route::get('/', [BerkasController::class, 'index'])->name('index');
    Route::post('/', [BerkasController::class, 'store'])->name('store');
    Route::put('/{berkas}', [BerkasController::class, 'update'])->name('update');
    Route::delete('/{berkas}', [BerkasController::class, 'destroy'])->name('destroy');
});

require __DIR__.'/auth.php';