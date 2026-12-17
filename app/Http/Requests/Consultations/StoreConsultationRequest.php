<?php

namespace App\Http\Requests\Consultations;

use App\Enums\Permission;
use App\Models\ConsultationRecord;
use App\Models\QueueRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $queueRecord = $this->route('queueRecord');

        return $queueRecord instanceof QueueRecord
            && ($this->user()?->can('create', [ConsultationRecord::class, $queueRecord]) ?? false);
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'nursing_assessment' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::RecordNursingAssessments) ?? false)),
                'nullable',
                'string',
                'max:5000',
            ],
            'diagnosis' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::ManageDiagnosesAndTreatment) ?? false)),
                'nullable',
                'string',
                'max:2000',
            ],
            'treatment' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::ManageDiagnosesAndTreatment) ?? false)),
                'nullable',
                'string',
                'max:2000',
            ],
            'medications' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::ManageDiagnosesAndTreatment) ?? false)),
                'nullable',
                'string',
                'max:5000',
            ],
            'clinical_notes' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::ManageDiagnosesAndTreatment) ?? false)),
                'nullable',
                'string',
                'max:5000',
            ],
            'follow_up_instructions' => [
                Rule::prohibitedIf(! ($this->user()?->hasPermission(Permission::ManageDiagnosesAndTreatment) ?? false)),
                'nullable',
                'string',
                'max:2000',
            ],
            'temperature_celsius' => ['nullable', 'numeric', 'between:25,45'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'pulse_rate' => ['nullable', 'integer', 'between:20,250'],
            'respiratory_rate' => ['nullable', 'integer', 'between:5,80'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:50,100'],
        ];
    }
}
