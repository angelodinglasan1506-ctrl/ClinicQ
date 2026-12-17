<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('allows nurses and doctors to confirm appointments', function (UserRole $role) {
    $clinician = User::factory()->create();
    $clinician->role = $role;
    $clinician->save();
    $patient = User::factory()->create();
    $patientProfile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-APPT-'.$role->value,
        'contact_number' => '09170000001',
    ]);
    $appointmentSlot = AppointmentSlot::query()->create([
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'capacity' => 1,
        'booked_count' => 1,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $appointmentSlot->id,
        'reference' => 'APT-'.strtoupper($role->value),
        'reason' => 'Consultation',
        'status' => 'pending',
    ]);
    Notification::fake();

    $this->actingAs($clinician)
        ->post(route('clinic.appointments.confirm', $appointment))
        ->assertRedirect();

    expect($appointment->fresh()->status)->toBe('confirmed');
    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'reviewed_by' => $clinician->id,
    ]);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
})->with([
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);

it('allows nurses and doctors to check in confirmed appointments', function (UserRole $role) {
    $clinician = User::factory()->create();
    $clinician->role = $role;
    $clinician->save();
    $patient = User::factory()->create();
    $patientProfile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-CHECKIN-'.$role->value,
        'contact_number' => '09170000002',
    ]);
    $appointmentSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->setTime(8, 30),
        'ends_at' => today()->setTime(9, 0),
        'capacity' => 1,
        'booked_count' => 1,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $appointmentSlot->id,
        'reference' => 'APT-CHECKIN-'.strtoupper($role->value),
        'reason' => 'Consultation',
        'status' => 'confirmed',
    ]);

    $this->actingAs($clinician)
        ->post(route('clinic.appointments.check-in', $appointment))
        ->assertRedirect();

    expect($appointment->fresh()->status)->toBe('checked_in');
})->with([
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);
