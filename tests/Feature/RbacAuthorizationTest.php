<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ConsultationRecord;
use App\Models\InventoryItem;
use App\Models\MedicalDocument;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\QueueRecord;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('enforces the four-role permission matrix without granting system privileges broadly', function (
    UserRole $role,
    bool $canViewClinicalRecords,
    bool $canManageDiagnoses,
    bool $canManageClinicAccounts,
    bool $canManageSystemAccounts,
    bool $canIssueCertificates,
) {
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    expect(Gate::forUser($user)->allows(Permission::ViewClinicalRecords->value))->toBe($canViewClinicalRecords)
        ->and(Gate::forUser($user)->allows(Permission::ManageDiagnosesAndTreatment->value))->toBe($canManageDiagnoses)
        ->and(Gate::forUser($user)->allows(Permission::ManageClinicAccounts->value))->toBe($canManageClinicAccounts)
        ->and(Gate::forUser($user)->allows(Permission::ManageSystemAccounts->value))->toBe($canManageSystemAccounts)
        ->and(Gate::forUser($user)->allows(Permission::IssueMedicalCertificates->value))->toBe($canIssueCertificates);
})->with([
    'patient' => [UserRole::Patient, false, false, false, false, false],
    'nurse' => [UserRole::Nurse, true, false, false, false, false],
    'doctor' => [UserRole::Doctor, true, true, true, false, true],
    'super administrator' => [UserRole::SuperAdministrator, false, false, false, true, false],
]);

it('limits final rejection, nurse rejection requests, and archive access by role', function (
    UserRole $role,
    bool $canReject,
    bool $canRequestRejection,
    bool $canViewRejectionArchive,
) {
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    expect($user->hasPermission(Permission::RejectAppointments))->toBe($canReject)
        ->and($user->hasPermission(Permission::RequestAppointmentRejection))->toBe($canRequestRejection)
        ->and($user->hasPermission(Permission::ViewRejectedAppointmentArchive))->toBe($canViewRejectionArchive);
})->with([
    'patient' => [UserRole::Patient, false, false, false],
    'nurse' => [UserRole::Nurse, false, true, false],
    'doctor' => [UserRole::Doctor, true, false, true],
    'super administrator' => [UserRole::SuperAdministrator, false, false, false],
]);

it('denies permissions to authenticated accounts without an assigned role', function () {
    $user = User::factory()->create();

    expect($user->hasPermission(Permission::ManageOwnNotifications))->toBeFalse();

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertForbidden();
});

it('allows nurses to save nursing assessments but rejects physician-only fields', function () {
    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-RBAC-1001',
        'contact_number' => '09170000101',
    ]);
    $patientRecord = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RBAC-RECORD-1001',
    ]);
    $queueRecord = QueueRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'queue_date' => today(),
        'queue_number' => 1,
        'status' => 'in_consultation',
    ]);
    Notification::fake();

    $this->actingAs($nurse)
        ->post(route('clinic.records.store', $queueRecord), [
            'chief_complaint' => 'Headache',
            'diagnosis' => 'Nurse must not write this diagnosis',
        ])
        ->assertInvalid('diagnosis');

    $this->assertDatabaseCount('consultation_records', 0);

    $this->post(route('clinic.records.store', $queueRecord), [
        'chief_complaint' => 'Headache',
        'nursing_assessment' => 'Patient reports pain, vitals recorded.',
        'pulse_rate' => 78,
    ])->assertRedirect(route('clinic.queue.index'));

    $this->assertDatabaseHas('consultation_records', [
        'patient_record_id' => $patientRecord->id,
        'provider_id' => $nurse->id,
        'nursing_assessment' => 'Patient reports pain, vitals recorded.',
        'diagnosis' => null,
    ]);
    Notification::assertSentTo($patient, ClinicActivityNotification::class);
});

