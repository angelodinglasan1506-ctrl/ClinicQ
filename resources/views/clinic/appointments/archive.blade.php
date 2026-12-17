@extends('layouts.app')

@section('title', 'Appointment rejection archive')

@section('content')
    <div class="space-y-8">
        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-dwcc-green">Doctor review</p>
                    <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Appointment rejection archive</h1>
                    <p class="mt-2 text-sm text-dwcc-muted">Review nurse requests and view rejected appointments. Appointment records are retained here, not deleted.</p>
                </div>
                <a href="{{ route('clinic.appointments.index') }}" class="rounded-xl border border-dwcc-green/30 px-4 py-3 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Back to appointments</a>
            </div>
        </section>

        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <div>
                <h2 class="text-lg font-bold text-dwcc-deep">Nurse rejection requests</h2>
                <p class="mt-1 text-sm text-dwcc-muted">A nurse's request does not reject the appointment. Confirm or reject it after reviewing the reason.</p>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($rejectionRequests as $appointment)
                    <article class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-dwcc-deep">{{ $appointment->patientProfile->user->name }}</h3>
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">Awaiting doctor review</span>
                                </div>
                                <p class="mt-2 text-sm text-dwcc-muted">{{ $appointment->appointmentSlot->starts_at->format('D, M j · g:i A') }} · {{ $appointment->reason }}</p>
                                <p class="mt-1 text-xs text-dwcc-muted">{{ $appointment->reference }} · Requested by {{ $appointment->rejectionRequester?->name ?? 'Nursing staff' }} on {{ $appointment->rejection_requested_at?->format('M j, Y g:i A') }}</p>
                                <div class="mt-3 rounded-lg border border-amber-200 bg-white px-4 py-3 text-sm text-amber-950">
                                    <p class="font-semibold">Nurse's reason</p>
                                    <p class="mt-1">{{ $appointment->rejection_request_reason }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('clinic.appointments.confirm', $appointment) }}">
                                    @csrf
                                    <button class="rounded-lg bg-dwcc-green px-3 py-2 text-xs font-bold text-white hover:bg-dwcc-deep">Confirm appointment</button>
                                </form>
                                <details class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs text-red-700">
                                    <summary class="cursor-pointer font-bold">Reject appointment</summary>
                                    <form method="POST" action="{{ route('clinic.appointments.reject', $appointment) }}" class="mt-3 w-64 space-y-2">
                                        @csrf
                                        <label class="block font-semibold">Final rejection reason
                                            <textarea name="reason" required minlength="10" maxlength="1000" rows="3" class="mt-1 block w-full rounded-lg border border-red-200 px-3 py-2 text-sm text-dwcc-deep">{{ $appointment->rejection_request_reason }}</textarea>
                                        </label>
                                        <button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">Confirm rejection</button>
                                    </form>
                                </details>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">There are no nurse rejection requests awaiting review.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $rejectionRequests->links() }}</div>
        </section>

        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <div>
                <h2 class="text-lg font-bold text-dwcc-deep">Rejected appointments</h2>
                <p class="mt-1 text-sm text-dwcc-muted">Rejected requests remain on file with their reason and reviewer.</p>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($rejectedAppointments as $appointment)
                    <article class="rounded-xl border border-red-200 bg-red-50/60 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-dwcc-deep">{{ $appointment->patientProfile->user->name }}</h3>
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Rejected · archived</span>
                                </div>
                                <p class="mt-2 text-sm text-dwcc-muted">{{ $appointment->appointmentSlot->starts_at->format('D, M j · g:i A') }} · {{ $appointment->reason }}</p>
                                <p class="mt-1 text-xs text-dwcc-muted">{{ $appointment->reference }} · Reviewed by {{ $appointment->reviewer?->name ?? 'Doctor' }} on {{ $appointment->reviewed_at?->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>
                        <div class="mt-3 rounded-lg border border-red-200 bg-white px-4 py-3 text-sm text-red-900">
                            <p class="font-semibold">Rejection reason</p>
                            <p class="mt-1">{{ $appointment->rejection_reason ?? 'No rejection reason was recorded.' }}</p>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No rejected appointments have been archived.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $rejectedAppointments->links() }}</div>
        </section>
    </div>
@endsection
