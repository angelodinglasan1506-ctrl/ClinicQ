<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['service_date', 'last_number'])]
class QueueCounter extends Model
{
    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'last_number' => 'integer',
        ];
    }

    public static function nextNumberFor(CarbonInterface $serviceDate): int
    {
        return DB::transaction(function () use ($serviceDate): int {
            $date = $serviceDate->toDateString();
            $lastQueueNumber = (int) QueueRecord::query()
                ->whereDate('queue_date', $date)
                ->max('queue_number');

            DB::table('queue_counters')->insertOrIgnore([
                'service_date' => $date,
                'last_number' => $lastQueueNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = self::query()
                ->whereDate('service_date', $date)
                ->lockForUpdate()
                ->firstOrFail();

            if ($counter->last_number < $lastQueueNumber) {
                $counter->update(['last_number' => $lastQueueNumber]);
            }

            $nextNumber = $counter->last_number + 1;

            $counter->update(['last_number' => $nextNumber]);

            return $nextNumber;
        }, 3);
    }
}
