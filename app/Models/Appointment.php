<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'patient_profile_id',
    'appointment_slot_id',
    'reference',
    'reason',
    'reason_details',
    'status',
    'reviewed_by',
    'reviewed_at',
    'rejection_reason',
    'rejection_requested_by',
    'rejection_request_reason',
    'rejection_requested_at',
    'rejection_request_status',
])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'rejection_requested_at' => 'datetime',
        ];
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class);
    }

    public function appointmentSlot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function rejectionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejection_requested_by');
    }

    public function queueRecord(): HasOne
    {
        return $this->hasOne(QueueRecord::class);
    }

    public function consultationRecord(): HasOne
    {
        return $this->hasOne(ConsultationRecord::class);
    }
}
