<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\NotificationController;

// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {

    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout']);

    // Gestion des utilisateurs
    Route::middleware('role:Admin')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // Gestion des patients
    Route::middleware('role:Admin,Patient,Médecin,Réceptionniste')->group(function () {
        Route::get('/patients', [PatientController::class, 'index']);
        Route::get('/patients/{patient}', [PatientController::class, 'show']);
    });

    Route::middleware('role:Admin,Réceptionniste')->group(function () {
        Route::post('/patients', [PatientController::class, 'store']);
        Route::put('/patients/{patient}', [PatientController::class, 'update']);
        Route::patch('/patients/{patient}', [PatientController::class, 'update']);
    });

    Route::middleware('role:Admin')->group(function () {
        Route::delete('/patients/{patient}', [PatientController::class, 'destroy']);
    });

    // Gestion des rendez-vous
    Route::middleware('role:Admin,Médecin,Réceptionniste,Patient')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    });

    Route::middleware('role:Admin,Réceptionniste')->group(function () {
        Route::post('/appointments', [AppointmentController::class, 'store']);
    });

    Route::middleware('role:Admin,Médecin,Réceptionniste')->group(function () {
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update']);
    });

    Route::middleware('role:Admin')->group(function () {
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);
    });

    // Gestion des consultations
    Route::middleware('role:Admin,Médecin')->group(function () {
        Route::get('/consultations', [ConsultationController::class, 'index']);
        Route::post('/consultations', [ConsultationController::class, 'store']);
        Route::get('/consultations/{consultation}', [ConsultationController::class, 'show']);
        Route::put('/consultations/{consultation}', [ConsultationController::class, 'update']);
        Route::patch('/consultations/{consultation}', [ConsultationController::class, 'update']);
    });

    // Gestion des dossiers médicaux
    Route::middleware('role:Admin,Médecin')->group(function () {
        Route::get('/medical-records', [MedicalRecordController::class, 'index']);
        Route::post('/medical-records', [MedicalRecordController::class, 'store']);
        Route::get('/medical-records/{medicalRecord}', [MedicalRecordController::class, 'show']);
        Route::put('/medical-records/{medicalRecord}', [MedicalRecordController::class, 'update']);
        Route::patch('/medical-records/{medicalRecord}', [MedicalRecordController::class, 'update']);
    });

    // Gestion des médecins
    Route::middleware('role:Admin')->group(function () {
        Route::post('/doctors', [DoctorController::class, 'store']);
        Route::put('/doctors/{doctor}', [DoctorController::class, 'update']);
        Route::patch('/doctors/{doctor}', [DoctorController::class, 'update']);
        Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy']);
    });

    Route::middleware('role:Admin,Médecin,Réceptionniste')->group(function () {
        Route::get('/doctors', [DoctorController::class, 'index']);
        Route::get('/doctors/{doctor}', [DoctorController::class, 'show']);
    });

    // Gestion des factures
    Route::middleware('role:Admin')->group(function () {
        Route::post('/invoices', [InvoiceController::class, 'store']);
        Route::put('/invoices/{invoice}', [InvoiceController::class, 'update']);
        Route::patch('/invoices/{invoice}', [InvoiceController::class, 'update']);
        Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy']);
    });

    Route::middleware('role:Admin,Réceptionniste')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
    });

    // Gestion des paiements
    Route::middleware('role:Admin,Réceptionniste')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
        Route::post('/payments', [PaymentController::class, 'store']);
        Route::put('/payments/{payment}', [PaymentController::class, 'update']);
        Route::patch('/payments/{payment}', [PaymentController::class, 'update']);
    });

    // Gestion des notifications
    Route::middleware('role:Admin,Médecin,Réceptionniste,Patient')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    });

});
