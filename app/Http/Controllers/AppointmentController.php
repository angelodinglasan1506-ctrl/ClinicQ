<?php

namespace App\Http\Controllers;

use App\Http\Requests\Appointments\RescheduleAppointmentRequest;
use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\AuditLog;
use App\Models\ClinicClosedDate;
use App\Models\QueueCounter;
use App\Models\QueueRecord;
use App\Models\SystemSetting;
use App\Models\User;
use App\Enums\UserRole;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $patientProfile = $request->user()->patientProfile()->firstOrFail();

        return view('appointments.index', [
            'appointments' => $patientProfile->appointments()
                ->with(['appointmentSlot', 'queueRecord'])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless(SystemSetting::isEnabled('appointment_booking_enabled'), 403, 'Online appointment booking is currently disabled.');

        $closedDates = ClinicClosedDate::query()
            ->whereDate('closed_on', '>=', today())
            ->pluck('closed_on')
            ->map(static fn ($date): string => $date->toDateString());

        $slots = AppointmentSlot::query()
            ->where('is_active', true)
            ->where('starts_at', '>', now())
            ->whereColumn('booked_count', '<', 'capacity')
            ->whereNotIn(DB::raw('DATE(starts_at)'), $closedDates)
            ->orderBy('starts_at')
            ->limit(100)
            ->get();

        return view('appointments.create', ['slots' => $slots]);
    }

    public function edit(Appointment $appointment): View
    {
        Gate::authorize('cancel', $appointment);

        $closedDates = ClinicClosedDate::query()
            ->whereDate('closed_on', '>=', today())
            ->pluck('closed_on')
            ->map(static fn ($date): string => $date->toDateString());

        $slots = AppointmentSlot::query()
            ->where('is_active', true)
            ->where('id', '!=', $appointment->appointment_slot_id)
            ->where('starts_at', '>', now())
            ->whereColumn('booked_count', '<', 'capacity')
            ->whereNotIn(DB::raw('DATE(starts_at)'), $closedDates)
            ->orderBy('starts_at')
            ->limit(100)
            ->get();

        return view('appointments.reschedule', [
            'appointment' => $appointment->load('appointmentSlot'),
            'slots' => $slots,
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        abort_unless(SystemSetting::isEnabled('appointment_booking_enabled'), 403, 'Online appointment booking is currently disabled.');

        $patientProfile = $request->user()->patientProfile()->firstOrFail();
        $validated = $request->validated();

        $appointment = DB::transaction(function () use ($patientProfile, $validated, $request): Appointment {
            $slot = AppointmentSlot::query()
                ->whereKey($validated['appointment_slot_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $slot->is_active || $slot->starts_at->isPast() || $slot->booked_count >= $slot->capacity) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'That appointment time is no longer available.',
                ]);
            }

            if (ClinicClosedDate::query()->whereDate('closed_on', $slot->starts_at->toDateString())->exists()) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'The clinic is closed on that date.',
                ]);
            }

            $alreadyBooked = Appointment::query()
                ->where('patient_profile_id', $patientProfile->id)
                ->where('appointment_slot_id', $slot->id)
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                ->exists();

            if ($alreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'You already have an appointment for that time.',
                ]);
            }

            $slotUpdated = AppointmentSlot::query()
                ->whereKey($slot->id)
                ->where('is_active', true)
                ->whereColumn('booked_count', '<', 'capacity')
                ->increment('booked_count');

            if ($slotUpdated !== 1) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'That appointment time is no longer available.',
                ]);
            }

            $queueDate = $slot->starts_at->toDateString();

            $queueNumber = QueueCounter::nextNumberFor($slot->starts_at);

            $appointment = Appointment::query()->create([
                'patient_profile_id' => $patientProfile->id,
                'appointment_slot_id' => $slot->id,
                'reference' => 'APT-'.Str::upper((string) Str::ulid()),
                'reason' => $validated['reason'],
                'reason_details' => $validated['reason_details'] ?? null,
                'status' => 'pending',
            ]);

            QueueRecord::query()->create([
                'appointment_id' => $appointment->id,
                'patient_profile_id' => $patientProfile->id,
                'queue_date' => $queueDate,
                'queue_number' => $queueNumber,
                'status' => 'waiting',
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.booked',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => ['reference' => $appointment->reference],
            ]);

            return $appointment;
        }, 3);

        $request->user()->notify(new ClinicActivityNotification(
            'Your appointment request was submitted.',
            route('appointments.index'),
        ));

        return redirect()
            ->route('appointments.index')
            ->with('status', 'Appointment request received. Your queue number is Q'.str_pad((string) $appointment->queueRecord()->value('queue_number'), 3, '0', STR_PAD_LEFT).'.');
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        DB::transaction(function () use ($appointment, $request): void {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'appointment' => 'This appointment can no longer be cancelled online.',
                ]);
            }

            $appointmentUpdates = ['status' => 'cancelled'];

            if ($appointment->rejection_request_status === 'pending') {
                $appointmentUpdates['rejection_request_status'] = 'withdrawn';
            }

            $appointment->update($appointmentUpdates);
            $appointment->queueRecord()->update(['status' => 'cancelled']);
            $appointment->appointmentSlot()->decrement('booked_count');

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.cancelled',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [],
            ]);
        });

        return back()->with('status', 'Appointment cancelled.');
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);
        $validated = $request->validated();

        DB::transaction(function () use ($request, $appointment, $validated): void {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'appointment' => 'This appointment can no longer be rescheduled online.',
                ]);
            }

            if ((int) $validated['appointment_slot_id'] === $appointment->appointment_slot_id) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'Choose a different appointment time.',
                ]);
            }

            $lockedSlots = AppointmentSlot::query()
                ->whereIn('id', [$appointment->appointment_slot_id, $validated['appointment_slot_id']])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $currentSlot = $lockedSlots->get($appointment->appointment_slot_id);
            $targetSlot = $lockedSlots->get((int) $validated['appointment_slot_id']);

            if ($currentSlot === null
                || $targetSlot === null
                || ! $targetSlot->is_active
                || ! $currentSlot->starts_at->isFuture()
                || ! $targetSlot->starts_at->isFuture()
                || $targetSlot->booked_count >= $targetSlot->capacity
                || ClinicClosedDate::query()->whereDate('closed_on', $targetSlot->starts_at->toDateString())->exists()) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'That appointment time is no longer available.',
                ]);
            }

            $alreadyBooked = Appointment::query()
                ->where('patient_profile_id', $appointment->patient_profile_id)
                ->where('appointment_slot_id', $targetSlot->id)
                ->where('id', '!=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                ->exists();

            if ($alreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'You already have an appointment for that time.',
                ]);
            }

            $updatedTargetSlot = AppointmentSlot::query()
                ->whereKey($targetSlot->id)
                ->where('is_active', true)
                ->whereColumn('booked_count', '<', 'capacity')
                ->increment('booked_count');

            if ($updatedTargetSlot !== 1) {
                throw ValidationException::withMessages([
                    'appointment_slot_id' => 'That appointment time is no longer available.',
                ]);
            }

            $slotFreed = AppointmentSlot::query()
                ->whereKey($currentSlot->id)
                ->where('booked_count', '>', 0)
                ->decrement('booked_count');

            if ($slotFreed !== 1) {
                throw ValidationException::withMessages([
                    'appointment' => 'The current appointment slot is no longer available.',
                ]);
            }
            $queueRecord = $appointment->queueRecord()->lockForUpdate()->firstOrFail();
            $queueRecord->update([
                'queue_date' => $targetSlot->starts_at->toDateString(),
                'queue_number' => QueueCounter::nextNumberFor($targetSlot->starts_at),
                'status' => 'waiting',
                'called_at' => null,
                'started_at' => null,
                'completed_at' => null,
                'served_by' => null,
            ]);
            $appointment->update([
                'appointment_slot_id' => $targetSlot->id,
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_request_status' => $appointment->rejection_requested_at !== null
                    ? 'withdrawn'
                    : null,
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.confirmed',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [],
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.rescheduled',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [
                    'previous_slot_id' => $currentSlot->id,
                    'new_slot_id' => $targetSlot->id,
                ],
            ]);
        }, 3);

        $request->user()->notify(new ClinicActivityNotification(
            'Your appointment was moved. The clinic will review the new time.',
            route('appointments.index'),
        ));

        return redirect()->route('appointments.index')->with('status', 'Appointment rescheduled. The clinic will confirm the new time.');
    }

    public function confirm(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('review', $appointment);

        $appointment = DB::transaction(function () use ($request, $appointment): Appointment {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('review', $appointment);
            $hasPendingRejectionRequest = $appointment->rejection_request_status === 'pending';

            $appointment->update([
                'status' => 'confirmed',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_request_status' => $hasPendingRejectionRequest
                    ? 'declined'
                    : $appointment->rejection_request_status,
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.confirmed',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [],
            ]);

            return $appointment->load('patientProfile.user');
        }, 3);

        $appointment->patientProfile->user->notify(new ClinicActivityNotification(
            'Your appointment has been confirmed.',
            route('appointments.index'),
        ));

        return back()->with('status', 'Appointment confirmed.');
    }

    public function reject(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('reject', $appointment);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'Provide a reason for rejecting this appointment.',
            'reason.min' => 'The rejection reason must be at least 10 characters.',
        ]);

        $rejectedAppointment = DB::transaction(function () use ($appointment, $request, $validated): Appointment {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('reject', $appointment);
            $hasPendingRejectionRequest = $appointment->rejection_request_status === 'pending';

            $appointment->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $validated['reason'],
                'rejection_request_status' => $hasPendingRejectionRequest
                    ? 'approved'
                    : $appointment->rejection_request_status,
            ]);
            $appointment->queueRecord()->update(['status' => 'cancelled']);

            $releasedSlot = AppointmentSlot::query()
                ->whereKey($appointment->appointment_slot_id)
                ->where('booked_count', '>', 0)
                ->decrement('booked_count');

            if ($releasedSlot !== 1) {
                throw ValidationException::withMessages([
                    'appointment' => 'The appointment slot could not be released.',
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.rejected',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [
                    'rejection_request_resolved' => $hasPendingRejectionRequest,
                ],
            ]);
            return $appointment->load('patientProfile.user');
        }, 3);

        $rejectedAppointment->patientProfile->user->notify(new ClinicActivityNotification(
            'Your appointment was rejected. Reason: '.$validated['reason'],
            route('appointments.index'),
        ));

        return back()
            ->with('status', 'Appointment rejected and saved in the doctor archive.')
            ->with('status_type', 'danger');
    }

    public function requestRejection(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('requestRejection', $appointment);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'Provide a reason for requesting this appointment rejection.',
            'reason.min' => 'The rejection reason must be at least 10 characters.',
        ]);

        DB::transaction(function () use ($appointment, $request, $validated): void {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('requestRejection', $appointment);
            $appointment->update([
                'rejection_requested_by' => $request->user()->id,
                'rejection_request_reason' => $validated['reason'],
                'rejection_requested_at' => now(),
                'rejection_request_status' => 'pending',
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'appointment.rejection_requested',
                'subject_type' => Appointment::class,
                'subject_id' => $appointment->id,
                'metadata' => [],
            ]);
        }, 3);

        User::query()
            ->where('role', UserRole::Doctor->value)
            ->where('is_active', true)
            ->get()
            ->each(fn (User $doctor) => $doctor->notify(new ClinicActivityNotification(
                'A nurse requested review of an appointment rejection.',
                route('clinic.appointments.archive'),
            )));

        return back()->with('status', 'The rejection request has been sent to the doctor for review.');
    }

    public function checkIn(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('checkIn', $appointment);

        if ($appointment->status !== 'confirmed' || ! $appointment->appointmentSlot->starts_at->isToday()) {
            throw ValidationException::withMessages([
                'appointment' => 'Only confirmed appointments scheduled for today can be checked in.',
            ]);
        }

        $appointment->update(['status' => 'checked_in']);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'appointment.checked_in',
            'subject_type' => Appointment::class,
            'subject_id' => $appointment->id,
            'metadata' => [],
        ]);

        return back()->with('status', 'Patient checked in and is ready to be called.');
    }
}
