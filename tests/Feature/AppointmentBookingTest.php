<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\ClinicClosedDate;
use App\Models\PatientProfile;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('books an available slot and reserves a queue number', function () {
    $this->freezeTime();

    $user = User::factory()->create();
    $user->role = UserRole::Patient;
    $user->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $user->id,
        'student_employee_id' => 'DWCC-2001',
        'contact_number' => '09170000001',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 0,
        'is_active' => true,
    ]);
    Notification::fake();

    $response = $this->actingAs($user)->post(route('appointments.store'), [
        'appointment_slot_id' => $slot->id,
        'reason' => 'Fever',
        'reason_details' => 'Symptoms started yesterday.',
    ]);

    $appointment = Appointment::query()->firstOrFail();
    $response->assertRedirect(route('appointments.index'));
    expect(str_starts_with($appointment->reference, 'APT-'))->toBeTrue();
    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'patient_profile_id' => $profile->id,
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('queue_records', [
        'appointment_id' => $appointment->id,
        'queue_number' => 1,
        'status' => 'waiting',
    ]);
    expect($slot->fresh()->booked_count)->toBe(1);
    Notification::assertSentTo($user, ClinicActivityNotification::class);
});

it('shows available appointment dates and selectable time slots', function () {
    $this->freezeTime();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-BOOKING-DATES-001',
        'contact_number' => '09170000099',
    ]);

    $tomorrow = today()->addDay();
    $firstSlot = AppointmentSlot::query()->create([
        'starts_at' => $tomorrow->copy()->setTime(9, 0),
        'ends_at' => $tomorrow->copy()->setTime(9, 30),
        'capacity' => 3,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    $secondSlot = AppointmentSlot::query()->create([
        'starts_at' => $tomorrow->copy()->setTime(9, 30),
        'ends_at' => $tomorrow->copy()->setTime(10, 0),
        'capacity' => 3,
        'booked_count' => 0,
        'is_active' => true,
    ]);
    $nextDaySlot = AppointmentSlot::query()->create([
        'starts_at' => $tomorrow->copy()->addDay()->setTime(9, 0),
        'ends_at' => $tomorrow->copy()->addDay()->setTime(9, 30),
        'capacity' => 2,
        'booked_count' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($patient)
        ->get(route('appointments.create'))
        ->assertOk()
        ->assertSee('1. Choose a date')
        ->assertSee('2. Choose a time')
        ->assertSee('data-slot-date="'.today()->addDay()->toDateString().'"', false)
        ->assertSee('data-slot-group="'.today()->addDays(2)->toDateString().'"', false)
        ->assertSee('name="appointment_slot_id"', false)
        ->assertSee('value="'.$firstSlot->id.'"', false)
        ->assertSee('value="'.$secondSlot->id.'"', false)
        ->assertSee('value="'.$nextDaySlot->id.'"', false)
        ->assertSee('9:00 AM')
        ->assertSee('2 spots left');
});

it('rejects a booking after a slot reaches capacity without creating a queue record', function () {
    $this->freezeTime();

    $user = User::factory()->create();
    $user->role = UserRole::Patient;
    $user->save();
    PatientProfile::query()->create([
        'user_id' => $user->id,
        'student_employee_id' => 'DWCC-2002',
        'contact_number' => '09170000002',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->addDay()->setTime(9, 0),
        'ends_at' => now()->addDay()->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->post(route('appointments.store'), [
        'appointment_slot_id' => $slot->id,
        'reason' => 'Fever',
    ]);

    $response->assertInvalid(['appointment_slot_id' => 'That appointment time is no longer available.']);
    $this->assertDatabaseCount('appointments', 0);
    $this->assertDatabaseCount('queue_records', 0);
    expect($slot->fresh()->booked_count)->toBe(1);
});

it('rejects appointments on clinic closure dates', function () {
    $this->freezeTime();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-CLOSED-2001',
        'contact_number' => '09170000021',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(9, 0),
        'ends_at' => today()->addDay()->setTime(9, 30),
        'capacity' => 1,
        'booked_count' => 0,
        'is_active' => true,
    ]);
    ClinicClosedDate::query()->create([
        'closed_on' => $slot->starts_at->toDateString(),
        'reason' => 'Campus holiday',
    ]);

    $response = $this->actingAs($patient)->post(route('appointments.store'), [
        'appointment_slot_id' => $slot->id,
        'reason' => 'Fever',
    ]);

    $response->assertInvalid(['appointment_slot_id' => 'The clinic is closed on that date.']);
    $this->assertDatabaseCount('appointments', 0);
    $this->assertDatabaseCount('queue_records', 0);
    expect($slot->fresh()->booked_count)->toBe(0);
});

it('rejects appointments for past time slots', function () {
    $this->freezeTime();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-PAST-2001',
        'contact_number' => '09170000022',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => now()->subHour(),
        'ends_at' => now()->subMinutes(30),
        'capacity' => 1,
        'booked_count' => 0,
        'is_active' => true,
    ]);

    $response = $this->actingAs($patient)->post(route('appointments.store'), [
        'appointment_slot_id' => $slot->id,
        'reason' => 'Fever',
    ]);

    $response->assertInvalid(['appointment_slot_id' => 'That appointment time is no longer available.']);
    $this->assertDatabaseCount('appointments', 0);
    $this->assertDatabaseCount('queue_records', 0);
    expect($slot->fresh()->booked_count)->toBe(0);
});

it('prevents a patient from booking the same slot twice', function () {
    $this->freezeTime();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-DUPLICATE-2001',
        'contact_number' => '09170000023',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(9, 0),
        'ends_at' => today()->addDay()->setTime(9, 30),
        'capacity' => 2,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-DUPLICATE-2001',
        'reason' => 'Fever',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($patient)->post(route('appointments.store'), [
        'appointment_slot_id' => $slot->id,
        'reason' => 'Fever',
    ]);

    $response->assertInvalid(['appointment_slot_id' => 'You already have an appointment for that time.']);
    $this->assertDatabaseCount('appointments', 1);
    $this->assertDatabaseCount('queue_records', 0);
    expect($slot->fresh()->booked_count)->toBe(1);
});
