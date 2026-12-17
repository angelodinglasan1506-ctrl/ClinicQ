<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\MedicalDocument;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MedicalDocumentController extends Controller
{
    public function issue(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:clinic_pass,medical_certificate'],
        ]);
        Gate::authorize('issue', [MedicalDocument::class, $appointment, $validated['type']]);

        $document = DB::transaction(function () use ($request, $appointment, $validated): MedicalDocument {
            $document = MedicalDocument::query()->create([
                'patient_profile_id' => $appointment->patient_profile_id,
                'appointment_id' => $appointment->id,
                'issued_by' => $request->user()->id,
                'reference' => 'DWCC-MD-'.Str::upper((string) Str::ulid()),
                'verification_token' => Str::random(48),
                'type' => $validated['type'],
                'issued_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'medical_document.issued',
                'subject_type' => MedicalDocument::class,
                'subject_id' => $document->id,
                'metadata' => ['type' => $document->type],
            ]);

            return $document;
        });

        $appointment->patientProfile->user->notify(new ClinicActivityNotification(
            'A clinic document is ready to view.',
            route('medical-documents.show', $document),
        ));

        return redirect()->route('medical-documents.show', $document);
    }

    public function show(Request $request, MedicalDocument $medicalDocument): View
    {
        Gate::authorize('view', $medicalDocument);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'medical_document.viewed',
            'subject_type' => MedicalDocument::class,
            'subject_id' => $medicalDocument->id,
            'metadata' => ['type' => $medicalDocument->type],
        ]);

        return view('medical-documents.show', [
            'document' => $medicalDocument->load(['patientProfile.user', 'issuer', 'appointment.appointmentSlot']),
            'verificationUrl' => route('medical-documents.verify', $medicalDocument->verification_token),
        ]);
    }

    public function verify(string $token): View
    {
        $document = MedicalDocument::query()
            ->where('verification_token', $token)
            ->firstOrFail();

        return view('medical-documents.verify', ['document' => $document]);
    }

    public function ownIndex(Request $request): View
    {
        Gate::authorize(Permission::ViewOwnDocuments->value);

        $patientProfile = $request->user()->patientProfile()->firstOrFail();

        return view('medical-documents.index', [
            'documents' => MedicalDocument::query()
                ->whereBelongsTo($patientProfile)
                ->with('appointment.appointmentSlot')
                ->latest('issued_at')
                ->paginate(10),
        ]);
    }
}
