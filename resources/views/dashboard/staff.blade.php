@extends('layouts.app')

@section('title', 'Clinic dashboard')

@section('content')
    <div class="space-y-8">
        <section class="rounded-3xl bg-dwcc-forest px-6 py-8 text-white sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-white/75">Clinic staff</p>
            <h1 class="mt-2 text-3xl font-bold">Clinic operations</h1>
            <p class="mt-2 text-white/85">Review appointments, manage today’s queue, and keep essential supplies available.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('clinic.queue.index') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-dwcc-deep hover:bg-dwcc-mint">Manage queue</a>
                <a href="{{ route('queue.board') }}" class="rounded-xl border border-white/50 px-5 py-3 text-sm font-bold text-white hover:bg-white/10">Public queue board</a>
                <a href="{{ route('clinic.appointments.index') }}" class="rounded-xl border border-white/50 px-5 py-3 text-sm font-bold text-white hover:bg-white/10">Appointments</a>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <div class="rounded-2xl border border-dwcc-line bg-white p-6">
                <h2 class="text-lg font-bold text-dwcc-deep">Today’s queue</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left text-sm">
                        <thead class="border-b border-dwcc-line text-xs uppercase text-dwcc-muted">
                            <tr><th class="py-3 pr-4">Queue</th><th class="py-3 pr-4">Patient</th><th class="py-3 pr-4">Visit</th><th class="py-3">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-dwcc-line">
                            @forelse ($todayQueue as $queueRecord)
                                <tr>
                                    <td class="py-3 pr-4 font-bold text-dwcc-green">Q{{ str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}</td>
                                    <td class="py-3 pr-4">{{ $queueRecord->patientProfile->user->name }}</td>
                                    <td class="py-3 pr-4">{{ $queueRecord->appointment?->reason ?? 'Walk-in' }}</td>
                                    <td class="py-3 capitalize">{{ str_replace('_', ' ', $queueRecord->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-5 text-center text-dwcc-muted">No patients are in the queue today.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="space-y-6">
                <section class="rounded-2xl border border-dwcc-line bg-white p-6">
                    <h2 class="text-lg font-bold text-dwcc-deep">Appointments today</h2>
                    <p class="mt-2 text-3xl font-bold text-dwcc-green">{{ $todayAppointments->count() }}</p>
                    <a href="{{ route('clinic.appointments.index') }}" class="mt-3 inline-flex text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">Review appointments</a>
                </section>
                <section class="rounded-2xl border border-dwcc-line bg-white p-6">
                    <h2 class="text-lg font-bold text-dwcc-deep">Low-stock items</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($lowStockItems as $item)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-dwcc-pale p-3 text-sm">
                                <span class="font-medium text-dwcc-deep">{{ $item->name }}</span>
                                <span class="font-bold text-dwcc-green">{{ $item->quantity }} {{ $item->unit }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-dwcc-muted">No items are currently at or below minimum stock.</p>
                        @endforelse
                    </div>
                    <a href="{{ route('clinic.inventory.index') }}" class="mt-4 inline-flex text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">Open inventory</a>
                </section>
            </div>
        </section>
    </div>
@endsection
