<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\QueueRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets patients cancel their own future appointments and releases the slot', function () {
    $this->freezeTime();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-CANCEL-1001',
        'contact_number' => '09170000001',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(10, 0),
        'ends_at' => today()->addDay()->setTime(10, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-CANCEL-1001',
        'reason' => 'Consultation',
        'status' => 'pending',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'queue_date' => $slot->starts_at->toDateString(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);

    $response = $this->actingAs($patient)
        ->from(route('appointments.index'))
        ->post(route('appointments.cancel', $appointment));

    $response->assertRedirect(route('appointments.index'));
    expect($appointment->fresh()->status)->toBe('cancelled');
    expect($queueRecord->fresh()->status)->toBe('cancelled');
    expect($slot->fresh()->booked_count)->toBe(0);
});

it('prevents patients from cancelling another patients appointment', function () {
    $this->freezeTime();

    $owner = User::factory()->create();
    $owner->role = UserRole::Patient;
    $owner->save();
    $otherPatient = User::factory()->create();
    $otherPatient->role = UserRole::Patient;
    $otherPatient->save();
    $ownerProfile = PatientProfile::query()->create([
        'user_id' => $owner->id,
        'student_employee_id' => 'DWCC-CANCEL-1002',
        'contact_number' => '09170000002',
    ]);
    PatientProfile::query()->create([
        'user_id' => $otherPatient->id,
        'student_employee_id' => 'DWCC-CANCEL-1003',
        'contact_number' => '09170000003',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(10, 0),
        'ends_at' => today()->addDay()->setTime(10, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $ownerProfile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-CANCEL-1002',
        'reason' => 'Consultation',
        'status' => 'pending',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $ownerProfile->id,
        'queue_date' => $slot->starts_at->toDateString(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);

    $this->actingAs($otherPatient)
        ->post(route('appointments.cancel', $appointment))
        ->assertForbidden();

    expect($appointment->fresh()->status)->toBe('pending');
    expect($queueRecord->fresh()->status)->toBe('waiting');
    expect($slot->fresh()->booked_count)->toBe(1);
});
