<?php

use App\Http\Controllers\Client\AppointmentController;
use App\Http\Controllers\Client\AvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('dashboard', function (Request $request) {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return inertia('dashboard');
    })->name('dashboard');

    // Disponibilidade
    Route::get('/agendar/slots', [AvailabilityController::class, 'slots'])
        ->name('appointments.slots');
    Route::get('/agendar/datas', [AvailabilityController::class, 'dates'])
        ->name('appointments.dates');

    // Agendamentos
    Route::get('/agendar', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/agendar', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/agendamentos', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/agendamentos/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::get('/agendamentos/{appointment}/editar', [AppointmentController::class, 'edit'])->name('appointments.edit');
    Route::put('/agendamentos/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::delete('/agendamentos/{appointment}', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('/agendar/sugestao', [AppointmentController::class, 'suggest'])->name('appointments.suggest');
});

require __DIR__.'/settings.php';
