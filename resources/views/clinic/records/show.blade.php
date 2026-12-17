@extends('layouts.app')

@section('title', 'Patient clinical record')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl bg-dwcc-forest p-6 text-white sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-white/75">Protected clinical record · {{ $patientRecord->record_number }}</p>
            <h1 class="mt-2 text-2xl font-bold">{{ $patientRecord->patientProfile->user->name }}</h1>
            <p class="mt-2 text-sm text-white/85">Patient ID {{ $patientRecord->patientProfile->student_employee_id }} · {{ $patientRecord->patientProfile->contact_number }}</p>
        </section>
        <section class="grid gap-5 md:grid-cols-2">
            <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Allergies</h2><p class="mt-3 whitespace-pre-line text-sm text-dwcc-muted">{{ $patientRecord->allergies ?: 'None recorded' }}</p></article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Medical history</h2><p class="mt-3 whitespace-pre-line text-sm text-dwcc-muted">{{ $patientRecord->medical_history ?: 'None recorded' }}</p></article>
        </section>
        <section class="rounded-2xl border border-dwcc-line bg-white p-6">
            <h2 class="text-lg font-bold text-dwcc-deep">Visit history</h2>
            <div class="mt-4 space-y-4">
                @forelse ($patientRecord->consultations as $consultation)
                    <article class="rounded-xl bg-dwcc-pale p-5">
                        <div class="flex flex-wrap justify-between gap-2"><h3 class="font-bold text-dwcc-deep">{{ $consultation->encountered_at->format('M j, Y · g:i A') }}</h3><span class="text-sm text-dwcc-muted">Provider: {{ $consultation->provider->name }}</span></div>
                        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt class="font-semibold text-dwcc-deep">Chief complaint</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->chief_complaint }}</dd></div>
                            @if (auth()->user()->hasPermission(\App\Enums\Permission::ManageDiagnosesAndTreatment))
                                <div><dt class="font-semibold text-dwcc-deep">Diagnosis</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->diagnosis ?: 'Not recorded' }}</dd></div>
                                <div><dt class="font-semibold text-dwcc-deep">Treatment</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->treatment ?: 'Not recorded' }}</dd></div>
                                <div><dt class="font-semibold text-dwcc-deep">Medications / prescriptions</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->medications ?: 'Not recorded' }}</dd></div>
                                <div><dt class="font-semibold text-dwcc-deep">Follow-up</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->follow_up_instructions ?: 'None recorded' }}</dd></div>
                            @endif
                            @if ($consultation->nursing_assessment)
                                <div class="sm:col-span-2"><dt class="font-semibold text-dwcc-deep">Nursing assessment</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->nursing_assessment }}</dd></div>
                            @endif
                            @if ($consultation->vitalSigns)
                                <div class="sm:col-span-2"><dt class="font-semibold text-dwcc-deep">Vitals</dt><dd class="mt-1 text-dwcc-muted">Temperature {{ $consultation->vitalSigns->temperature_celsius ?? '—' }} °C · BP {{ $consultation->vitalSigns->blood_pressure ?? '—' }} · Pulse {{ $consultation->vitalSigns->pulse_rate ?? '—' }} · Respiration {{ $consultation->vitalSigns->respiratory_rate ?? '—' }} · SpO₂ {{ $consultation->vitalSigns->oxygen_saturation ?? '—' }}%</dd></div>
                            @endif
                            @if (auth()->user()->hasPermission(\App\Enums\Permission::ManageDiagnosesAndTreatment))
                                <div class="sm:col-span-2"><dt class="font-semibold text-dwcc-deep">Private clinical notes</dt><dd class="mt-1 whitespace-pre-line text-dwcc-muted">{{ $consultation->clinical_notes ?: 'None recorded' }}</dd></div>
                            @endif
                        </dl>
                    </article>
                @empty
                    <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No visits have been recorded.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
