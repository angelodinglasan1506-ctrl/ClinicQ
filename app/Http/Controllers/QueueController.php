<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\Queue\StoreWalkInRequest;
use App\Models\AuditLog;
use App\Models\PatientProfile;
use App\Models\QueueCounter;
use App\Models\QueueRecord;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', QueueRecord::class);

        $filters = $request->validate([
            'patient_search' => ['nullable', 'string', 'max:120'],
        ]);
        $queueQuery = QueueRecord::query()
            ->with(['patientProfile.user']);

        if ($request->user()->hasPermission(Permission::ViewClinicalRecords)) {
            $queueQuery->with('appointment.appointmentSlot');
        } else {
            $queueQuery->with([
                'appointment' => fn (BelongsTo $query) => $query
                    ->select(['id', 'patient_profile_id', 'appointment_slot_id', 'reference', 'reason', 'status'])
                    ->with('appointmentSlot'),
            ]);
        }

        $queue = $queueQuery
            ->whereDate('queue_date', today())
            ->orderBy('queue_number')
            ->get();

        return view('clinic.queue.index', [
            'queue' => $queue,
            'patientProfiles' => PatientProfile::query()
                ->with('user')
                ->when($filters['patient_search'] ?? null, function (Builder $query, string $search): void {
                    $query->where(function (Builder $profileQuery) use ($search): void {
                        $profileQuery->where('student_employee_id', 'like', '%'.$search.'%')
                            ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                    });
                })
                ->orderBy('id')
                ->limit(100)
                ->get(),
            'patientSearch' => $filters['patient_search'] ?? '',
            'waitingCount' => $queue->where('status', 'waiting')->count(),
            'inConsultationCount' => $queue->where('status', 'in_consultation')->count(),
            'completedCount' => $queue->where('status', 'completed')->count(),
        ]);
    }

    public function publicBoard(): View
    {
        return view('queue.board', $this->publicQueueData());
    }

    public function publicBoardData(): JsonResponse
    {
        return response()->json($this->publicQueueData());
    }

    public function callNext(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::ManageQueue->value);

        $queueRecord = DB::transaction(function () use ($request): QueueRecord {
            QueueCounter::query()
                ->where('service_date', today()->toDateString())
                ->lockForUpdate()
                ->first();

            $currentPatientExists = QueueRecord::query()
                ->whereDate('queue_date', today())
                ->whereIn('status', ['called', 'in_consultation'])
                ->exists();

            if ($currentPatientExists) {
                throw ValidationException::withMessages([
                    'queue' => 'Resolve the current patient before calling the next one.',
                ]);
            }

            $queueRecord = QueueRecord::query()
                ->whereDate('queue_date', today())
                ->where('status', 'waiting')
                ->where(function (Builder $query): void {
                    $query->whereNull('appointment_id')
                        ->orWhereHas('appointment', function (Builder $appointmentQuery): void {
                            $appointmentQuery->where('status', 'checked_in')
                                ->orWhere(function (Builder $confirmedQuery): void {
                                    $confirmedQuery->where('status', 'confirmed')
                                        ->whereHas('appointmentSlot', fn (Builder $slotQuery) => $slotQuery->where('starts_at', '<=', now()));
                                });
                        });
                })
                ->orderBy('queue_number')
                ->lockForUpdate()
                ->first();

            if ($queueRecord === null) {
                throw ValidationException::withMessages([
                    'queue' => 'There are no confirmed patients waiting to be called.',
                ]);
            }

            $queueRecord->update([
                'status' => 'called',
                'served_by' => $request->user()->id,
                'called_at' => now(),
            ]);

            if ($queueRecord->appointment !== null) {
                $queueRecord->appointment->update(['status' => 'in_queue']);
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'queue.called',
                'subject_type' => QueueRecord::class,
                'subject_id' => $queueRecord->id,
                'metadata' => ['queue_number' => $queueRecord->queue_number],
            ]);

            return $queueRecord->load('patientProfile.user');
        }, 3);

        $queueRecord->patientProfile->user->notify(new ClinicActivityNotification(
            'Your queue number is being called. Please proceed to the clinic.',
            route('dashboard'),
        ));

        return back()->with('status', 'Called Q'.str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT).'.');
    }

    public function start(Request $request, QueueRecord $queueRecord): RedirectResponse
    {
        Gate::authorize('manage', $queueRecord);
        abort_unless($queueRecord->queue_date->isToday() && $queueRecord->status === 'called', 409);

        DB::transaction(function () use ($request, $queueRecord): void {
            $queueRecord->update([
                'status' => 'in_consultation',
                'started_at' => now(),
                'served_by' => $request->user()->id,
            ]);
            $queueRecord->appointment?->update(['status' => 'in_consultation']);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'queue.started',
                'subject_type' => QueueRecord::class,
                'subject_id' => $queueRecord->id,
                'metadata' => ['queue_number' => $queueRecord->queue_number],
            ]);
        });

        return redirect()->route('clinic.records.create', $queueRecord);
    }

    public function skip(Request $request, QueueRecord $queueRecord): RedirectResponse
    {
        Gate::authorize('manage', $queueRecord);
        abort_unless($queueRecord->queue_date->isToday() && $queueRecord->status === 'called', 409);

        $queueRecord->update([
            'status' => 'skipped',
            'served_by' => $request->user()->id,
        ]);
        $queueRecord->appointment?->update(['status' => 'confirmed']);
        $this->recordQueueAudit($request, $queueRecord, 'queue.skipped');

        return back()->with('status', 'Patient skipped. Use recall if they return.');
    }

    public function recall(Request $request, QueueRecord $queueRecord): RedirectResponse
    {
        Gate::authorize('manage', $queueRecord);
        abort_unless($queueRecord->queue_date->isToday() && $queueRecord->status === 'skipped', 409);

        $queueRecord->update([
            'status' => 'waiting',
            'served_by' => $request->user()->id,
            'called_at' => null,
        ]);
        $this->recordQueueAudit($request, $queueRecord, 'queue.recalled');

        return back()->with('status', 'Patient returned to the waiting queue.');
    }

    public function markNoShow(Request $request, QueueRecord $queueRecord): RedirectResponse
    {
        Gate::authorize('manage', $queueRecord);
        abort_unless($queueRecord->queue_date->isToday() && in_array($queueRecord->status, ['called', 'skipped'], true), 409);

        $queueRecord->update([
            'status' => 'no_show',
            'served_by' => $request->user()->id,
        ]);
        $queueRecord->appointment?->update(['status' => 'no_show']);
        $this->recordQueueAudit($request, $queueRecord, 'queue.no_show');

        return back()->with('status', 'Patient marked as a no-show.');
    }

    public function storeWalkIn(StoreWalkInRequest $request): RedirectResponse
    {
        Gate::authorize(Permission::RegisterWalkIns->value);
        $patientProfile = PatientProfile::query()->findOrFail($request->integer('patient_profile_id'));

        $queueRecord = DB::transaction(function () use ($patientProfile, $request): QueueRecord {
            $queueNumber = QueueCounter::nextNumberFor(today());

            $queueRecord = QueueRecord::query()->create([
                'patient_profile_id' => $patientProfile->id,
                'queue_date' => today(),
                'queue_number' => $queueNumber,
                'status' => 'waiting',
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'queue.walk_in_registered',
                'subject_type' => QueueRecord::class,
                'subject_id' => $queueRecord->id,
                'metadata' => ['queue_number' => $queueNumber],
            ]);

            return $queueRecord;
        }, 3);

        return back()->with('status', 'Walk-in added as Q'.str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT).'.');
    }

    private function recordQueueAudit(Request $request, QueueRecord $queueRecord, string $action): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => QueueRecord::class,
            'subject_id' => $queueRecord->id,
            'metadata' => ['queue_number' => $queueRecord->queue_number],
        ]);
    }

    /**
     * @return array{nowServing: ?string, next: ?string, waiting: array<int, string>}
     */
    private function publicQueueData(): array
    {
        $queueForToday = QueueRecord::query()->whereDate('queue_date', today());

        $nowServing = (clone $queueForToday)
            ->whereIn('status', ['called', 'in_consultation'])
            ->orderBy('queue_number')
            ->value('queue_number');

        $waiting = (clone $queueForToday)
            ->where('status', 'waiting')
            ->where(function (Builder $query): void {
                $query->whereNull('appointment_id')
                    ->orWhereHas('appointment', function (Builder $appointmentQuery): void {
                        $appointmentQuery->whereIn('status', ['checked_in', 'confirmed']);
                    });
            })
            ->orderBy('queue_number')
            ->limit(8)
            ->pluck('queue_number')
            ->map(static fn (int $number): string => 'Q'.str_pad((string) $number, 3, '0', STR_PAD_LEFT))
            ->values()
            ->all();

        return [
            'nowServing' => $nowServing === null ? null : 'Q'.str_pad((string) $nowServing, 3, '0', STR_PAD_LEFT),
            'next' => $waiting[0] ?? null,
            'waiting' => array_slice($waiting, 1),
        ];
    }
}
