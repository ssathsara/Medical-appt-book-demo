<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClinicController;
use App\Http\Controllers\Api\DoctorController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// Public booking flow: anyone can browse clinics/doctors and book an appointment.
Route::get('/clinics', [ClinicController::class, 'index']);
Route::get('/clinic-types', [ClinicController::class, 'types']);
Route::get('/services', [ClinicController::class, 'services']);
Route::get('/locations', [ClinicController::class, 'locations']);
Route::get('/doctors', [DoctorController::class, 'index']);
Route::get('/doctors/{doctor}/availability', [DoctorController::class, 'availability']);
Route::post('/appointments', [AppointmentController::class, 'store']);

// Staff-only management, gated by role/permission.
Route::middleware(['auth:sanctum', 'permission:appointments.view'])
    ->get('/appointments', [AppointmentController::class, 'index']);

Route::middleware(['auth:sanctum', 'permission:appointments.cancel'])
    ->delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);
