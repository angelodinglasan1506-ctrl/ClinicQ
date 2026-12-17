@extends('layouts.app')

@section('title', 'Record consultation')

@section('content')
    <section class="mx-auto max-w-4xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Queue Q{{ str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Consultation record</h1>
        <p class="mt-2 text-sm text-dwcc-muted">Patient: {{ $queueRecord->patientProfile->user->name }}. Clinical details are visible only to authorized clinic staff.</p>
        <form method="POST" action="{{ route('clinic.records.store', $queueRecord) }}" class="mt-6 space-y-6">
            @csrf
            <section class="grid gap-4 sm:grid-cols-2">
                <h2 class="text-lg font-bold text-dwcc-deep sm:col-span-2">Vital signs <span class="text-sm font-normal text-dwcc-muted">(optional)</span></h2>
                <label class="text-sm font-semibold text-dwcc-deep">Temperature (°C)<input type="number" step="0.1" min="25" max="45" name="temperature_celsius" value="{{ old('temperature_celsius') }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Blood pressure<input name="blood_pressure" maxlength="20" value="{{ old('blood_pressure') }}" placeholder="e.g. 120/80" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Pulse rate (bpm)<input type="number" min="20" max="250" name="pulse_rate" value="{{ old('pulse_rate') }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Respiratory rate (/min)<input type="number" min="5" max="80" name="respiratory_rate" value="{{ old('respiratory_rate') }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Oxygen saturation (%)<input type="number" min="50" max="100" name="oxygen_saturation" value="{{ old('oxygen_saturation') }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            </section>
            <section class="space-y-4">
                <h2 class="text-lg font-bold text-dwcc-deep">{{ auth()->user()->hasPermission(\App\Enums\Permission::ManageDiagnosesAndTreatment) ? 'Clinical notes' : 'Nursing assessment' }}</h2>
                <label class="block text-sm font-semibold text-dwcc-deep">Chief complaint<textarea name="chief_complaint" rows="3" maxlength="2000" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('chief_complaint', $queueRecord->appointment?->reason) }}</textarea></label>
                @if (auth()->user()->hasPermission(\App\Enums\Permission::ManageDiagnosesAndTreatment))
                    <label class="block text-sm font-semibold text-dwcc-deep">Diagnosis<textarea name="diagnosis" rows="2" maxlength="2000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('diagnosis') }}</textarea></label>
                    <label class="block text-sm font-semibold text-dwcc-deep">Treatment<textarea name="treatment" rows="2" maxlength="2000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('treatment') }}</textarea></label>
                    <label class="block text-sm font-semibold text-dwcc-deep">Medications / prescriptions<textarea name="medications" rows="3" maxlength="5000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('medications') }}</textarea></label>
                    <label class="block text-sm font-semibold text-dwcc-deep">Private clinical notes<textarea name="clinical_notes" rows="4" maxlength="5000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('clinical_notes') }}</textarea></label>
                    <label class="block text-sm font-semibold text-dwcc-deep">Follow-up instructions<textarea name="follow_up_instructions" rows="2" maxlength="2000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('follow_up_instructions') }}</textarea></label>
                @else
                    <label class="block text-sm font-semibold text-dwcc-deep">Nursing assessment<textarea name="nursing_assessment" rows="4" maxlength="5000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('nursing_assessment') }}</textarea></label>
                @endif
            </section>
            <div class="flex flex-wrap gap-3"><button class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Save and complete visit</button><a href="{{ route('clinic.queue.index') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green">Return to queue</a></div>
        </form>
    </section>
@endsection
