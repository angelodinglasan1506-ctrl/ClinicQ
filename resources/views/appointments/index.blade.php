@extends('layouts.app')

@section('title', 'My appointments')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div><p class="text-sm font-semibold text-dwcc-green">Patient portal</p><h1 class="mt-1 text-2xl font-bold text-dwcc-deep">My appointments</h1></div>
            <a href="{{ route('appointments.create') }}" class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Book a visit</a>
        </div>
        <div class="mt-6 space-y-4">
            @forelse ($appointments as $appointment)
                <article class="rounded-2xl bg-dwcc-pale p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-3"><h2 class="font-bold text-dwcc-deep">{{ $appointment->appointmentSlot->starts_at->format('l, F j · g:i A') }}</h2><span class="rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $appointment->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-dwcc-mint text-dwcc-deep' }}">{{ str_replace('_', ' ', $appointment->status) }}</span></div>
                            <p class="mt-2 text-sm text-dwcc-muted">{{ $appointment->reason }}</p>
                            <p class="mt-1 text-xs text-dwcc-muted">Reference {{ $appointment->reference }}
                                @if ($appointment->queueRecord)
                                    · Queue Q{{ str_pad((string) $appointment->queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}
                                @endif
                            </p>
                            @if ($appointment->status === 'rejected')
                                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="status">
                                    <p class="font-semibold">Appointment request rejected</p>
                                    <p class="mt-1">Reason: {{ $appointment->rejection_reason ?? 'Please contact the clinic for more information.' }}</p>
                                </div>
                            @endif
                        </div>
                        @if (in_array($appointment->status, ['pending', 'confirmed'], true) && $appointment->appointmentSlot->starts_at->isFuture())
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('appointments.edit', $appointment) }}" class="rounded-xl border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Change time</a>
                                <form method="POST" action="{{ route('appointments.cancel', $appointment) }}" onsubmit="return confirm('Cancel this appointment request?')">
                                    @csrf
                                    <button class="rounded-xl border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Cancel</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No appointments yet. Book a time that works for you.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $appointments->links() }}</div>
    </section>
@endsection
