<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['closed_on', 'reason'])]
class ClinicClosedDate extends Model
{
    protected function casts(): array
    {
        return [
            'closed_on' => 'date',
        ];
    }
}
