<?php

use App\Enums\UserRole;
use App\Models\ConsultationRecord;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets patients see their visit history but not private clinical notes', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-4001',
        'contact_number' => '09170000004',
    ]);
    $record = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RECORD-4001',
    ]);
    $provider = User::factory()->create();
    $provider->role = UserRole::Doctor;
    $provider->save();
    ConsultationRecord::query()->create([
        'patient_record_id' => $record->id,
        'provider_id' => $provider->id,
        'chief_complaint' => 'Headache',
        'diagnosis' => 'Private diagnosis',
        'clinical_notes' => 'Sensitive clinician-only note.',
        'encountered_at' => now()->subDay(),
    ]);

    $this->actingAs($patient)
        ->get(route('records.own'))
        ->assertOk()
        ->assertSee('Headache')
        ->assertDontSee('Private diagnosis')
        ->assertDontSee('Sensitive clinician-only note.');
});

it('prevents a patient from opening another patient record', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $owner = User::factory()->create();
    $owner->role = UserRole::Patient;
    $owner->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $owner->id,
        'student_employee_id' => 'DWCC-4002',
        'contact_number' => '09170000005',
    ]);
    $record = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RECORD-4002',
    ]);

    $this->actingAs($patient)
        ->get(route('clinic.records.show', $record))
        ->assertForbidden();
});
