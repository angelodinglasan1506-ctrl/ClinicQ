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

it('shows queue numbers publicly without exposing patient names', function () {
    $user = User::factory()->create(['name' => 'Private Patient Name']);
    $user->role = UserRole::Patient;
    $user->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $user->id,
        'student_employee_id' => 'DWCC-3001',
        'contact_number' => '09170000003',
    ]);
    QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 7,
        'status' => 'waiting',
    ]);

    $this->get(route('queue.board'))
        ->assertOk()
        ->assertSee('Q007')
        ->assertDontSee('Private Patient Name');

    $this->getJson(route('queue.board.data'))
        ->assertOk()
        ->assertExactJson([
            'nowServing' => null,
            'next' => 'Q007',
            'waiting' => [],
        ]);
});

it('denies patient accounts access to clinic queue controls', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();

    $this->actingAs($patient)
        ->get(route('clinic.queue.index'))
        ->assertForbidden();
});

it('renders the clinic queue for doctors with appointment details', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();

    $patient = User::factory()->create(['name' => 'Queue Administrator Patient']);
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-QUEUE-ADMIN-001',
        'contact_number' => '09170000013',
    ]);
    $startsAt = now()->startOfDay()->addHours(9);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addMinutes(30),
        'capacity' => 5,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-QUEUE-ADMIN-001',
        'reason' => 'Consultation',
        'status' => 'confirmed',
    ]);
    QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 4,
        'status' => 'waiting',
    ]);

    $this->actingAs($doctor)
        ->get(route('clinic.queue.index'))
        ->assertOk()
        ->assertSee('Q004')
        ->assertSee('Queue Administrator Patient')
        ->assertSee('Consultation');
});

it('continues a queue sequence after the highest existing queue number', function () {
    $patient = User::factory()->create();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-3002',
        'contact_number' => '09170000012',
    ]);
    QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 7,
        'status' => 'waiting',
    ]);
    QueueCounter::query()->create([
        'service_date' => today(),
        'last_number' => 1,
    ]);

    expect(QueueCounter::nextNumberFor(today()))->toBe(8);
});

it('registers a walk-in and supports skip, recall, and no-show transitions', function () {
    $this->freezeTime();

    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-WALKIN-3001',
        'contact_number' => '09170000031',
    ]);
    Notification::fake();

    $this->actingAs($nurse)
        ->post(route('clinic.queue.walk-in'), ['patient_profile_id' => $profile->id])
        ->assertRedirect();

    $queueRecord = QueueRecord::query()->firstOrFail();
    expect($queueRecord->queue_number)->toBe(1);
    expect($queueRecord->status)->toBe('waiting');
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'queue.walk_in_registered',
        'subject_id' => $queueRecord->id,
    ]);

    $this->post(route('clinic.queue.call-next'))->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('called');
    Notification::assertSentTo($patient, ClinicActivityNotification::class);

    $this->post(route('clinic.queue.skip', $queueRecord))->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('skipped');

    $this->post(route('clinic.queue.recall', $queueRecord))->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('waiting');
    expect($queueRecord->fresh()->called_at)->toBeNull();

    $this->post(route('clinic.queue.call-next'))->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('called');

    $this->post(route('clinic.queue.no-show', $queueRecord))->assertRedirect();
    expect($queueRecord->fresh()->status)->toBe('no_show');
});

it('starts consultation for the called patient', function () {
    $this->freezeTime();

    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $patient = User::factory()->create();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-START-3001',
        'contact_number' => '09170000032',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => 'called',
    ]);

    $this->actingAs($nurse)
        ->post(route('clinic.queue.start', $queueRecord))
        ->assertRedirect(route('clinic.records.create', $queueRecord));

    expect($queueRecord->fresh()->status)->toBe('in_consultation');
    expect($queueRecord->fresh()->served_by)->toBe($nurse->id);
});
