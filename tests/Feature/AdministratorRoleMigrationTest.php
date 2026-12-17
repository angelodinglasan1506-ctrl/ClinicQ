<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('converts existing clinic administrator accounts to doctors and preserves existing doctors', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();

    $formerAdministrator = User::factory()->create();
    DB::table('users')
        ->where('id', $formerAdministrator->id)
        ->update(['role' => 'administrator']);
    DB::table('staff_profiles')->insert([
        'user_id' => $formerAdministrator->id,
        'employee_id' => 'LEGACY-ADMIN-001',
        'position' => 'Administrator',
        'department' => 'DWCC Clinic',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_17_162820_merge_administrator_role_into_doctor.php');
    $migration->up();

    $this->assertDatabaseHas('users', [
        'id' => $formerAdministrator->id,
        'role' => UserRole::Doctor->value,
    ]);
    $this->assertDatabaseHas('staff_profiles', [
        'user_id' => $formerAdministrator->id,
        'position' => 'Doctor',
    ]);
    expect($doctor->fresh()->role)->toBe(UserRole::Doctor);
});
