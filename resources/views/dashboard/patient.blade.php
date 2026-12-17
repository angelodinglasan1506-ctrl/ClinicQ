@extends('layouts.app')

@section('title', 'Patient dashboard')

@section('content')
    <div class="space-y-8">
        <section class="rounded-3xl bg-dwcc-forest px-6 py-8 text-white sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-white/75">Patient portal</p>
            <h1 class="mt-2 text-3xl font-bold">Welcome, {{ auth()->user()->name }}</h1>
            <p class="mt-2 max-w-2xl text-white/85">Book a visit, follow your queue, and review your clinic history securely.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('appointments.create') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-dwcc-deep hover:bg-dwcc-mint">Book an appointment</a>
                <a href="{{ route('queue.board') }}" class="rounded-xl border border-white/50 px-5 py-3 text-sm font-bold text-white hover:bg-white/10">Live queue board</a>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-dwcc-line bg-white p-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-bold text-dwcc-deep">Upcoming appointments</h2>
                    <a href="{{ route('appointments.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">View all</a>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($upcomingAppointments as $appointment)
                        <article class="rounded-xl bg-dwcc-pale p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-dwcc-deep">{{ $appointment->appointmentSlot->starts_at->format('D, M j · g:i A') }}</span>
                                <span class="rounded-full bg-dwcc-mint px-3 py-1 text-xs font-semibold capitalize text-dwcc-deep">{{ str_replace('_', ' ', $appointment->status) }}</span>
                            </div>
                            <p class="mt-2 text-sm text-dwcc-muted">{{ $appointment->reason }}</p>
                            @if ($appointment->queueRecord)
                                <p class="mt-1 text-sm font-semibold text-dwcc-green">Queue Q{{ str_pad((string) $appointment->queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-xl bg-dwcc-pale p-4 text-sm text-dwcc-muted">No upcoming appointments. Choose a slot to request a visit.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-2xl border border-dwcc-line bg-white p-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-bold text-dwcc-deep">Recent clinic visits</h2>
                    <a href="{{ route('records.own') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">My record</a>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($recentVisits as $visit)
                        <article class="rounded-xl bg-dwcc-pale p-4">
                            <p class="font-semibold text-dwcc-deep">{{ $visit->encountered_at->format('M j, Y') }}</p>
                            <p class="mt-1 text-sm text-dwcc-muted">{{ $visit->chief_complaint }}</p>
                        </article>
                    @empty
                        <p class="rounded-xl bg-dwcc-pale p-4 text-sm text-dwcc-muted">Your completed visits will appear here.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="rounded-2xl border border-dwcc-line bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-dwcc-deep">Notifications</h2>
                <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">View all</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($notifications as $notification)
                    <a href="{{ $notification->data['url'] ?? route('dashboard') }}" class="block rounded-xl bg-dwcc-pale p-4 text-sm text-dwcc-deep hover:bg-dwcc-mint">
                        {{ $notification->data['message'] ?? 'You have a clinic notification.' }}
                    </a>
                @empty
                    <p class="text-sm text-dwcc-muted">You are all caught up.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
