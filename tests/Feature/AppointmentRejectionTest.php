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

it('routes nurse rejection requests to doctors and archives rejected appointments', function () {
    $this->freezeTime();

    $doctor = User::factory()->create(['name' => 'Archive Doctor']);
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $nurse = User::factory()->create(['name' => 'Requesting Nurse']);
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $patient = User::factory()->create(['name' => 'Appointment Archive Patient']);
    $patient->role = UserRole::Patient;
    $patient->save();
    $patientProfile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-REJECTION-001',
        'contact_number' => '09170000041',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(9, 0),
        'ends_at' => today()->addDay()->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-REJECTION-001',
        'reason' => 'General Consultation',
        'status' => 'pending',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $patientProfile->id,
        'queue_date' => $slot->starts_at->toDateString(),
        'queue_number' => 1,
        'status' => 'waiting',
    ]);
    Notification::fake();

    $nurseReason = 'The request needs physician review before it can proceed. <img src=x onerror=alert(1)>';
    $finalReason = 'The clinic cannot provide the requested service at this time. <script>alert("xss")</script>';

    $this->actingAs($nurse)
        ->post(route('clinic.appointments.reject', $appointment), ['reason' => $nurseReason])
        ->assertForbidden();

    $this->actingAs($nurse)
        ->post(route('clinic.appointments.rejection-request', $appointment), ['reason' => 'short'])
        ->assertInvalid([
            'reason' => 'The rejection reason must be at least 10 characters.',
        ]);

    $this->from(route('clinic.appointments.index'))
        ->actingAs($nurse)
        ->post(route('clinic.appointments.rejection-request', $appointment), ['reason' => $nurseReason])
        ->assertRedirect(route('clinic.appointments.index'));

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'status' => 'pending',
        'rejection_request_status' => 'pending',
        'rejection_request_reason' => $nurseReason,
        'rejection_requested_by' => $nurse->id,
    ]);
    $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id, 'booked_count' => 1]);
    $this->assertDatabaseHas('queue_records', ['id' => $queueRecord->id, 'status' => 'waiting']);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'appointment.rejection_requested',
        'subject_id' => $appointment->id,
    ]);
    Notification::assertSentTo($doctor, ClinicActivityNotification::class);

    $this->actingAs($nurse)
        ->post(route('clinic.appointments.rejection-request', $appointment), ['reason' => $nurseReason])
        ->assertForbidden();

    $this->actingAs($nurse)
        ->get(route('clinic.appointments.archive'))
        ->assertForbidden();

    $this->actingAs($doctor)
        ->get(route('clinic.appointments.archive'))
        ->assertOk()
        ->assertSee($patient->name)
        ->assertSee($nurseReason)
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('Awaiting doctor review');

    $this->actingAs($doctor)
        ->post(route('clinic.appointments.reject', $appointment), ['reason' => 'short'])
        ->assertInvalid([
            'reason' => 'The rejection reason must be at least 10 characters.',
        ]);

    $this->from(route('clinic.appointments.archive'))
        ->actingAs($doctor)
        ->post(route('clinic.appointments.reject', $appointment), ['reason' => $finalReason])
        ->assertRedirect(route('clinic.appointments.archive'))
        ->assertSessionHas('status_type', 'danger');

    $appointment->refresh();
    expect($appointment->status)->toBe('rejected');
    expect($appointment->rejection_reason)->toBe($finalReason);
    expect($appointment->rejection_request_status)->toBe('approved');
    $this->assertModelExists($appointment);
    $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id, 'booked_count' => 0]);
    $this->assertDatabaseHas('queue_records', ['id' => $queueRecord->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'appointment.rejected',
        'subject_id' => $appointment->id,
    ]);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);

    $this->get(route('clinic.appointments.archive'))
        ->assertOk()
        ->assertSee('Appointment rejected and saved in the doctor archive.')
        ->assertSee('border-red-200 bg-red-50 text-red-800', false)
        ->assertSee('Rejected · archived')
        ->assertSee($finalReason)
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertDontSee($nurseReason);

    $this->actingAs($patient)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertSee('Appointment request rejected')
        ->assertSee($finalReason)
        ->assertDontSee('<script>alert("xss")</script>', false);

    $secondSlot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDays(2)->setTime(9, 0),
        'ends_at' => today()->addDays(2)->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $secondAppointment = Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $secondSlot->id,
        'reference' => 'APT-REJECTION-002',
        'reason' => 'Follow-up Consultation',
        'status' => 'pending',
    ]);

    $this->actingAs($nurse)
        ->post(route('clinic.appointments.rejection-request', $secondAppointment), ['reason' => $nurseReason])
        ->assertRedirect();

    $this->actingAs($doctor)
        ->post(route('clinic.appointments.confirm', $secondAppointment))
        ->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'id' => $secondAppointment->id,
        'status' => 'confirmed',
        'rejection_request_status' => 'declined',
        'reviewed_by' => $doctor->id,
    ]);
});
