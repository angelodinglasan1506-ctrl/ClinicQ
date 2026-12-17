<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows doctors clinic overview, appointments, and merged clinic navigation', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();

    $patient = User::factory()->create(['name' => 'Demo Patient']);
    $patientProfile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DASHBOARD-001',
        'contact_number' => '09000000000',
    ]);

    $startsAt = now()->startOfDay()->addHours(9);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addMinutes(30),
        'capacity' => 5,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    Appointment::query()->create([
        'patient_profile_id' => $patientProfile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-DASHBOARD-001',
        'reason' => 'Consultation',
        'status' => 'confirmed',
    ]);

    $this->actingAs($doctor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Patients')
        ->assertSee('Low stock')
        ->assertSee('Today’s appointments')
        ->assertSee('Today’s consultation queue')
        ->assertSee('Demo Patient')
        ->assertSee('9:00 AM')
        ->assertSee('Consultation')
        ->assertDontSee('Role navigation')
        ->assertSee('aria-label="Account navigation"', false)
        ->assertSee('Menu')
        ->assertSee(route('dashboard'))
        ->assertDontSee('User accounts')
        ->assertDontSee('Audit log')
        ->assertDontSee('Slots')
        ->assertDontSee(route('clinic.users.index'))
        ->assertDontSee(route('clinic.audit.index'))
        ->assertSee(route('clinic.queue.index'))
        ->assertSee(route('clinic.appointments.index'))
        ->assertSee('Schedule')
        ->assertSee(route('clinic.settings.index'))
        ->assertDontSee(route('clinic.slots.index'))
        ->assertSee(route('clinic.reports.index'));
});

it('shows nurses clinic links without doctor-only destinations', function () {
    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();

    $this->actingAs($nurse)
        ->get(route('clinic.queue.index'))
        ->assertOk()
        ->assertSee('Queue KPIs')
        ->assertSee('Call next patient')
        ->assertSee('Queue')
        ->assertSee('Appointments')
        ->assertSee('Inventory')
        ->assertSee('Menu')
        ->assertDontSee(route('clinic.users.index'))
        ->assertDontSee(route('clinic.audit.index'))
        ->assertDontSee(route('clinic.settings.index'));
});

it('shows the assigned role in both responsive header positions', function (UserRole $role, string $expectedLabel) {
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();
    if ($role === UserRole::Patient) {
        PatientProfile::query()->create([
            'user_id' => $user->id,
            'student_employee_id' => 'DWCC-ROLE-HEADER-001',
            'contact_number' => '09170000001',
        ]);
    }

    $dashboardRoute = $role === UserRole::SuperAdministrator
        ? 'superadmin.dashboard'
        : 'dashboard';

    $response = $this->actingAs($user)
        ->get(route($dashboardRoute))
        ->assertOk()
        ->assertSee($expectedLabel)
        ->assertSee('aria-label="Current account role"', false);

    expect(substr_count($response->getContent(), 'aria-label="Current account role"'))->toBe(2);
})->with([
    'patient' => [UserRole::Patient, 'Patient'],
    'nurse' => [UserRole::Nurse, 'Nurse'],
    'doctor' => [UserRole::Doctor, 'Doctor'],
    'super administrator' => [UserRole::SuperAdministrator, 'Super Administrator'],
]);
