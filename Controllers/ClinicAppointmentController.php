<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClinicAppointmentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ViewClinicAppointments->value);

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:pending,confirmed,checked_in,in_queue,in_consultation,completed,cancelled,rejected,no_show'],
        ]);

        $appointmentsQuery = Appointment::query();
        $relations = ['patientProfile.user', 'appointmentSlot', 'queueRecord'];

        if (! $request->user()->hasPermission(Permission::ViewClinicalRecords)) {
            $appointmentsQuery->select(['id', 'patient_profile_id', 'appointment_slot_id', 'reference', 'reason', 'status']);
        } else {
            $relations[] = 'rejectionRequester';
        }

        $appointments = $appointmentsQuery
            ->with($relations)
            ->when(
                $filters['date'] ?? null,
                fn ($query, string $date) => $query->whereHas(
                    'appointmentSlot',
                    fn ($slotQuery) => $slotQuery->whereDate('starts_at', $date),
                ),
                fn ($query) => $query->whereHas('appointmentSlot', fn ($slotQuery) => $slotQuery->whereDate('starts_at', today())),
            )
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('appointment_slot_id')
            ->paginate(20)
            ->withQueryString();

        return view('clinic.appointments.index', [
            'appointments' => $appointments,
            'filters' => $filters,
        ]);
    }

    public function archive(): View
    {
        Gate::authorize(Permission::ViewRejectedAppointmentArchive->value);

        return view('clinic.appointments.archive', [
            'rejectionRequests' => Appointment::query()
                ->where('status', 'pending')
                ->where('rejection_request_status', 'pending')
                ->with(['patientProfile.user', 'appointmentSlot', 'rejectionRequester'])
                ->orderBy('rejection_requested_at')
                ->orderBy('id')
                ->paginate(20, ['*'], 'requests_page')
                ->withQueryString(),
            'rejectedAppointments' => Appointment::query()
                ->where('status', 'rejected')
                ->with(['patientProfile.user', 'appointmentSlot', 'reviewer'])
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id')
                ->paginate(20, ['*'], 'archive_page')
                ->withQueryString(),
        ]);
    }
}
