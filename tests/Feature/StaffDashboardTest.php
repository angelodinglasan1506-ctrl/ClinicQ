<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\QueueRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows appointment times and a live queue on nurse and doctor dashboards', function (UserRole $role): void {
    $this->travelTo(today()->setTime(8, 30));

    $staff = User::factory()->create();
    $staff->role = $role;
    $staff->save();

    $patient = User::factory()->create(['name' => 'Dashboard Queue Patient']);
    $patient->role = UserRole::Patient;
    $patient->save();
    $patientProfile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DASHBOARD-QUEUE-001',
        'contact_number' => '09170000050',
    ]);

    $startsAt = now()->addHour();
    $slot = AppointmentSlot::query()->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addMinutes(30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $appointment = Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-DASHBOARD-QUEUE-001',
        'reason' => 'General consultation',
        'status' => 'confirmed',
    ]);
    QueueRecord::query()->create([
        'appointment_id' => $appointment->id,
        'patient_profile_id' => $patientProfile->id,
        'queue_date' => today(),
        'queue_number' => 6,
        'status' => 'waiting',
    ]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Live queue')
        ->assertSee('data-live-queue', false)
        ->assertSee(route('queue.board.data'))
        ->assertSee('Appointment time')
        ->assertSee('9:30 AM')
        ->assertSee('Dashboard Queue Patient')
        ->assertSee('Q006')
        ->assertDontSee('Consultations and clinical care');
})->with([
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);
