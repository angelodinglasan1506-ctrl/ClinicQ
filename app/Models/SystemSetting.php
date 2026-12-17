<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class SystemSetting extends Model
{
    public static function isEnabled(string $key): bool
    {
        return ! in_array(
            static::query()->where('key', $key)->value('value'),
            ['false', '0'],
            true,
        );
    }
}