it('allows doctors to create active patient accounts with protected profiles and audit entries', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();

    $this->actingAs($doctor)
        ->post(route('clinic.users.store'), [
            'name' => 'Clinic Patient',
            'email' => 'clinic-patient@example.test',
            'role' => UserRole::Patient->value,
            'password' => 'abcde1',
            'password_confirmation' => 'abcde1',
            'student_employee_id' => 'DWCC-RBAC-1007',
            'contact_number' => '09170000107',
            'department' => 'Education',
            'year_level' => 'Year 2',
        ])
        ->assertRedirect(route('clinic.users.index'));

    $createdUser = User::query()->where('email', 'clinic-patient@example.test')->firstOrFail();
    $profile = PatientProfile::query()->whereBelongsTo($createdUser)->firstOrFail();

    expect($createdUser->role)->toBe(UserRole::Patient)
        ->and($createdUser->is_active)->toBeTrue();

    $this->assertDatabaseHas('patient_records', [
        'patient_profile_id' => $profile->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $doctor->id,
        'action' => 'clinic.user_created',
        'subject_id' => $createdUser->id,
    ]);
});

it('rejects weak passwords and invalid contact numbers when doctors create patient accounts', function (
    array $overrides,
    string $field,
    string $message,
) {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $payload = array_merge([
        'name' => 'Invalid Clinic Patient',
        'email' => 'invalid-clinic-patient@example.test',
        'role' => UserRole::Patient->value,
        'password' => 'abcde1',
        'password_confirmation' => 'abcde1',
        'student_employee_id' => 'DWCC-RBAC-INVALID-1001',
        'contact_number' => '09170000109',
    ], $overrides);

    $this->actingAs($doctor)
        ->post(route('clinic.users.store'), $payload)
        ->assertInvalid([$field => $message]);

    $this->assertDatabaseMissing('users', ['email' => 'invalid-clinic-patient@example.test']);
})->with([
    'password without a number' => [
        ['password' => 'abcdef', 'password_confirmation' => 'abcdef'],
        'password',
        'Password must include at least one number.',
    ],
    'password shorter than six characters' => [
        ['password' => 'a1234', 'password_confirmation' => 'a1234'],
        'password',
        'Password must be at least 6 characters.',
    ],
    'contact number with punctuation' => [
        ['contact_number' => '091-700-0109'],
        'contact_number',
        'Contact number must be exactly 11 digits (0-9).',
    ],
    'contact number with wrong length' => [
        ['contact_number' => '0917000109'],
        'contact_number',
        'Contact number must be exactly 11 digits (0-9).',
    ],
]);

it('allows doctors to manage the inventory catalog while nurses can only record stock movements', function () {
    $nurse = User::factory()->create();
    $nurse->role = UserRole::Nurse;
    $nurse->save();
    $item = InventoryItem::query()->create([
        'sku' => 'RBAC-NURSE-STOCK',
        'name' => 'Nursing stock item',
        'category' => 'Supply',
        'unit' => 'boxes',
        'quantity' => 8,
        'minimum_stock' => 2,
    ]);

    $this->actingAs($nurse)
        ->get(route('clinic.inventory.index'))
        ->assertOk()
        ->assertDontSee('Add inventory item')
        ->assertSee('View and record stock');

    $this->get(route('clinic.inventory.edit', $item))
        ->assertOk()
        ->assertSee('Record stock movement')
        ->assertDontSee('Save details')
        ->assertDontSee('Archive item');

    $this->post(route('clinic.inventory.movements.store', $item), [
        'type' => 'stock_in',
        'quantity' => 3,
        'notes' => 'Nursing restock',
    ])->assertRedirect();

    $this->assertDatabaseHas('inventory_items', [
        'id' => $item->id,
        'quantity' => 11,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $nurse->id,
        'action' => 'inventory.stock_moved',
        'subject_id' => $item->id,
    ]);

    $this->post(route('clinic.inventory.store'), [
            'sku' => 'RBAC-NURSE-ITEM',
            'name' => 'Unauthorized catalog entry',
            'category' => 'Supply',
            'unit' => 'boxes',
            'quantity' => 1,
            'minimum_stock' => 0,
        ])
        ->assertForbidden();

    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $this->actingAs($doctor)
        ->get(route('clinic.inventory.index'))
        ->assertOk();

    $this->post(route('clinic.inventory.store'), [
        'sku' => 'RBAC-DOCTOR-ITEM',
        'name' => 'Doctor catalog entry',
        'category' => 'Supply',
        'unit' => 'boxes',
        'quantity' => 1,
        'minimum_stock' => 0,
    ])->assertRedirect();

    $this->assertDatabaseHas('inventory_items', ['sku' => 'RBAC-DOCTOR-ITEM']);
    $this->assertDatabaseMissing('inventory_items', ['sku' => 'RBAC-NURSE-ITEM']);
});

