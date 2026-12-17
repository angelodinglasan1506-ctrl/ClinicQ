<?php

namespace App\Enums;

enum Permission: string
{
    case ManageOwnProfile = 'profile.manage-own';
    case ViewOwnAppointments = 'appointments.view-own';
    case BookAppointments = 'appointments.book';
    case CancelOwnAppointments = 'appointments.cancel-own';
    case ViewClinicAppointments = 'appointments.view-clinic';
    case ReviewAppointments = 'appointments.review';
    case RejectAppointments = 'appointments.reject';
    case RequestAppointmentRejection = 'appointments.rejection-request';
    case ViewRejectedAppointmentArchive = 'appointments.archive-rejected';
    case CheckInPatients = 'appointments.check-in';
    case ViewOwnQueue = 'queue.view-own';
    case ViewClinicQueue = 'queue.view-clinic';
    case ManageQueue = 'queue.manage';
    case RegisterWalkIns = 'queue.register-walk-ins';
    case ViewOwnClinicalHistory = 'records.view-own';
    case ViewClinicalRecords = 'records.view-clinical';
    case RecordVitals = 'clinical.record-vitals';
    case RecordNursingAssessments = 'clinical.record-nursing-assessments';
    case RecordConsultations = 'clinical.record-consultations';
    case ManageDiagnosesAndTreatment = 'clinical.manage-diagnoses-and-treatment';
    case ViewOwnDocuments = 'documents.view-own';
    case IssueClinicPasses = 'documents.issue-clinic-passes';
    case IssueMedicalCertificates = 'documents.issue-medical-certificates';
    case ManageInventory = 'inventory.manage';
    case ManageInventoryCatalog = 'inventory.catalog.manage';
    case ManageClinicSchedules = 'clinic.schedules.manage';
    case ManageClinicAccounts = 'accounts.manage-clinic';
    case ManageSystemAccounts = 'accounts.manage-system';
    case ManageClinicSettings = 'clinic.settings.manage';
    case ManageSystemSettings = 'system.settings.manage';
    case ViewOperationalReports = 'reports.view-operational';
    case ViewClinicalReports = 'reports.view-clinical';
    case ManageOwnNotifications = 'notifications.manage-own';
    case ViewClinicAuditLogs = 'audit.view-clinic';
    case ViewSystemAuditLogs = 'audit.view-system';
    case ViewLoginHistory = 'audit.view-login-history';
}
