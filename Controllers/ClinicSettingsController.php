<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\ClinicSchedules\StoreClinicClosedDateRequest;
use App\Http\Requests\ClinicSchedules\StoreClinicScheduleRequest;
use App\Models\AppointmentSlot;
use App\Models\AuditLog;
use App\Models\ClinicClosedDate;
use App\Models\ClinicSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClinicSettingsController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageClinicSettings->value);
        Gate::authorize(Permission::ManageClinicSchedules->value);

        return view('clinic.settings.index', [
            'schedules' => ClinicSchedule::query()->orderBy('day_of_week')->orderBy('opens_at')->get(),
            'closedDates' => ClinicClosedDate::query()->whereDate('closed_on', '>=', today())->orderBy('closed_on')->get(),
            'slots' => AppointmentSlot::query()
                ->withCount(['appointments as active_appointments_count' => fn (Builder $query) => $query->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])])
                ->orderByDesc('starts_at')
                ->paginate(20),
            'days' => [
                1 => 'Monday',
                2 => 'Tuesday',
                3 => 'Wednesday',
                4 => 'Thursday',
                5 => 'Friday',
                6 => 'Saturday',
                7 => 'Sunday',
            ],
        ]);
    }

    public function storeSchedule(StoreClinicScheduleRequest $request): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSettings->value);
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $schedule = ClinicSchedule::query()->create([
                ...$validated,
                'is_active' => true,
            ]);
            $this->generateSlots($schedule);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'clinic.schedule_created',
                'subject_type' => ClinicSchedule::class,
                'subject_id' => $schedule->id,
                'metadata' => ['day_of_week' => $schedule->day_of_week],
            ]);
        }, 3);

        return back()->with('status', 'Weekly schedule saved and appointment slots generated for the next 30 days.');
    }

    public function storeClosedDate(StoreClinicClosedDateRequest $request): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSettings->value);
        $closedDate = ClinicClosedDate::query()->create($request->validated());

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'clinic.closed_date_added',
            'subject_type' => ClinicClosedDate::class,
            'subject_id' => $closedDate->id,
            'metadata' => ['closed_on' => $closedDate->closed_on->toDateString()],
        ]);

        return back()->with('status', 'Clinic closure date added. Appointment booking is disabled for this date.');
    }

    public function destroyClosedDate(Request $request, ClinicClosedDate $clinicClosedDate): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSettings->value);

        $closedDate = $clinicClosedDate->closed_on->toDateString();
        $clinicClosedDate->delete();

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'clinic.closed_date_removed',
            'subject_type' => ClinicClosedDate::class,
            'subject_id' => $clinicClosedDate->id,
            'metadata' => ['closed_on' => $closedDate],
        ]);

        return back()->with('status', 'Clinic closure date removed.');
    }

    private function generateSlots(ClinicSchedule $schedule): void
    {
        $today = CarbonImmutable::today();
        $timezone = config('app.timezone');

        foreach (range(0, 29) as $dayOffset) {
            $date = $today->addDays($dayOffset);

            if ($date->dayOfWeekIso !== $schedule->day_of_week
                || ClinicClosedDate::query()->whereDate('closed_on', $date->toDateString())->exists()) {
                continue;
            }

            $slotStart = CarbonImmutable::parse($date->toDateString().' '.$schedule->opens_at, $timezone);
            $closingTime = CarbonImmutable::parse($date->toDateString().' '.$schedule->closes_at, $timezone);

            while ($slotStart->addMinutes($schedule->slot_duration_minutes)->lessThanOrEqualTo($closingTime)) {
                $slotEnd = $slotStart->addMinutes($schedule->slot_duration_minutes);

                if ($slotStart->hour < 12 || $slotStart->hour >= 13) {
                    $overlapExists = AppointmentSlot::query()
                        ->where('starts_at', '<', $slotEnd)
                        ->where('ends_at', '>', $slotStart)
                        ->exists();

                    if (! $overlapExists) {
                        $schedule->appointmentSlots()->create([
                            'starts_at' => $slotStart,
                            'ends_at' => $slotEnd,
                            'capacity' => $schedule->capacity,
                            'booked_count' => 0,
                            'is_active' => true,
                        ]);
                    }
                }

                $slotStart = $slotEnd;
            }
        }
    }
}
