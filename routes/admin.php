<?php

use App\Http\Controllers\Admin\AppointmentActionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Services
        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
        Route::post('services/{service}/toggle', [ServiceController::class, 'toggleActive'])->name('services.toggle');

        // Agendamentos
        Route::post('appointments/{appointment}/confirm', [AppointmentActionController::class, 'confirm'])
            ->name('appointments.confirm');
        Route::patch('appointments/{appointment}/items/{item}/status', [AppointmentActionController::class, 'updateItemStatus'])
            ->name('appointments.items.status');
    });
