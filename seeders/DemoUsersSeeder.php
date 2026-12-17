<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\ClinicClosedDate;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\QueueCounter;
use App\Models\QueueRecord;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUsersSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PASSWORD = 'password';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo accounts can only be seeded in local or testing environments.');
        }

        $doctor = $this->upsertDemoUser(
            'namedoctor@clinicq.com',
            'Dr. Demo Doctor',
            UserRole::Doctor,
            'doctor@clinicq.test',
        );
        $this->upsertStaffProfile($doctor, 'DEMO-DOCTOR-001', 'Doctor');

        $nurses = [
            [
                'email' => 'namenurse@clinicq.com',
                'name' => 'Nurse Demo',
                'employee_id' => 'DEMO-NURSE-001',
                'legacy_email' => 'nurse@clinicq.test',
            ],
            [
                'email' => 'demo.nurse2@clinicq.com',
                'name' => 'Nurse Demo Two',
                'employee_id' => 'DEMO-NURSE-002',
                'legacy_email' => null,
            ],
        ];

        foreach ($nurses as $nurseData) {
            $nurse = $this->upsertDemoUser(
                $nurseData['email'],
                $nurseData['name'],
                UserRole::Nurse,
                $nurseData['legacy_email'],
            );
            $this->upsertStaffProfile($nurse, $nurseData['employee_id'], 'Nurse');
        }

        $secondDoctor = $this->upsertDemoUser(
            'admin@clinicq.com',
            'Dr. Demo Doctor Two',
            UserRole::Doctor,
        );
        $this->upsertStaffProfile($secondDoctor, 'DEMO-DOCTOR-002', 'Doctor');

        $this->upsertDemoUser(
            'superadmin@clinicq.com',
            'Demo Super Administrator',
            UserRole::SuperAdministrator,
        );

        $patients = [
            [
                'email' => 'demo.patient1@clinicq.com',
                'legacy_email' => 'patient@clinicq.test',
                'name' => 'Demo Patient One',
                'student_employee_id' => 'DEMO-STUDENT-001',
                'contact_number' => '09000000001',
                'record_number' => 'DEMO-RECORD-001',
                'department' => 'Education',
                'year_level' => 'Year 1',
                'reason' => 'General health check',
                'reason_details' => 'Routine wellness check.',
            ],
            [
                'email' => 'demo.patient2@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Two',
                'student_employee_id' => 'DEMO-STUDENT-002',
                'contact_number' => '09000000002',
                'record_number' => 'DEMO-RECORD-002',
                'department' => 'Education',
                'year_level' => 'Year 2',
                'reason' => 'Headache and fever',
                'reason_details' => 'Assessment for a recent headache and low-grade fever.',
            ],
            [
                'email' => 'demo.patient3@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Three',
                'student_employee_id' => 'DEMO-STUDENT-003',
                'contact_number' => '09000000003',
                'record_number' => 'DEMO-RECORD-003',
                'department' => 'Arts and Sciences',
                'year_level' => 'Year 3',
                'reason' => 'Minor wound care',
                'reason_details' => 'Cleaning and dressing for a minor cut.',
            ],
            [
                'email' => 'demo.patient4@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Four',
                'student_employee_id' => 'DEMO-STUDENT-004',
                'contact_number' => '09000000004',
                'record_number' => 'DEMO-RECORD-004',
                'department' => 'Business',
                'year_level' => 'Year 4',
                'reason' => 'Blood pressure follow-up',
                'reason_details' => 'Follow-up blood pressure check.',
            ],
            [
                'email' => 'demo.patient5@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Five',
                'student_employee_id' => 'DEMO-STUDENT-005',
                'contact_number' => '09000000005',
                'record_number' => 'DEMO-RECORD-005',
                'department' => 'Education',
                'year_level' => 'Year 2',
                'reason' => 'Medication review',
                'reason_details' => 'Review of current medication and refill questions.',
            ],
            [
                'email' => 'demo.patient6@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Six',
                'student_employee_id' => 'DEMO-STUDENT-006',
                'contact_number' => '09000000006',
                'record_number' => 'DEMO-RECORD-006',
                'department' => 'Business',
                'year_level' => 'Year 1',
                'reason' => 'Ankle pain after sports',
                'reason_details' => 'Assessment requested for ankle pain after a campus sports activity.',
            ],
            [
                'email' => 'demo.patient7@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Seven',
                'student_employee_id' => 'DEMO-STUDENT-007',
                'contact_number' => '09000000007',
                'record_number' => 'DEMO-RECORD-007',
                'department' => 'Education',
                'year_level' => 'Year 3',
                'reason' => 'Seasonal allergy symptoms',
                'reason_details' => 'Consultation for recurring sneezing and nasal irritation.',
            ],
            [
                'email' => 'demo.patient8@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Eight',
                'student_employee_id' => 'DEMO-STUDENT-008',
                'contact_number' => '09000000008',
                'record_number' => 'DEMO-RECORD-008',
                'department' => 'Arts and Sciences',
                'year_level' => 'Year 2',
                'reason' => 'Sore throat and cough',
                'reason_details' => 'Assessment requested for a sore throat and persistent cough.',
            ],
            [
                'email' => 'demo.patient9@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Nine',
                'student_employee_id' => 'DEMO-STUDENT-009',
                'contact_number' => '09000000009',
                'record_number' => 'DEMO-RECORD-009',
                'department' => 'Business',
                'year_level' => 'Year 4',
                'reason' => 'Eye irritation',
                'reason_details' => 'Consultation for mild eye irritation after extended screen use.',
            ],
            [
                'email' => 'demo.patient10@clinicq.com',
                'legacy_email' => null,
                'name' => 'Demo Patient Ten',
                'student_employee_id' => 'DEMO-STUDENT-010',
                'contact_number' => '09000000010',
                'record_number' => 'DEMO-RECORD-010',
                'department' => 'Education',
                'year_level' => 'Year 4',
                'reason' => 'General wellness follow-up',
                'reason_details' => 'Follow-up appointment to review general wellness and health questions.',
            ],
        ];

        foreach ($patients as $index => $patientData) {
            $patient = $this->upsertDemoUser(
                $patientData['email'],
                $patientData['name'],
                UserRole::Patient,
                $patientData['legacy_email'],
            );
            $patientProfile = PatientProfile::query()->updateOrCreate(
                ['user_id' => $patient->id],
                [
                    'student_employee_id' => $patientData['student_employee_id'],
                    'contact_number' => $patientData['contact_number'],
                    'department' => $patientData['department'],
                    'year_level' => $patientData['year_level'],
                ],
            );
            PatientRecord::query()->updateOrCreate(
                ['patient_profile_id' => $patientProfile->id],
                ['record_number' => $patientData['record_number']],
            );

            $this->upsertDemoAppointment(
                $patientProfile,
                sprintf('DEMO-APT-%03d', $index + 1),
                $patientData['reason'],
                $patientData['reason_details'],
            );
        }
    }

    private function upsertDemoUser(
        string $email,
        string $name,
        UserRole $role,
        ?string $legacyEmail = null,
    ): User {
        $user = User::query()->where('email', $email)->first();

        if ($user === null && $legacyEmail !== null) {
            $user = User::query()->where('email', $legacyEmail)->first();
        }

        if ($user === null && $role === UserRole::SuperAdministrator) {
            $user = User::query()->where('role', $role->value)->orderBy('id')->first();
        }

        $user ??= new User();

        if ($user->exists && $user->role !== null && $user->role !== $role) {
            throw new RuntimeException("The demo email {$email} is already assigned to another role.");
        }

        $user->name = $name;
        $user->email = $email;
        $user->password = self::PASSWORD;
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function upsertStaffProfile(User $user, string $employeeId, string $position): void
    {
        StaffProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'employee_id' => $employeeId,
                'position' => $position,
                'department' => 'DWCC Clinic',
            ],
        );
    }

    private function upsertDemoAppointment(
        PatientProfile $patientProfile,
        string $reference,
        string $reason,
        string $reasonDetails,
    ): void {
        $appointment = Appointment::query()->where('reference', $reference)->first();

        if ($appointment !== null) {
            $appointment->update([
                'reason' => $reason,
                'reason_details' => $reasonDetails,
            ]);

            return;
        }

        $slot = AppointmentSlot::query()
            ->where('is_active', true)
            ->where('starts_at', '>', now())
            ->whereColumn('booked_count', '<', 'capacity')
            ->whereNotIn(
                'id',
                Appointment::query()
                    ->where('reference', 'like', 'DEMO-APT-%')
                    ->select('appointment_slot_id'),
            )
            ->whereNotIn(
                DB::raw('DATE(starts_at)'),
                ClinicClosedDate::query()->select('closed_on'),
            )
            ->orderBy('starts_at')
            ->first();

        if ($slot === null) {
            throw new RuntimeException('No available future appointment slots exist for demo appointments.');
        }

        DB::transaction(function () use ($patientProfile, $reason, $reasonDetails, $reference, $slot): void {
            $slot = AppointmentSlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();

            if (! $slot->is_active || $slot->starts_at->isPast() || $slot->booked_count >= $slot->capacity) {
                throw new RuntimeException('The selected demo appointment slot is no longer available.');
            }

            $slot->increment('booked_count');
            $queueNumber = QueueCounter::nextNumberFor($slot->starts_at);
            $appointment = Appointment::query()->create([
                'patient_profile_id' => $patientProfile->id,
                'appointment_slot_id' => $slot->id,
                'reference' => $reference,
                'reason' => $reason,
                'reason_details' => $reasonDetails,
                'status' => 'pending',
            ]);

            QueueRecord::query()->create([
                'appointment_id' => $appointment->id,
                'patient_profile_id' => $patientProfile->id,
                'queue_date' => $slot->starts_at->toDateString(),
                'queue_number' => $queueNumber,
                'status' => 'waiting',
            ]);
        }, 3);
    }
}
