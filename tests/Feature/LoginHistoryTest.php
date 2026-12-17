<?php

use App\Enums\UserRole;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps the login page focused on sign-in without the role access panel', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Your campus clinic, in one place.')
        ->assertSee('Email address')
        ->assertDontSee('Access by account role')
        ->assertSee('Log in');
});

it('records successful logins with request details', function () {
    $user = User::factory()->create();

    $this->withHeaders(['User-Agent' => 'ClinicQ test browser'])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('login_histories', [
        'user_id' => $user->id,
        'email' => $user->email,
        'event' => 'login',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'ClinicQ test browser',
    ]);
});

it('records failed login attempts without storing the password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'not-the-password',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseHas('login_histories', [
        'user_id' => $user->id,
        'email' => $user->email,
        'event' => 'failed_login',
    ]);
});

it('records logouts against the user who ended the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertDatabaseHas('login_histories', [
        'user_id' => $user->id,
        'email' => $user->email,
        'event' => 'logout',
    ]);
});

it('escapes browser details shown in login history', function () {
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $user = User::factory()->create();
    $userAgent = '<script>alert(1)</script>';

    LoginHistory::query()->create([
        'user_id' => $user->id,
        'event' => 'login',
        'email' => $user->email,
        'user_agent' => $userAgent,
    ]);

    $this->actingAs($superAdministrator)
        ->get(route('superadmin.login-history.index'))
        ->assertOk()
        ->assertSee($userAgent)
        ->assertDontSee($userAgent, false);
});
