<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'student_employee_id', 'contact_number', 'department', 'year_level'])]
class PatientProfile extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function queueRecords(): HasMany
    {
        return $this->hasMany(QueueRecord::class);
    }

    public function patientRecord(): HasOne
    {
        return $this->hasOne(PatientRecord::class);
    }
}
