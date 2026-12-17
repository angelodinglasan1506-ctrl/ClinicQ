<?php

use App\Models\Appointment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows every demo account to sign in with the shared demo password', function (string $email): void {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login'), [
        'email' => $email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));
})->with([
    'super administrator' => 'superadmin@clinicq.com',
    'second doctor (legacy demo email)' => 'admin@clinicq.com',
    'doctor' => 'namedoctor@clinicq.com',
    'first nurse' => 'namenurse@clinicq.com',
    'second nurse' => 'demo.nurse2@clinicq.com',
    'first patient' => 'demo.patient1@clinicq.com',
    'second patient' => 'demo.patient2@clinicq.com',
    'third patient' => 'demo.patient3@clinicq.com',
    'fourth patient' => 'demo.patient4@clinicq.com',
    'fifth patient' => 'demo.patient5@clinicq.com',
    'sixth patient' => 'demo.patient6@clinicq.com',
    'seventh patient' => 'demo.patient7@clinicq.com',
    'eighth patient' => 'demo.patient8@clinicq.com',
    'ninth patient' => 'demo.patient9@clinicq.com',
    'tenth patient' => 'demo.patient10@clinicq.com',
]);

it('seeds distinct patient appointment demos and remains idempotent', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('users', 15);
    $this->assertDatabaseCount('patient_profiles', 10);
    $this->assertDatabaseCount('patient_records', 10);
    $this->assertDatabaseCount('staff_profiles', 4);
    $this->assertDatabaseCount('appointments', 10);
    $this->assertDatabaseCount('queue_records', 10);

    expect(
        Appointment::query()
            ->where('reference', 'like', 'DEMO-APT-%')
            ->distinct('reason')
            ->count('reason'),
    )->toBe(10);

    $this->assertDatabaseHas('users', [
        'email' => 'superadmin@clinicq.com',
        'role' => 'super_administrator',
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'admin@clinicq.com',
        'role' => 'doctor',
        'is_active' => true,
    ]);
});
