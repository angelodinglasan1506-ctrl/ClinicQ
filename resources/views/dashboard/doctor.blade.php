@extends('layouts.app')

@section('title', 'Doctor dashboard')

@section('content')
    <div class="space-y-8">
        <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-5" aria-label="Clinic KPIs">
            @foreach (['Patients' => $stats['patients'], 'Appointments today' => $stats['appointments'], 'Waiting' => $stats['waiting'], 'Completed' => $stats['completed'], 'Low stock' => $stats['lowStock']] as $label => $value)
                <article class="flex min-h-36 flex-col justify-between rounded-2xl border border-dwcc-line bg-white p-6">
                    <p class="text-base font-semibold text-dwcc-muted">{{ $label }}</p>
                    <p class="mt-5 text-4xl font-extrabold text-dwcc-green">{{ $value }}</p>
                </article>
            @endforeach
        </section>

        @include('dashboard.partials.live-queue')
        <section class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <div class="rounded-2xl border border-dwcc-line bg-white p-6">
                <h2 class="text-lg font-bold text-dwcc-deep">Today’s consultation queue</h2>
                <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[44rem] text-left text-sm"><thead class="border-b border-dwcc-line text-xs uppercase text-dwcc-muted"><tr><th class="py-3 pr-4">Queue</th><th class="py-3 pr-4">Patient</th><th class="py-3 pr-4">Appointment time</th><th class="py-3 pr-4">Visit</th><th class="py-3">Status</th></tr></thead><tbody class="divide-y divide-dwcc-line">
                    @forelse ($todayQueue as $queueRecord)
                        <tr>
                            <td class="py-3 pr-4 font-bold text-dwcc-green">Q{{ str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-3 pr-4">{{ $queueRecord->patientProfile->user->name }}</td>
                            <td class="py-3 pr-4 font-semibold text-dwcc-deep">{{ $queueRecord->appointment?->appointmentSlot?->starts_at?->format('g:i A') ?? 'Walk-in' }}</td>
                            <td class="py-3 pr-4">{{ $queueRecord->appointment?->reason ?? 'Walk-in' }}</td>
                            <td class="py-3 capitalize">{{ str_replace('_', ' ', $queueRecord->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-5 text-center text-dwcc-muted">No patients are in the queue today.</td></tr>
                    @endforelse
                </tbody></table></div>
            </div>
            <section class="overflow-hidden rounded-2xl border border-dwcc-line bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-dwcc-line px-5 py-4">
                    <h2 class="text-lg font-bold text-dwcc-deep">Today’s appointments</h2>
                    <a href="{{ route('clinic.appointments.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">Review appointments</a>
                </div>
                <div class="overflow-x-auto px-5">
                    <table class="w-full min-w-[36rem] text-left text-sm">
                        <thead class="border-b border-dwcc-line text-xs uppercase text-dwcc-muted"><tr><th class="py-3 pr-4">Time</th><th class="py-3 pr-4">Patient</th><th class="py-3 pr-4">Visit</th><th class="py-3">Status</th></tr></thead>
                        <tbody class="divide-y divide-dwcc-line">
                            @forelse ($todayAppointments as $appointment)
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-dwcc-deep">{{ $appointment->appointmentSlot->starts_at->format('g:i A') }}</td>
                                    <td class="py-3 pr-4">{{ $appointment->patientProfile->user->name }}</td>
                                    <td class="py-3 pr-4">{{ $appointment->reason }}</td>
                                    <td class="py-3 capitalize">{{ str_replace('_', ' ', $appointment->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-5 text-center text-dwcc-muted">No appointments scheduled today.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </div>
@endsection
