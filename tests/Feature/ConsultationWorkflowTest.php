<?php

use App\Enums\UserRole;
use App\Models\ConsultationRecord;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\QueueRecord;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('records clinical notes and vitals while completing the queue visit', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-5001',
        'contact_number' => '09170000006',
    ]);
    $record = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RECORD-5001',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => 'in_consultation',
    ]);
    Notification::fake();

    $response = $this->actingAs($doctor)->post(route('clinic.records.store', $queueRecord), [
        'chief_complaint' => 'Headache',
        'diagnosis' => 'Tension headache',
        'treatment' => 'Rest and hydration',
        'clinical_notes' => 'Private follow-up notes.',
        'temperature_celsius' => 36.8,
        'blood_pressure' => '120/80',
        'pulse_rate' => 72,
        'respiratory_rate' => 16,
        'oxygen_saturation' => 99,
    ]);

    $response->assertRedirect(route('clinic.queue.index'));
    $consultation = ConsultationRecord::query()->firstOrFail();
    $this->assertDatabaseHas('consultation_records', [
        'id' => $consultation->id,
        'patient_record_id' => $record->id,
        'provider_id' => $doctor->id,
        'diagnosis' => 'Tension headache',
    ]);
    $this->assertDatabaseHas('vital_signs', [
        'consultation_record_id' => $consultation->id,
        'blood_pressure' => '120/80',
        'pulse_rate' => 72,
    ]);
    expect($queueRecord->fresh()->status)->toBe('completed');
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
});