it('forbids super administrators from directly opening clinical records', function (UserRole $role) {
    $owner = User::factory()->create();
    $profile = PatientProfile::query()->create([
        'user_id' => $owner->id,
        'student_employee_id' => 'DWCC-RBAC-1002-'.$role->value,
        'contact_number' => '09170000102',
    ]);
    $patientRecord = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RBAC-RECORD-1002-'.$role->value,
    ]);
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    $this->actingAs($user)
        ->get(route('clinic.records.show', $patientRecord))
        ->assertForbidden();
})->with(['super administrator' => UserRole::SuperAdministrator]);

it('shows clinical diagnoses in doctor reports and exports', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $patient = User::factory()->create();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-RBAC-1003',
        'contact_number' => '09170000103',
    ]);
    $patientRecord = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RBAC-RECORD-1003',
    ]);
    ConsultationRecord::query()->create([
        'patient_record_id' => $patientRecord->id,
        'provider_id' => $doctor->id,
        'chief_complaint' => 'Confidential complaint',
        'diagnosis' => 'Confidential diagnosis',
        'clinical_notes' => 'Confidential private note',
        'encountered_at' => now(),
    ]);
    $this->actingAs($doctor)
        ->get(route('clinic.reports.index'))
        ->assertOk()
        ->assertSee('Confidential diagnosis')
        ->assertDontSee('Confidential private note');

    $export = $this->get(route('clinic.reports.export'))->assertOk();

    expect($export->getContent())
        ->toContain('Diagnosis')
        ->toContain('Confidential diagnosis');
});

it('restricts role assignment and account creation to the super administrator', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $newUserPayload = [
        'name' => 'Elevated Account',
        'email' => 'elevated@example.test',
        'role' => UserRole::SuperAdministrator->value,
        'password' => 'DemoPassword123!',
        'password_confirmation' => 'DemoPassword123!',
    ];

    $this->actingAs($doctor)
        ->post(route('clinic.users.store'), $newUserPayload)
        ->assertInvalid('role');
    $this->put(route('superadmin.users.role.update', $doctor), [
        'role' => UserRole::SuperAdministrator->value,
    ])->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'elevated@example.test']);

    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $this->actingAs($superAdministrator)
        ->post(route('superadmin.users.store'), $newUserPayload)
        ->assertRedirect(route('superadmin.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'elevated@example.test',
        'role' => UserRole::SuperAdministrator->value,
        'is_active' => true,
    ]);
});

it('deactivates accounts and rejects their existing authenticated sessions', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();

    $this->actingAs($doctor)
        ->patch(route('clinic.users.activation.update', $patient), ['is_active' => false])
        ->assertRedirect(route('clinic.users.index'));

    $this->assertDatabaseHas('users', ['id' => $patient->id, 'is_active' => false]);
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $doctor->id,
        'action' => 'clinic.user_deactivated',
        'subject_id' => $patient->id,
    ]);

    $this->actingAs($patient->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $patient->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseHas('login_histories', [
        'user_id' => $patient->id,
        'event' => 'failed_login',
    ]);
});

it('expires an authenticated session after the configured idle lifetime', function () {
    config(['session.driver' => 'database']);
    config(['session.lifetime' => 1]);
    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();

    $this->post(route('login.store'), [
        'email' => $superAdministrator->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('sessions', ['user_id' => $superAdministrator->id]);
    DB::table('sessions')
        ->where('user_id', $superAdministrator->id)
        ->update(['last_activity' => now()->subMinutes(2)->getTimestamp()]);
    Auth::forgetGuards();
    $this->app['session']->forgetDrivers();
    $this->app->forgetInstance('session.store');

    $this->get(route('superadmin.dashboard'))
        ->assertRedirect(route('login'));
});

it('lets only super administrators change system settings and enforces the changes', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $this->actingAs($doctor)
        ->get(route('superadmin.settings.index'))
        ->assertForbidden();

    $superAdministrator = User::factory()->create();
    $superAdministrator->role = UserRole::SuperAdministrator;
    $superAdministrator->save();
    $this->actingAs($superAdministrator)
        ->put(route('superadmin.settings.update'), [
            'registration_enabled' => false,
            'appointment_booking_enabled' => false,
        ])
        ->assertRedirect();

    expect(SystemSetting::isEnabled('registration_enabled'))->toBeFalse()
        ->and(SystemSetting::isEnabled('appointment_booking_enabled'))->toBeFalse();

    Auth::logout();
    $this->get(route('register'))->assertForbidden();

    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $this->actingAs($patient)
        ->get(route('appointments.create'))
        ->assertForbidden();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $superAdministrator->id,
        'action' => 'system.settings_updated',
    ]);
});

