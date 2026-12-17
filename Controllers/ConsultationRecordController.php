<?php

namespace App\Http\Controllers;

use App\Http\Requests\Consultations\StoreConsultationRequest;
use App\Models\AuditLog;
use App\Models\ConsultationRecord;
use App\Models\QueueRecord;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsultationRecordController extends Controller
{
    public function create(QueueRecord $queueRecord): View
    {
        abort_unless($queueRecord->queue_date->isToday() && $queueRecord->status === 'in_consultation', 409);

        Gate::authorize('create', [ConsultationRecord::class, $queueRecord]);

        return view('clinic.records.create', [
            'queueRecord' => $queueRecord->load('patientProfile.user'),
        ]);
    }

    public function store(StoreConsultationRequest $request, QueueRecord $queueRecord): RedirectResponse
    {
        Gate::authorize('create', [ConsultationRecord::class, $queueRecord]);
        $patientRecord = $queueRecord->patientProfile->patientRecord()->firstOrFail();
        $validated = $request->validated();

        DB::transaction(function () use ($request, $queueRecord, $patientRecord, $validated): void {
            $queueRecord = QueueRecord::query()
                ->whereKey($queueRecord->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($queueRecord->status !== 'in_consultation' || ! $queueRecord->queue_date->isToday()) {
                throw ValidationException::withMessages([
                    'queue' => 'This patient is no longer in consultation.',
                ]);
            }

            $consultation = ConsultationRecord::query()->create([
                'patient_record_id' => $patientRecord->id,
                'appointment_id' => $queueRecord->appointment_id,
                'provider_id' => $request->user()->id,
                'chief_complaint' => $validated['chief_complaint'],
                'nursing_assessment' => $validated['nursing_assessment'] ?? null,
                'diagnosis' => $validated['diagnosis'] ?? null,
                'treatment' => $validated['treatment'] ?? null,
                'medications' => $validated['medications'] ?? null,
                'clinical_notes' => $validated['clinical_notes'] ?? null,
                'follow_up_instructions' => $validated['follow_up_instructions'] ?? null,
                'encountered_at' => now(),
            ]);

            $vitalFields = [
                'temperature_celsius',
                'blood_pressure',
                'pulse_rate',
                'respiratory_rate',
                'oxygen_saturation',
            ];
            $vitals = array_intersect_key($validated, array_flip($vitalFields));

            if (count(array_filter($vitals, static fn (mixed $value): bool => $value !== null && $value !== '')) > 0) {
                $consultation->vitalSigns()->create($vitals);
            }

            $queueRecord->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            $queueRecord->appointment?->update(['status' => 'completed']);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'consultation.recorded',
                'subject_type' => ConsultationRecord::class,
                'subject_id' => $consultation->id,
                'metadata' => ['queue_number' => $queueRecord->queue_number],
            ]);
        }, 3);

        $patientRecord->patientProfile->user->notify(new ClinicActivityNotification(
            'Your clinic consultation has been completed.',
            route('records.own'),
        ));

        return redirect()->route('clinic.queue.index')->with('status', 'Consultation saved and queue updated.');
    }
}
