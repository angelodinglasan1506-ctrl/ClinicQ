<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to login before showing the super administrator dashboard', function () {
    $this->get(route('superadmin.dashboard'))
        ->assertRedirect(route('login'));
});

it('forbids every other role from accessing super administrator controls', function (UserRole $role) {
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    $this->actingAs($user)
        ->get(route('superadmin.dashboard'))
        ->assertForbidden();

    $this->get(route('superadmin.users.index'))
        ->assertForbidden();

    $this->get(route('superadmin.audit.index'))
        ->assertForbidden();

    $this->get(route('superadmin.login-history.index'))
        ->assertForbidden();
})->with([
    'patient' => UserRole::Patient,
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);

it('limits super administrator navigation to account management and access history', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee(route('superadmin.dashboard'))
        ->assertSee(route('superadmin.users.index'))
        ->assertSee(route('superadmin.audit.index'))
        ->assertSee(route('superadmin.login-history.index'))
        ->assertDontSee(route('superadmin.settings.index'))
        ->assertDontSee(route('notifications.index'));
});

it('allows super administrators to assign super administrator access to another account', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $patient = User::factory()->create();

    $this->actingAs($superAdministrator)
        ->put(route('superadmin.users.role.update', $patient), [
            'role' => UserRole::SuperAdministrator->value,
        ])
        ->assertRedirect();

    expect($patient->fresh()->role)->toBe(UserRole::SuperAdministrator);
});

it('bootstraps only the first super administrator from an existing account', function () {
    $firstAccount = User::factory()->create();
    $secondAccount = User::factory()->create();

    $this->artisan('clinicq:assign-super-admin', ['email' => $firstAccount->email])
        ->assertExitCode(0);

    expect($firstAccount->fresh()->role)->toBe(UserRole::SuperAdministrator);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $firstAccount->id,
        'action' => 'super_admin.bootstrapped',
        'subject_id' => $firstAccount->id,
    ]);

    $this->artisan('clinicq:assign-super-admin', ['email' => $secondAccount->email])
        ->assertExitCode(1);

    expect($secondAccount->fresh()->role)->toBe(UserRole::Patient);
});

it('does not allow the general role command to assign super administrator access', function () {
    $user = User::factory()->create();

    $this->artisan('clinicq:assign-role', [
        'email' => $user->email,
        'role' => UserRole::SuperAdministrator->value,
    ])->assertExitCode(2);

    expect($user->fresh()->role)->toBe(UserRole::Patient);
});

it('does not allow the general role command to demote a super administrator', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();

    $this->artisan('clinicq:assign-role', [
        'email' => $superAdministrator->email,
        'role' => UserRole::Doctor->value,
    ])->assertExitCode(1);

    expect($superAdministrator->fresh()->role)->toBe(UserRole::SuperAdministrator);
});

it('does not let the general role command assign the removed administrator role', function () {
    $user = User::factory()->create();

    $this->artisan('clinicq:assign-role', [
        'email' => $user->email,
        'role' => 'administrator',
    ])->assertExitCode(2);

    expect($user->fresh()->role)->toBe(UserRole::Patient);
});

it('records staff role assignments made through the general role command', function () {
    $user = User::factory()->create();

    $this->artisan('clinicq:assign-role', [
        'email' => $user->email,
        'role' => UserRole::Nurse->value,
    ])->assertExitCode(0);

    expect($user->fresh()->role)->toBe(UserRole::Nurse);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.role_updated',
        'subject_type' => User::class,
        'subject_id' => $user->id,
    ]);
});

it('shows account totals and recent activity on the super administrator dashboard', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $account = User::factory()->create();

    AuditLog::query()->create([
        'user_id' => $superAdministrator->id,
        'action' => 'user.role_updated',
        'subject_type' => User::class,
        'subject_id' => $account->id,
        'metadata' => ['from' => 'patient', 'to' => 'nurse'],
    ]);

    LoginHistory::query()->create([
        'user_id' => $account->id,
        'event' => 'login',
        'email' => $account->email,
        'ip_address' => '127.0.0.1',
    ]);

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee('Super administrator dashboard')
        ->assertSee('Total accounts')
        ->assertSee('Successful logins today')
        ->assertSee('Failed logins today')
        ->assertSee('Recent audit activity')
        ->assertSee('Recent login history')
        ->assertSee($account->email)
        ->assertSee('ClinicQ')
        ->assertDontSee('Protected panel')
        ->assertDontSee('Manage accounts')
        ->assertDontSee('<a href="'.route('home').'"', false);
});

it('filters audit history for super administrators', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();

    AuditLog::query()->create(['action' => 'user.role_updated']);
    AuditLog::query()->create(['action' => 'inventory.item_adjusted']);

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.audit.index', ['action' => 'user.role_updated']))
        ->assertOk()
        ->assertSee('user role updated')
        ->assertDontSee('inventory item adjusted');
});

it('filters login history for super administrators', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $user = User::factory()->create();

    LoginHistory::query()->create([
        'user_id' => $user->id,
        'event' => 'failed_login',
        'email' => $user->email,
        'ip_address' => '127.0.0.1',
    ]);
    LoginHistory::query()->create([
        'user_id' => $user->id,
        'event' => 'logout',
        'email' => $user->email,
    ]);

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.login-history.index', [
            'event' => 'failed_login',
            'email' => $user->email,
        ]))
        ->assertOk()
        ->assertSee('failed login')
        ->assertSee($user->email);
});
