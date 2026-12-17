<?php

namespace App\Enums;

enum UserRole: string
{
    case Patient = 'patient';
    case Nurse = 'nurse';
    case Doctor = 'doctor';
    case SuperAdministrator = 'super_administrator';

    public function isClinicStaff(): bool
    {
        return in_array($this, [self::Nurse, self::Doctor], true);
    }

    public function canManageClinic(): bool
    {
        return in_array($this, [self::Nurse, self::Doctor], true);
    }

    public function canManageClinicalRecords(): bool
    {
        return in_array($this, [
            self::Nurse,
            self::Doctor,
        ], true);
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Patient => [
                Permission::ManageOwnProfile,
                Permission::ViewOwnAppointments,
                Permission::BookAppointments,
                Permission::CancelOwnAppointments,
                Permission::ViewOwnQueue,
                Permission::ViewOwnClinicalHistory,
                Permission::ViewOwnDocuments,
                Permission::ManageOwnNotifications,
            ],
            self::Nurse => [
                Permission::ViewClinicAppointments,
                Permission::ReviewAppointments,
                Permission::RequestAppointmentRejection,
                Permission::CheckInPatients,
                Permission::ViewClinicQueue,
                Permission::ManageQueue,
                Permission::RegisterWalkIns,
                Permission::ViewClinicalRecords,
                Permission::RecordVitals,
                Permission::RecordNursingAssessments,
                Permission::IssueClinicPasses,
                Permission::ManageInventory,
                Permission::ManageOwnNotifications,
            ],
            self::Doctor => [
                Permission::ViewClinicAppointments,
                Permission::ReviewAppointments,
                Permission::RejectAppointments,
                Permission::ViewRejectedAppointmentArchive,
                Permission::CheckInPatients,
                Permission::ViewClinicQueue,
                Permission::ManageQueue,
                Permission::RegisterWalkIns,
                Permission::ViewClinicalRecords,
                Permission::RecordVitals,
                Permission::RecordNursingAssessments,
                Permission::RecordConsultations,
                Permission::ManageDiagnosesAndTreatment,
                Permission::IssueClinicPasses,
                Permission::IssueMedicalCertificates,
                Permission::ManageInventory,
                Permission::ManageInventoryCatalog,
                Permission::ManageClinicSchedules,
                Permission::ManageClinicAccounts,
                Permission::ManageClinicSettings,
                Permission::ViewOperationalReports,
                Permission::ViewClinicalReports,
                Permission::ManageOwnNotifications,
                Permission::ViewClinicAuditLogs,
            ],
            self::SuperAdministrator => [
                Permission::ManageSystemAccounts,
                Permission::ManageSystemSettings,
                Permission::ViewSystemAuditLogs,
                Permission::ViewLoginHistory,
                Permission::ManageOwnNotifications,
            ],
        };
    }
}
