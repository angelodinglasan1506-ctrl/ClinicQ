<?php

use App\Enums\UserRole;
use App\Models\AppointmentSlot;
use App\Models\ClinicSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows doctors to generate recurring appointment slots from a clinic schedule', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $dayOfWeek = today()->addDay()->dayOfWeekIso;

    $response = $this->actingAs($doctor)->post(route('clinic.settings.schedules.store'), [
        'day_of_week' => $dayOfWeek,
        'opens_at' => '08:00',
        'closes_at' => '10:00',
        'slot_duration_minutes' => 30,
        'capacity' => 2,
    ]);

    $response->assertRedirect();
    $schedule = ClinicSchedule::query()->where('day_of_week', $dayOfWeek)->firstOrFail();
    expect(AppointmentSlot::query()->where('clinic_schedule_id', $schedule->id)->count())->toBeGreaterThan(0);
    $this->assertDatabaseHas('appointment_slots', [
        'clinic_schedule_id' => $schedule->id,
        'capacity' => 2,
    ]);
});

it('combines clinic settings and appointment slots on the schedule page', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $startsAt = now()->addDays(3)->setTime(8, 0);

    $this->actingAs($doctor)
        ->get(route('clinic.settings.index'))
        ->assertOk()
        ->assertSee('Schedule and clinic closures')
        ->assertSee('Appointment slots')
        ->assertSee('Create slot')
        ->assertSee(route('clinic.slots.store'));

    $this->post(route('clinic.slots.store'), [
        'starts_at' => $startsAt->format('Y-m-d\TH:i'),
        'ends_at' => $startsAt->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
        'capacity' => 3,
    ])->assertRedirect(route('clinic.settings.index').'#slots');

    $this->assertDatabaseHas('appointment_slots', [
        'starts_at' => $startsAt->toDateTimeString(),
        'capacity' => 3,
    ]);

    $this->get(route('clinic.slots.index'))
        ->assertRedirect(route('clinic.settings.index').'#slots');
});
