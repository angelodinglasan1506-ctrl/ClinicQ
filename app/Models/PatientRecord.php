<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['patient_profile_id', 'record_number', 'allergies', 'medical_history'])]
class PatientRecord extends Model
{
    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(ConsultationRecord::class);
    }
}
