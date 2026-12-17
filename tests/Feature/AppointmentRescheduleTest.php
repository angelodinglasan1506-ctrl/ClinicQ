<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\QueueRecord;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('reschedules an appointment and moves its queue reservation to the new date', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-8001',
        'contact_number' => '09170000010',
    ]);
    $currentSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDays(2)->setTime(8, 0),
        'ends_at' => today()->addDays(2)->setTime(8, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $newSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDays(3)->setTime(9, 0),
        'ends_at' => today()->addDays(3)->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 0,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $currentSlot->id,
        'reference' => 'APT-TEST-8001',
        'reason' => 'General Consultation',
        'status' => 'confirmed',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'queue_date' => $currentSlot->starts_at->toDateString(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);
    Notification::fake();

    $response = $this->actingAs($patient)->put(route('appointments.reschedule', $appointment), [
        'appointment_slot_id' => $newSlot->id,
    ]);

    $response->assertRedirect(route('appointments.index'));
    expect($appointment->fresh()->appointment_slot_id)->toBe($newSlot->id);
    expect($appointment->fresh()->status)->toBe('pending');
    expect($queueRecord->fresh()->queue_date->toDateString())->toBe($newSlot->starts_at->toDateString());
    expect($currentSlot->fresh()->booked_count)->toBe(0);
    expect($newSlot->fresh()->booked_count)->toBe(1);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
});

it('keeps the original booking when the requested replacement slot is full', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-8002',
        'contact_number' => '09170000011',
    ]);
    $currentSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDays(2)->setTime(8, 0),
        'ends_at' => today()->addDays(2)->setTime(8, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $fullSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDays(3)->setTime(9, 0),
        'ends_at' => today()->addDays(3)->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $currentSlot->id,
        'reference' => 'APT-TEST-8002',
        'reason' => 'General Consultation',
        'status' => 'pending',
    ]);
    QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'queue_date' => $currentSlot->starts_at->toDateString(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);

    $response = $this->actingAs($patient)->put(route('appointments.reschedule', $appointment), [
        'appointment_slot_id' => $fullSlot->id,
    ]);

    $response->assertInvalid(['appointment_slot_id' => 'That appointment time is no longer available.']);
    expect($appointment->fresh()->appointment_slot_id)->toBe($currentSlot->id);
    expect($currentSlot->fresh()->booked_count)->toBe(1);
    expect($fullSlot->fresh()->booked_count)->toBe(1);
});