it('limits the doctor audit view to operational events', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    AuditLog::query()->create(['action' => 'inventory.stock_moved', 'metadata' => ['quantity' => 2]]);
    AuditLog::query()->create(['action' => 'patient_record.viewed', 'metadata' => ['record_number' => 'PRIVATE']]);
    AuditLog::query()->create(['action' => 'consultation.recorded', 'metadata' => ['diagnosis' => 'PRIVATE']]);

    $this->actingAs($doctor)
        ->get(route('clinic.audit.index'))
        ->assertOk()
        ->assertSee('inventory stock moved')
        ->assertDontSee('patient record viewed')
        ->assertDontSee('consultation recorded')
        ->assertDontSee('PRIVATE');
});

it('does not let patients open another patient’s medical document', function () {
    $owner = User::factory()->create();
    $owner->role = UserRole::Patient;
    $owner->save();
    $ownerProfile = PatientProfile::query()->create([
        'user_id' => $owner->id,
        'student_employee_id' => 'DWCC-RBAC-1005',
        'contact_number' => '09170000105',
    ]);
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $document = MedicalDocument::query()->create([
        'patient_profile_id' => $ownerProfile->id,
        'issued_by' => $doctor->id,
        'reference' => 'DWCC-RBAC-DOC-1005',
        'verification_token' => str_repeat('r', 48),
        'type' => 'clinic_pass',
        'issued_at' => now(),
    ]);
    $otherPatient = User::factory()->create();
    $otherPatient->role = UserRole::Patient;
    $otherPatient->save();
    PatientProfile::query()->create([
        'user_id' => $otherPatient->id,
        'student_employee_id' => 'DWCC-RBAC-1006',
        'contact_number' => '09170000106',
    ]);

    $this->actingAs($otherPatient)
        ->get(route('medical-documents.show', $document))
        ->assertForbidden();
});

it('allows patients to update only their own profile fields without changing their role', function () {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-RBAC-1008',
        'contact_number' => '09170000108',
    ]);

    $this->actingAs($patient)
        ->put(route('profile.update'), [
            'name' => 'Updated Patient',
            'email' => 'updated-patient@example.test',
            'student_employee_id' => $profile->student_employee_id,
            'contact_number' => '09170000999',
            'department' => 'Science',
            'year_level' => 'Year 3',
            'role' => UserRole::Doctor->value,
        ])
        ->assertRedirect(route('profile.edit'));

    expect($patient->fresh()->name)->toBe('Updated Patient')
        ->and($patient->fresh()->email)->toBe('updated-patient@example.test')
        ->and($patient->fresh()->role)->toBe(UserRole::Patient)
        ->and($profile->fresh()->contact_number)->toBe('09170000999');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $patient->id,
        'action' => 'patient.profile_updated',
        'subject_id' => $patient->id,
    ]);
});

it('rejects profile contact numbers that are not exactly eleven digits', function (string $contactNumber) {
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-RBAC-1009',
        'contact_number' => '09170000110',
    ]);

    $this->actingAs($patient)
        ->put(route('profile.update'), [
            'name' => $patient->name,
            'email' => $patient->email,
            'student_employee_id' => $profile->student_employee_id,
            'contact_number' => $contactNumber,
        ])
        ->assertInvalid([
            'contact_number' => 'Contact number must be exactly 11 digits (0-9).',
        ]);

    expect($profile->fresh()->contact_number)->toBe('09170000110');
})->with([
    'too short' => '0917000110',
    'punctuation' => '091-700-00110',
    'letters' => '0917000011a',
]);
