<?php

namespace Database\Seeders;

use App\Models\AppointmentSlot;
use App\Models\ClinicSchedule;
use App\Models\SystemSetting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (range(1, 5) as $dayOfWeek) {
            ClinicSchedule::query()->updateOrCreate(
                ['day_of_week' => $dayOfWeek],
                [
                    'opens_at' => '08:00:00',
                    'closes_at' => '17:00:00',
                    'slot_duration_minutes' => 30,
                    'capacity' => 5,
                    'is_active' => true,
                ],
            );
        }

        SystemSetting::query()->updateOrCreate(
            ['key' => 'clinic.name'],
            ['value' => 'DWCC Clinic'],
        );

        $today = CarbonImmutable::today();

        foreach (range(0, 20) as $dayOffset) {
            $date = $today->addDays($dayOffset);
            $dayOfWeek = $date->dayOfWeekIso;

            if ($dayOfWeek > 5) {
                continue;
            }

            $schedule = ClinicSchedule::query()
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->first();

            if ($schedule === null) {
                continue;
            }

            $slotStart = CarbonImmutable::parse($date->toDateString().' '.$schedule->opens_at);
            $closingTime = CarbonImmutable::parse($date->toDateString().' '.$schedule->closes_at);

            while ($slotStart->addMinutes($schedule->slot_duration_minutes)->lessThanOrEqualTo($closingTime)) {
                $slotEnd = $slotStart->addMinutes($schedule->slot_duration_minutes);

                if ($slotStart->hour < 12 || $slotStart->hour >= 13) {
                    AppointmentSlot::query()->firstOrCreate(
                        ['starts_at' => $slotStart],
                        [
                            'clinic_schedule_id' => $schedule->id,
                            'ends_at' => $slotEnd,
                            'capacity' => $schedule->capacity,
                            'booked_count' => 0,
                            'is_active' => true,
                        ],
                    );
                }

                $slotStart = $slotEnd;
            }
        }

        if (app()->environment('local', 'testing')) {
            $this->call(DemoUsersSeeder::class);
        }
    }
}
