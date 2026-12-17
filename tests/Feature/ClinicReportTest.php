<?php

use App\Enums\UserRole;
use App\Models\ConsultationRecord;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows report data and neutralizes spreadsheet formulas in CSV exports', function () {
    $doctor = User::factory()->create();
    $doctor->role = UserRole::Doctor;
    $doctor->save();
    $patient = User::factory()->create();
    $patient->role = UserRole::Patient;
    $patient->save();
    $profile = PatientProfile::query()->create([
        'user_id' => $patient->id,
        'student_employee_id' => 'DWCC-7001',
        'contact_number' => '09170000009',
    ]);
    $record = PatientRecord::query()->create([
        'patient_profile_id' => $profile->id,
        'record_number' => 'DWCC-RECORD-7001',
    ]);
    ConsultationRecord::query()->create([
        'patient_record_id' => $record->id,
        'provider_id' => $doctor->id,
        'chief_complaint' => 'Routine consultation',
        'diagnosis' => '=SUM(1+1)',
        'encountered_at' => now(),
    ]);

    $this->actingAs($doctor)
        ->get(route('clinic.reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]))
        ->assertOk()
        ->assertDontSee('Export visits CSV')
        ->assertSee('=SUM(1+1)');

    $export = $this->get(route('clinic.reports.export', ['from' => today()->toDateString(), 'to' => today()->toDateString()]));

    $export->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($export->getContent())->toContain(",'=SUM(1+1)");
});
