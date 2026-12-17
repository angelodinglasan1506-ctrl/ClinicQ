<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\AppointmentSlots\StoreAppointmentSlotRequest;
use App\Models\AppointmentSlot;
use App\Models\AuditLog;
use App\Models\ClinicClosedDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AppointmentSlotController extends Controller
{
    public function index(): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSchedules->value);

        return redirect()->to(route('clinic.settings.index').'#slots');
    }

    public function create(): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSchedules->value);

        return redirect()->to(route('clinic.settings.index').'#slots');
    }

    public function store(StoreAppointmentSlotRequest $request): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSchedules->value);
        $validated = $request->validated();
        $startsAt = Carbon::parse($validated['starts_at']);
        $endsAt = Carbon::parse($validated['ends_at']);

        if (ClinicClosedDate::query()->whereDate('closed_on', $startsAt->toDateString())->exists()) {
            throw ValidationException::withMessages([
                'starts_at' => 'The clinic is closed on that date.',
            ]);
        }

        $slot = DB::transaction(function () use ($validated, $startsAt, $endsAt): AppointmentSlot {
            $overlapsExistingSlot = AppointmentSlot::query()
                ->where('is_active', true)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($overlapsExistingSlot) {
                throw ValidationException::withMessages([
                    'starts_at' => 'This time overlaps an existing clinic slot.',
                ]);
            }

            return AppointmentSlot::query()->create([
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'capacity' => $validated['capacity'],
                'booked_count' => 0,
                'is_active' => true,
            ]);
        });

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'clinic.slot_created',
            'subject_type' => AppointmentSlot::class,
            'subject_id' => $slot->id,
            'metadata' => ['capacity' => $slot->capacity],
        ]);

        return redirect()->to(route('clinic.settings.index').'#slots')->with('status', 'Appointment slot created.');
    }

    public function disable(Request $request, AppointmentSlot $appointmentSlot): RedirectResponse
    {
        Gate::authorize(Permission::ManageClinicSchedules->value);

        if ($appointmentSlot->booked_count > 0) {
            throw ValidationException::withMessages([
                'slot' => 'A slot with existing bookings cannot be disabled. Review or cancel its appointments first.',
            ]);
        }

        $appointmentSlot->update(['is_active' => false]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'clinic.slot_disabled',
            'subject_type' => AppointmentSlot::class,
            'subject_id' => $appointmentSlot->id,
            'metadata' => [],
        ]);

        return back()->with('status', 'Appointment slot disabled.');
    }
}
