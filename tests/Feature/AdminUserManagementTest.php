<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows super administrators to assign roles to other accounts', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();

    $response = $this->actingAs($superAdministrator)->put(route('superadmin.users.role.update', $patient), [
        'role' => UserRole::Doctor->value,
    ]);

    $response->assertRedirect();
    expect($patient->fresh()->role)->toBe(UserRole::Doctor);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $superAdministrator->id,
        'action' => 'user.role_updated',
        'subject_id' => $patient->id,
    ]);
});

it('prevents a super administrator from changing their own role', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();

    $response = $this->actingAs($superAdministrator)->put(route('superadmin.users.role.update', $superAdministrator), [
        'role' => UserRole::Patient->value,
    ]);

    $response->assertForbidden();
    expect($superAdministrator->fresh()->role)->toBe(UserRole::SuperAdministrator);
});

it('offers the current access levels without removed roles', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    User::factory()->create();

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.users.index'))
        ->assertOk()
        ->assertSee('Access level')
        ->assertSee('value="patient"', false)
        ->assertSee('value="nurse"', false)
        ->assertSee('value="doctor"', false)
        ->assertSee('value="super_administrator"', false)
        ->assertDontSee('value="administrator"', false)
        ->assertDontSee('value="receptionist"', false);
});
