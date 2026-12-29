<?php

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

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
        Route::get('/dashboard', fn () => view('dashboards.super-admin'))
            ->name('dashboard');
    });

Route::middleware(['auth', 'role:admin_casemix,super_admin'])
    ->prefix('casemix')
    ->name('casemix.')
    ->group(function () {
        Route::get('/dashboard', fn () => view('dashboards.casemix'))
            ->name('dashboard');
    });

Route::middleware(['auth', 'role:admin_unit,super_admin'])
    ->prefix('unit')
    ->name('unit.')
    ->group(function () {
        Route::get('/dashboard', fn () => view('dashboards.unit'))
            ->name('dashboard');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';