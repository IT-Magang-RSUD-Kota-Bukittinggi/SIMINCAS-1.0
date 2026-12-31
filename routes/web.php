<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\ClaimVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UnitBerkasController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (!auth()->check()) {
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
        Route::post('/akun', [DashboardController::class, 'akunStore'])->name('akun.store');
        Route::put('/akun/{user}', [DashboardController::class, 'akunUpdate'])->name('akun.update');
        Route::patch('/akun/{user}/toggle', [DashboardController::class, 'akunToggle'])->name('akun.toggle');
        Route::delete('/akun/{user}', [DashboardController::class, 'akunDestroy'])->name('akun.destroy');

        Route::prefix('laporan')->name('laporan.')->controller(ReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/unit', 'perUnit')->name('unit');
            Route::get('/unit/{unit}', 'detailUnit')->whereNumber('unit')->name('detail-unit');
            Route::get('/kunjungan', 'perKunjungan')->name('kunjungan');
            Route::get('/export', 'export')->name('export');
        });

        // Kelola Data Berkas (CRUD)
        Route::get('/berkas', [BerkasController::class, 'index'])->name('berkas.index');
        Route::post('/berkas', [BerkasController::class, 'store'])->name('berkas.store');
        Route::put('/berkas/{masterChecklist}', [BerkasController::class, 'update'])->name('berkas.update');
        Route::delete('/berkas/{masterChecklist}', [BerkasController::class, 'destroy'])->name('berkas.destroy');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log');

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
            Route::post('/claims/{claimFile}/verify', [ClaimVerificationController::class, 'verify'])
                ->name('verify');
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
            Route::post('/claims/{claimFile}/verify', [ClaimVerificationController::class, 'verify'])
                ->name('verify');
        });
    });

Route::middleware(['auth', 'role:admin_unit'])
    ->prefix('unit')
    ->name('unit.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'unit'])
            ->name('dashboard');

        Route::prefix('berkas')->name('berkas.')->group(function () {
            Route::get('/', [UnitBerkasController::class, 'index'])->name('index');
            Route::patch('/{claimFile}/sep', [UnitBerkasController::class, 'updateSep'])->name('sep');
            Route::patch('/{claimFile}/checklist', [UnitBerkasController::class, 'updateChecklistItem'])->name('checklist');
            Route::post('/{claimFile}/check-all', [UnitBerkasController::class, 'checkAll'])->name('check-all');
            Route::post('/{claimFile}/documents', [UnitBerkasController::class, 'addDocuments'])->name('documents');
            Route::delete('/{claimFile}/documents/{checklistItem}', [UnitBerkasController::class, 'removeDocument'])->name('documents.destroy');
            Route::post('/{claimFile}/submit', [UnitBerkasController::class, 'submit'])->name('submit');
        });
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    });
});

require __DIR__ . '/auth.php';
