<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\PatientRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatientRecordController extends Controller
{
    public function own(Request $request): View
    {
        $patientProfile = $request->user()->patientProfile;
        abort_if($patientProfile === null, 404);

        $patientRecord = $patientProfile->patientRecord()
            ->with('consultations:id,patient_record_id,encountered_at,chief_complaint')
            ->firstOrFail();

        Gate::authorize('view', $patientRecord);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'patient_record.viewed',
            'subject_type' => PatientRecord::class,
            'subject_id' => $patientRecord->id,
            'metadata' => [],
        ]);

        return view('records.patient', ['patientRecord' => $patientRecord]);
    }

    public function show(PatientRecord $patientRecord, Request $request): View
    {
        Gate::authorize('view', $patientRecord);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'patient_record.viewed',
            'subject_type' => PatientRecord::class,
            'subject_id' => $patientRecord->id,
            'metadata' => [],
        ]);

        $consultations = $request->user()->hasPermission(Permission::ManageDiagnosesAndTreatment)
            ? $patientRecord->consultations()
            : $patientRecord->consultations()->select([
                'id',
                'patient_record_id',
                'provider_id',
                'encountered_at',
                'chief_complaint',
                'nursing_assessment',
            ]);

        return view('clinic.records.show', [
            'patientRecord' => $patientRecord->load([
                'patientProfile.user',
            ])->setRelation('consultations', $consultations
                ->with(['provider', 'vitalSigns'])
                ->latest('encountered_at')
                ->get()),
        ]);
    }
}
