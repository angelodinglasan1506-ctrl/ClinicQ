@extends('layouts.app')

@section('title', 'Reschedule appointment')

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Patient portal</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Change appointment time</h1>
        <p class="mt-2 text-sm text-dwcc-muted">Current time: {{ $appointment->appointmentSlot->starts_at->format('D, M j · g:i A') }}. A rescheduled appointment returns to pending until clinic staff confirm it.</p>
        <form method="POST" action="{{ route('appointments.reschedule', $appointment) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')
            @include('appointments.slot-picker', ['slots' => $slots])
            <div class="flex flex-wrap gap-3">
                <button @disabled($slots->isEmpty()) class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep disabled:cursor-not-allowed disabled:opacity-50">Request new time</button>
                <a href="{{ route('appointments.index') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Keep current time</a>
            </div>
        </form>
    </section>
@endsection
