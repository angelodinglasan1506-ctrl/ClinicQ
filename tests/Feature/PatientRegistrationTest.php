<?php

use App\Enums\UserRole;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('registers a patient profile without accepting a submitted staff role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'ClinicQ Patient',
        'email' => 'patient@example.test',
        'student_employee_id' => 'DWCC-1001',
        'contact_number' => '09171234567',
        'department' => 'Education',
        'year_level' => 'Year 1',
        'password' => 'abcde1',
        'password_confirmation' => 'abcde1',
        'role' => 'doctor',
    ]);

    $user = User::query()->where('email', 'patient@example.test')->firstOrFail();

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Patient);
    expect($user->password)->not->toBe('abcde1');
    expect(Hash::check('abcde1', $user->password))->toBeTrue();
    $this->assertDatabaseHas('patient_profiles', ['user_id' => $user->id, 'student_employee_id' => 'DWCC-1001']);
    $this->assertDatabaseHas('patient_records', ['patient_profile_id' => $user->patientProfile->id]);
    $this->assertDatabaseHas('login_histories', [
        'user_id' => $user->id,
        'email' => $user->email,
        'event' => 'login',
    ]);
});

it('rejects duplicate registration emails', function () {
    User::factory()->create(['email' => 'existing@example.test']);

    $response = $this->post(route('register.store'), [
        'name' => 'Second Account',
        'email' => 'existing@example.test',
        'student_employee_id' => 'DWCC-1002',
        'contact_number' => '09171234568',
        'password' => 'SecurePassword123',
        'password_confirmation' => 'SecurePassword123',
    ]);

    $response->assertInvalid(['email']);
    $this->assertDatabaseCount('users', 1);
});

it('rejects duplicate student or employee identifiers', function () {
    $existingUser = User::factory()->create();
    PatientProfile::query()->create([
        'user_id' => $existingUser->id,
        'student_employee_id' => 'DWCC-1003',
        'contact_number' => '09171234569',
    ]);

    $response = $this->post(route('register.store'), [
        'name' => 'Second Account',
        'email' => 'second@example.test',
        'student_employee_id' => 'DWCC-1003',
        'contact_number' => '09171234570',
        'password' => 'SecurePassword123',
        'password_confirmation' => 'SecurePassword123',
    ]);

    $response->assertInvalid(['student_employee_id']);
    $this->assertDatabaseCount('users', 1);
});

it('rejects passwords shorter than six characters', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Password Test Account',
        'email' => 'password-test@example.test',
        'student_employee_id' => 'DWCC-PASSWORD-1001',
        'contact_number' => '09171234571',
        'password' => 'a1234',
        'password_confirmation' => 'a1234',
    ]);

    $response->assertInvalid(['password' => 'Password must be at least 6 characters.']);
    $this->assertDatabaseCount('users', 0);
});

it('rejects passwords without a number', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Password Test Account',
        'email' => 'password-no-number@example.test',
        'student_employee_id' => 'DWCC-PASSWORD-1003',
        'contact_number' => '09171234573',
        'password' => 'abcdef',
        'password_confirmation' => 'abcdef',
    ]);

    $response->assertInvalid(['password' => 'Password must include at least one number.']);
    $this->assertDatabaseCount('users', 0);
});

it('rejects contact numbers that are not exactly eleven digits', function (string $contactNumber) {
    $response = $this->post(route('register.store'), [
        'name' => 'Contact Validation Account',
        'email' => 'contact-validation@example.test',
        'student_employee_id' => 'DWCC-CONTACT-1001',
        'contact_number' => $contactNumber,
        'password' => 'abcde1',
        'password_confirmation' => 'abcde1',
    ]);

    $response->assertInvalid([
        'contact_number' => 'Contact number must be exactly 11 digits (0-9).',
    ]);
    $this->assertDatabaseCount('users', 0);
})->with([
    'too short' => '0917123456',
    'too long' => '091712345678',
    'punctuation' => '091-123-4567',
    'letters' => '0917123456a',
]);

it('rejects mismatched password confirmations', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Password Test Account',
        'email' => 'password-confirmation@example.test',
        'student_employee_id' => 'DWCC-PASSWORD-1002',
        'contact_number' => '09171234572',
        'password' => 'SecurePassword123',
        'password_confirmation' => 'SecurePassword124',
    ]);

    $response->assertInvalid(['password']);
    $this->assertDatabaseCount('users', 0);
});
