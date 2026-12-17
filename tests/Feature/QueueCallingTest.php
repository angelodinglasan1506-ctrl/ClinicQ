<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\QueueCounter;
use App\Models\QueueRecord;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('allows clinicians to call a walk-in without exposing the patient on the public board', function (UserRole $role) {
    $clinician = User::factory()->create();
    $clinician->role = $role;
    $clinician->save();
    $patient = User::factory()->create(['name' => 'Queue Test Patient']);
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-6001',
        'contact_number' => '09170000007',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);
    Notification::fake();

    $response = $this->actingAs($clinician)->post(route('clinic.queue.call-next'));

    $response->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('called');
    $this->assertDatabaseHas('queue_records', ['id' => $queueRecord->id, 'served_by' => $clinician->id]);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
    $this->get(route('queue.board'))->assertOk()->assertSee('Q001')->assertDontSee('Queue Test Patient');
})->with([
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);

it('shows confirmed appointments on the public board before they can be called', function () {
    $this->travelTo(today()->setTime(9, 0));

    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-6002',
        'contact_number' => '09170000008',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addHours(2),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-TEST-6002',
        'reason' => 'Fever',
        'status' => 'confirmed',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);

    $this->getJson(route('queue.board.data'))
        ->assertOk()
        ->assertExactJson([
            'nowServing' => null,
            'next' => 'Q001',
            'waiting' => [],
        ]);

    $response = $this->actingAs($nurse)->post(route('clinic.queue.call-next'));

    $response->assertInvalid(['queue' => 'There are no confirmed patients waiting to be called.']);
    expect($queueRecord->fresh()->status)->toBe('waiting');
});

it('does not call another patient while one is already active', function (string $activeStatus) {
    $this->freezeTime();

    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $activePatient = User::factory()->create();
    $activePatient->role = UserRole::Patient;
    $activePatient->save();
    $waitingPatient = User::factory()->create();
    $waitingPatient->role = UserRole::Patient;
    $waitingPatient->save();
    $activeProfile = PatientProfile::query()->create([
        'user_id' => $activePatient->id,
        'student_employee_id' => 'DWCC-6010',
        'contact_number' => '09170000010',
    ]);
    $waitingProfile = PatientProfile::query()->create([
        'user_id' => $waitingPatient->id,
        'student_employee_id' => 'DWCC-6011',
        'contact_number' => '09170000011',
    ]);
    $activeQueueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $activeProfile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => $activeStatus,
    ]);
    $waitingQueueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $waitingProfile->id,
        'queue_date' => today(),
        'queue_number' => 2,
        'status' => 'waiting',
    ]);
    QueueCounter::query()->create([
        'service_date' => today(),
        'last_number' => 2,
    ]);
    Notification::fake();

    $response = $this->actingAs($nurse)->post(route('clinic.queue.call-next'));

    $response->assertInvalid(['queue' => 'Resolve the current patient before calling the next one.']);
    expect($activeQueueRecord->fresh()->status)->toBe($activeStatus);
    expect($waitingQueueRecord->fresh()->status)->toBe('waiting');
    Notification::assertNothingSent();
})->with([
    'called' => 'called',
    'in consultation' => 'in_consultation',
]);
