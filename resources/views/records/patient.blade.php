@extends('layouts.app')

@section('title', 'My clinic history')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Patient portal</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">My clinic history</h1>
        <p class="mt-2 text-sm text-dwcc-muted">Your personal visit history. Private clinical notes are available only to authorized clinic staff.</p>
        <div class="mt-6 space-y-3">
            @forelse ($patientRecord->consultations as $consultation)
                <article class="rounded-xl bg-dwcc-pale p-5">
                    <p class="font-semibold text-dwcc-deep">{{ $consultation->encountered_at->format('M j, Y') }}</p>
                    <p class="mt-2 text-sm text-dwcc-muted">{{ $consultation->chief_complaint }}</p>
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No completed visits are on your record yet.</p>
            @endforelse
        </div>
    </section>
@endsection
