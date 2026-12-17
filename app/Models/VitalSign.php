<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_record_id', 'temperature_celsius', 'blood_pressure', 'pulse_rate', 'respiratory_rate', 'oxygen_saturation'])]
class VitalSign extends Model
{
    protected function casts(): array
    {
        return [
            'temperature_celsius' => 'decimal:1',
            'pulse_rate' => 'integer',
            'respiratory_rate' => 'integer',
            'oxygen_saturation' => 'integer',
        ];
    }

    public function consultationRecord(): BelongsTo
    {
        return $this->belongsTo(ConsultationRecord::class);
    }
}
