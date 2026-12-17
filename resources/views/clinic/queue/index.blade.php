@extends('layouts.app')

@section('title', 'Queue management')

@section('content')
    <div class="space-y-6">
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-dwcc-green">Clinic operations · {{ now()->format('l, F j') }}</p>
                <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Queue management</h1>
            </div>
            <a href="{{ route('queue.board') }}" class="rounded-xl border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Public queue board</a>
        </section>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Queue KPIs">
            <article class="rounded-2xl bg-dwcc-forest p-5 text-white">
                <h2 class="text-sm font-semibold text-white/80">Waiting</h2>
                <p class="mt-2 text-3xl font-extrabold">{{ $waitingCount }}</p>
            </article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-5">
                <h2 class="text-sm font-semibold text-dwcc-muted">In consultation</h2>
                <p class="mt-2 text-3xl font-extrabold text-dwcc-deep">{{ $inConsultationCount }}</p>
            </article>
            <article class="rounded-2xl border border-dwcc-line bg-dwcc-mint p-5">
                <h2 class="text-sm font-semibold text-dwcc-muted">Completed</h2>
                <p class="mt-2 text-3xl font-extrabold text-dwcc-green">{{ $completedCount }}</p>
            </article>
        </section>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::Nurse, \App\Enums\UserRole::Doctor))
            <div class="grid items-start gap-5 lg:grid-cols-2">
                <form method="POST" action="{{ route('clinic.queue.call-next') }}" class="flex min-h-28 self-start flex-col items-stretch justify-center gap-4 rounded-2xl border border-dwcc-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                    @csrf
                    <div class="min-w-0 flex-1"><h2 class="font-bold text-dwcc-deep">Call next patient</h2><p class="mt-1 text-sm text-dwcc-muted">Only confirmed or checked-in appointments and walk-ins are called.</p></div>
                    <button class="shrink-0 rounded-xl bg-dwcc-green px-4 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Call next</button>
                </form>
                <section class="rounded-2xl border border-dwcc-line bg-white p-5">
                    <h2 class="font-bold text-dwcc-deep">Register a walk-in</h2>
                    <form method="GET" action="{{ route('clinic.queue.index') }}" class="mt-3 flex gap-2">
                        <input name="patient_search" value="{{ $patientSearch }}" maxlength="120" class="min-w-0 flex-1 rounded-lg border border-dwcc-green/25 px-3 py-2 text-sm" placeholder="Search patient name or ID">
                        <button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Search</button>
                    </form>
                    <form method="POST" action="{{ route('clinic.queue.walk-in') }}" class="mt-3 flex flex-wrap gap-3">
                        @csrf
                        <select name="patient_profile_id" required class="min-w-0 flex-1 rounded-xl border border-dwcc-green/25 bg-white px-3 py-3 text-sm text-dwcc-deep">
                            <option value="">Choose an existing patient</option>
                            @foreach ($patientProfiles as $profile)
                                <option value="{{ $profile->id }}">{{ $profile->user->name }} · {{ $profile->student_employee_id }}</option>
                            @endforeach
                        </select>
                        <button class="rounded-xl border border-dwcc-green/30 px-4 py-3 text-sm font-bold text-dwcc-green hover:bg-dwcc-mint">Add walk-in</button>
                    </form>
                    <p class="mt-2 text-xs text-dwcc-muted">Patients must have an account. New patient registration can be completed first.</p>
                </section>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-dwcc-line bg-white">
            <div class="border-b border-dwcc-line px-5 py-4"><h2 class="font-bold text-dwcc-deep">Today’s patients</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="bg-dwcc-pale text-xs uppercase text-dwcc-muted"><tr><th class="px-5 py-3">Queue</th><th class="px-5 py-3">Patient</th><th class="px-5 py-3">Visit</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Actions</th></tr></thead>
                    <tbody class="divide-y divide-dwcc-line">
                        @forelse ($queue as $queueRecord)
                            <tr>
                                <td class="px-5 py-4 font-bold text-dwcc-green">Q{{ str_pad((string) $queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-5 py-4 font-medium text-dwcc-deep">{{ $queueRecord->patientProfile->user->name }}</td>
                                <td class="px-5 py-4 text-dwcc-muted">{{ $queueRecord->appointment?->reason ?? 'Walk-in' }}</td>
                                <td class="px-5 py-4 capitalize text-dwcc-deep">{{ str_replace('_', ' ', $queueRecord->status) }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($queueRecord->status === 'called' && (auth()->user()->hasPermission(\App\Enums\Permission::RecordNursingAssessments) || auth()->user()->hasPermission(\App\Enums\Permission::RecordConsultations)))
                                            <form method="POST" action="{{ route('clinic.queue.start', $queueRecord) }}">@csrf<button class="rounded-lg bg-dwcc-green px-3 py-2 text-xs font-bold text-white hover:bg-dwcc-deep">Start visit</button></form>
                                        @endif
                                        @if (in_array($queueRecord->status, ['called', 'skipped'], true))
                                            @if ($queueRecord->status === 'called')
                                                <form method="POST" action="{{ route('clinic.queue.skip', $queueRecord) }}">@csrf<button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-xs font-semibold text-dwcc-green hover:bg-dwcc-mint">Skip</button></form>
                                            @else
                                                <form method="POST" action="{{ route('clinic.queue.recall', $queueRecord) }}">@csrf<button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-xs font-semibold text-dwcc-green hover:bg-dwcc-mint">Recall</button></form>
                                            @endif
                                            <form method="POST" action="{{ route('clinic.queue.no-show', $queueRecord) }}">@csrf<button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-xs font-semibold text-dwcc-green hover:bg-dwcc-mint">No-show</button></form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-dwcc-muted">The queue is clear for today.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
