<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('appointments.index')
        : view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/schedule', [AppointmentController::class, 'schedule'])->name('appointments.schedule');
    Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments/{appointment}/reschedule', [AppointmentController::class, 'editReschedule'])
        ->name('appointments.reschedule.edit');
    Route::put('/appointments/{appointment}/reschedule', [AppointmentController::class, 'updateReschedule'])
        ->name('appointments.reschedule.update');
    Route::get('/appointments/{appointment}/cancel', [AppointmentController::class, 'confirmCancellation'])
        ->name('appointments.cancel.confirm');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel.store');
    Route::put('/appointments/{appointment}/complete', [AppointmentController::class, 'complete'])
        ->name('appointments.complete.store');
    Route::put('/appointments/{appointment}/no-show', [AppointmentController::class, 'markNoShow'])
        ->name('appointments.no-show.store');
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/create', [PatientController::class, 'create'])->name('patients.create');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::get('/patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::post('/patients/{patientId}/archive', [PatientController::class, 'archive'])->name('patients.archive');
    Route::post('/patients/{patientId}/restore', [PatientController::class, 'restore'])->name('patients.restore');
});
