<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\PatientProfile;
use App\Models\User;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('sends an in-app and email reminder for a confirmed appointment tomorrow', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-9001',
        'contact_number' => '09170000013',
    ]);
    $slot = AppointmentSlot::query()->create([
        'starts_at' => today()->addDay()->setTime(10, 0),
        'ends_at' => today()->addDay()->setTime(10, 30),
        'capacity' => 1,
        'booked_count' => 1,
        'is_active' => true,
    ]);
    Appointment::query()->create([
        'patient_profile_id' => $profile->id,
        'appointment_slot_id' => $slot->id,
        'reference' => 'APT-TEST-9001',
        'reason' => 'General Consultation',
        'status' => 'confirmed',
    ]);
    Notification::fake();

    $this->artisan('clinicq:send-appointment-reminders')
        ->assertSuccessful();

    Notification::assertSentTo($patient, AppointmentReminderNotification::class);
});
