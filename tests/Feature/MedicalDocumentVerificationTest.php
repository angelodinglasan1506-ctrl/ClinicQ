<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\MedicalDocument;
use App\Models\PatientProfile;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('issues permitted clinic documents for completed appointments', function (UserRole $role, string $type) {
    $this->freezeTime();

    $issuer = User::factory()->create();
    $issuer->role = $role;
    $issuer->save();
    $patient = User::factory()->create(['name' => 'ClinicQ Document Patient']);
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DOC-1001',
        'contact_number' => '09170000011',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->subDay(),
        'ends_at' => now()->subDay()->addMinutes(30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-DOC-1001',
        'reason' => 'Consultation',
        'status' => 'completed',
    ]);
    Notification::fake();

    $response = $this->actingAs($issuer)->post(route('clinic.documents.issue', $appointment), [
        'type' => $type,
    ]);
    $document = MedicalDocument::query()->firstOrFail();

    $response->assertRedirect(route('medical-documents.show', $document));
    $this->assertDatabaseHas('medical_documents', [
        'id' => $document->id,
        'patient_profile_id' => $profile->id,
        'appointment_id' => $appointment->id,
        'type' => $type,
    ]);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
})->with([
    'doctor medical certificate' => [UserRole::Doctor, 'medical_certificate'],
    'nurse clinic pass' => [UserRole::Nurse, 'clinic_pass'],
]);

it('denies medical certificate issuance to patients and nurses', function (UserRole $role) {
    $this->freezeTime();

    $issuer = User::factory()->create();
    $issuer->role = $role;
    $issuer->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DOC-1002',
        'contact_number' => '09170000012',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->subDay(),
        'ends_at' => now()->subDay()->addMinutes(30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-DOC-1002',
        'reason' => 'Consultation',
        'status' => 'completed',
    ]);

    $this->actingAs($issuer)
        ->post(route('clinic.documents.issue', $appointment), ['type' => 'medical_certificate'])
        ->assertForbidden();

    $this->assertDatabaseCount('medical_documents', 0);
})->with([
    'patient' => UserRole::Patient,
    'nurse' => UserRole::Nurse,
    'super administrator' => UserRole::SuperAdministrator,
]);

it('publicly verifies clinic documents without disclosing patient details', function () {
    $this->freezeTime();

    $patient = User::factory()->create(['name' => 'Private Document Patient']);
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DOC-1003',
        'contact_number' => '09170000013',
    ]);
    $doctor = User::factory()->create(['name' => 'Clinic Doctor']);
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $document = MedicalDocument::query()->create([
        'patient_profile_id' => $profile->id,
        'issued_by' => $doctor->id,
        'reference' => 'DWCC-MD-VERIFY-1003',
        'verification_token' => str_repeat('v', 48),
        'type' => 'clinic_pass',
        'issued_at' => now(),
    ]);

    $this->get(route('medical-documents.verify', $document->verification_token))
        ->assertOk()
        ->assertSee($document->reference)
        ->assertDontSee($patient->name)
        ->assertDontSee($patient->email)
        ->assertDontSee($profile->student_employee_id)
        ->assertDontSee($profile->contact_number);
});

it('returns not found for an invalid document verification token', function () {
    $this->get(route('medical-documents.verify', 'invalid-verification-token'))
        ->assertNotFound();
});
