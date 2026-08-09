<?php

use App\Http\Controllers\Api\Admin\ClinicController as AdminClinicController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\PracticeOwnerController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClinicController;
use App\Http\Controllers\Api\ClinicSettingsController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\SmartBookingController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
});

// Public booking flow: anyone can browse clinics/doctors and book an appointment.
Route::get('/clinics', [ClinicController::class, 'index']);
Route::get('/clinic-types', [ClinicController::class, 'types']);
Route::get('/services', [ClinicController::class, 'services']);
Route::get('/locations', [ClinicController::class, 'locations']);
Route::post('/smart-booking/suggest', [SmartBookingController::class, 'suggest']);
Route::get('/doctors', [DoctorController::class, 'index']);
Route::get('/doctors/{doctor}/availability', [DoctorController::class, 'availability']);
Route::post('/appointments', [AppointmentController::class, 'store']);

// Staff-only management, gated by role/permission.
Route::middleware(['auth:sanctum', 'permission:appointments.view'])
    ->get('/appointments', [AppointmentController::class, 'index']);

Route::middleware(['auth:sanctum', 'permission:appointments.cancel'])
    ->delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);

// Practice owner: manage the settings of the clinic they own.
Route::middleware(['auth:sanctum', 'role:practice_owner'])->group(function () {
    Route::get('/clinic-settings', [ClinicSettingsController::class, 'show']);
    Route::put('/clinic-settings', [ClinicSettingsController::class, 'update']);
});

// Global admin: manage all clinics and their practice owners.
Route::middleware(['auth:sanctum', 'role:global_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);

    Route::get('/clinics', [AdminClinicController::class, 'index']);
    Route::post('/clinics', [AdminClinicController::class, 'store']);
    Route::put('/clinics/{clinic}', [AdminClinicController::class, 'update']);
    Route::delete('/clinics/{clinic}', [AdminClinicController::class, 'destroy']);
    Route::post('/clinics/{clinic}/pause', [AdminClinicController::class, 'pause']);
    Route::post('/clinics/{clinic}/stop', [AdminClinicController::class, 'stop']);
    Route::post('/clinics/{clinic}/enable', [AdminClinicController::class, 'enable']);

    Route::post('/clinics/{clinic}/owner', [PracticeOwnerController::class, 'store']);
});
