<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentSlotController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClinicAppointmentController;
use App\Http\Controllers\ClinicSettingsController;
use App\Http\Controllers\ConsultationRecordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MedicalDocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientRecordController;
use App\Http\Controllers\PatientProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SuperAdminAuditLogController;
use App\Http\Controllers\SuperAdminLoginHistoryController;
use App\Http\Controllers\SuperAdminSystemSettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/queue/board', [QueueController::class, 'publicBoard'])->name('queue.board');
Route::get('/queue/board/data', [QueueController::class, 'publicBoardData'])->name('queue.board.data');
Route::get('/medical-documents/verify/{token}', [MedicalDocumentController::class, 'verify'])->name('medical-documents.verify');

Route::middleware(['auth', 'clinic.active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/medical-documents/{medicalDocument}', [MedicalDocumentController::class, 'show'])->name('medical-documents.show');

    Route::middleware('clinic.role:super_administrator')->prefix('superadmin')->name('superadmin.')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/activation', [AdminUserController::class, 'setActive'])->name('users.activation.update');
        Route::put('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role.update');
        Route::get('/audit-logs', [SuperAdminAuditLogController::class, 'index'])->name('audit.index');
        Route::get('/login-history', [SuperAdminLoginHistoryController::class, 'index'])->name('login-history.index');
        Route::get('/settings', [SuperAdminSystemSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SuperAdminSystemSettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('clinic.role:patient')->group(function (): void {
        Route::get('/profile', [PatientProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [PatientProfileController::class, 'update'])->name('profile.update');
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::get('/appointments/{appointment}/reschedule', [AppointmentController::class, 'edit'])->name('appointments.edit');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::put('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::get('/my-record', [PatientRecordController::class, 'own'])->name('records.own');
        Route::get('/my-documents', [MedicalDocumentController::class, 'ownIndex'])->name('medical-documents.own');
    });

    Route::middleware('clinic.role:doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit.index');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/activation', [AdminUserController::class, 'setActive'])->name('users.activation.update');
    });

    Route::middleware('clinic.role:nurse,doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::get('/appointments', [ClinicAppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/archive', [ClinicAppointmentController::class, 'archive'])->name('appointments.archive');
        Route::get('/queue', [QueueController::class, 'index'])->name('queue.index');
        Route::post('/queue/call-next', [QueueController::class, 'callNext'])->name('queue.call-next');
        Route::post('/queue/{queueRecord}/skip', [QueueController::class, 'skip'])->name('queue.skip');
        Route::post('/queue/{queueRecord}/recall', [QueueController::class, 'recall'])->name('queue.recall');
        Route::post('/queue/{queueRecord}/no-show', [QueueController::class, 'markNoShow'])->name('queue.no-show');
    });

    Route::middleware('clinic.role:nurse,doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::post('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('appointments.confirm');
        Route::post('/appointments/{appointment}/reject', [AppointmentController::class, 'reject'])->name('appointments.reject');
        Route::post('/appointments/{appointment}/rejection-request', [AppointmentController::class, 'requestRejection'])->name('appointments.rejection-request');
        Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn'])->name('appointments.check-in');
        Route::post('/queue/walk-in', [QueueController::class, 'storeWalkIn'])->name('queue.walk-in');
        Route::resource('inventory', InventoryController::class)
            ->except(['show'])
            ->parameters(['inventory' => 'inventoryItem'])
            ->names('inventory');
        Route::post('/inventory/{inventoryItem}/movements', [InventoryController::class, 'recordMovement'])->name('inventory.movements.store');
    });

    Route::middleware('clinic.role:doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::get('/slots', [AppointmentSlotController::class, 'index'])->name('slots.index');
        Route::get('/slots/create', [AppointmentSlotController::class, 'create'])->name('slots.create');
        Route::post('/slots', [AppointmentSlotController::class, 'store'])->name('slots.store');
        Route::post('/slots/{appointmentSlot}/disable', [AppointmentSlotController::class, 'disable'])->name('slots.disable');
        Route::get('/settings', [ClinicSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/schedules', [ClinicSettingsController::class, 'storeSchedule'])->name('settings.schedules.store');
        Route::post('/settings/closed-dates', [ClinicSettingsController::class, 'storeClosedDate'])->name('settings.closed-dates.store');
        Route::delete('/settings/closed-dates/{clinicClosedDate}', [ClinicSettingsController::class, 'destroyClosedDate'])->name('settings.closed-dates.destroy');
    });

    Route::middleware('clinic.role:nurse,doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::post('/queue/{queueRecord}/start', [QueueController::class, 'start'])->name('queue.start');
        Route::get('/queue/{queueRecord}/record', [ConsultationRecordController::class, 'create'])->name('records.create');
        Route::post('/queue/{queueRecord}/record', [ConsultationRecordController::class, 'store'])->name('records.store');
        Route::get('/records/{patientRecord}', [PatientRecordController::class, 'show'])->name('records.show');
        Route::post('/appointments/{appointment}/documents', [MedicalDocumentController::class, 'issue'])->name('documents.issue');
    });

    Route::middleware('clinic.role:doctor')->prefix('clinic')->name('clinic.')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});
