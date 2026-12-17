<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['patient_record_id', 'appointment_id', 'provider_id', 'chief_complaint', 'nursing_assessment', 'diagnosis', 'treatment', 'medications', 'clinical_notes', 'follow_up_instructions', 'encountered_at'])]
class ConsultationRecord extends Model
{
    protected function casts(): array
    {
        return [
            'encountered_at' => 'datetime',
        ];
    }

    public function patientRecord(): BelongsTo
    {
        return $this->belongsTo(PatientRecord::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function vitalSigns(): HasOne
    {
        return $this->hasOne(VitalSign::class);
    }
}
