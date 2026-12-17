@extends('layouts.app')

@section('title', 'Clinic appointments')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div><p class="text-sm font-semibold text-dwcc-green">Clinic operations</p><h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Appointments</h1></div>
            <div class="flex flex-wrap gap-3">
                @if (auth()->user()->hasPermission(\App\Enums\Permission::ViewRejectedAppointmentArchive))
                    <a href="{{ route('clinic.appointments.archive') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Rejection archive</a>
                @endif
                <a href="{{ route('clinic.queue.index') }}" class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Open queue</a>
            </div>
        </div>
        <form method="GET" class="mt-6 grid gap-3 rounded-xl bg-dwcc-pale p-4 sm:grid-cols-[1fr_1fr_auto]">
            <label class="text-sm font-semibold text-dwcc-deep">Date
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2">
            </label>
            <label class="text-sm font-semibold text-dwcc-deep">Status
                <select name="status" class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'confirmed', 'checked_in', 'in_queue', 'in_consultation', 'completed', 'cancelled', 'rejected', 'no_show'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="self-end rounded-lg bg-dwcc-green px-4 py-2 font-semibold text-white hover:bg-dwcc-deep">Filter</button>
        </form>

        <div class="mt-6 space-y-3">
            @forelse ($appointments as $appointment)
                <article class="rounded-xl border border-dwcc-line p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-bold text-dwcc-deep">{{ $appointment->patientProfile->user->name }}</h2>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $appointment->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-dwcc-mint text-dwcc-deep' }}">{{ str_replace('_', ' ', $appointment->status) }}</span>
                            </div>
                            <p class="mt-2 text-sm text-dwcc-muted">{{ $appointment->appointmentSlot->starts_at->format('D, M j · g:i A') }} · {{ $appointment->reason }}</p>
                            <p class="mt-1 text-xs text-dwcc-muted">{{ $appointment->reference }}@if ($appointment->queueRecord) · Q{{ str_pad((string) $appointment->queueRecord->queue_number, 3, '0', STR_PAD_LEFT) }}@endif</p>
                            @if ($appointment->rejection_request_status === 'pending' && auth()->user()->hasPermission(\App\Enums\Permission::ViewClinicalRecords))
                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                    <p class="font-semibold">Nurse requested rejection</p>
                                    <p class="mt-1">{{ $appointment->rejection_request_reason }}</p>
                                </div>
                            @endif
                            @if ($appointment->status === 'rejected' && auth()->user()->hasPermission(\App\Enums\Permission::ViewClinicalRecords))
                                <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <p class="font-semibold">Appointment rejected and archived</p>
                                    <p class="mt-1">Reason: {{ $appointment->rejection_reason ?? 'No rejection reason was recorded.' }}</p>
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($appointment->status === 'pending')
                                @if (auth()->user()->hasPermission(\App\Enums\Permission::ReviewAppointments))
                                    <form method="POST" action="{{ route('clinic.appointments.confirm', $appointment) }}">@csrf<button class="rounded-lg bg-dwcc-green px-3 py-2 text-xs font-bold text-white hover:bg-dwcc-deep">Confirm</button></form>
                                @endif
                                @if (auth()->user()->hasPermission(\App\Enums\Permission::RejectAppointments))
                                    <details class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs text-red-700">
                                        <summary class="cursor-pointer font-bold">Reject</summary>
                                        <form method="POST" action="{{ route('clinic.appointments.reject', $appointment) }}" class="mt-3 w-64 space-y-2">
                                            @csrf
                                            <label class="block font-semibold">Final rejection reason
                                                <textarea name="reason" required minlength="10" maxlength="1000" rows="3" class="mt-1 block w-full rounded-lg border border-red-200 px-3 py-2 text-sm text-dwcc-deep" placeholder="Explain why this request cannot be approved."></textarea>
                                            </label>
                                            <button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">Confirm rejection</button>
                                        </form>
                                    </details>
                                @elseif (auth()->user()->hasPermission(\App\Enums\Permission::RequestAppointmentRejection))
                                    @if ($appointment->rejection_request_status === 'pending')
                                        <span class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">Rejection requested</span>
                                    @else
                                        <details class="rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs text-amber-800">
                                            <summary class="cursor-pointer font-bold">Request rejection</summary>
                                            <form method="POST" action="{{ route('clinic.appointments.rejection-request', $appointment) }}" class="mt-3 w-64 space-y-2">
                                                @csrf
                                                <label class="block font-semibold">Reason for request
                                                    <textarea name="reason" required minlength="10" maxlength="1000" rows="3" class="mt-1 block w-full rounded-lg border border-amber-200 px-3 py-2 text-sm text-dwcc-deep" placeholder="Explain why a doctor should review this request."></textarea>
                                                </label>
                                                <button class="rounded-lg bg-amber-700 px-3 py-2 text-xs font-bold text-white hover:bg-amber-800">Send to doctor</button>
                                            </form>
                                        </details>
                                    @endif
                                @endif
                            @elseif ($appointment->status === 'confirmed' && $appointment->appointmentSlot->starts_at->isToday() && auth()->user()->hasPermission(\App\Enums\Permission::CheckInPatients))
                                <form method="POST" action="{{ route('clinic.appointments.check-in', $appointment) }}">@csrf<button class="rounded-lg bg-dwcc-green px-3 py-2 text-xs font-bold text-white hover:bg-dwcc-deep">Check in</button></form>
                            @endif
                            @if ($appointment->status === 'completed' && auth()->user()->hasPermission(\App\Enums\Permission::IssueClinicPasses))
                                <form method="POST" action="{{ route('clinic.documents.issue', $appointment) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <select name="type" class="rounded-lg border border-dwcc-green/25 bg-white px-2 py-2 text-xs text-dwcc-deep">
                                        <option value="clinic_pass">Clinic pass</option>
                                        @if (auth()->user()->hasPermission(\App\Enums\Permission::IssueMedicalCertificates))
                                            <option value="medical_certificate">Medical certificate</option>
                                        @endif
                                    </select>
                                    <button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-xs font-semibold text-dwcc-green hover:bg-dwcc-mint">Issue document</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No appointments match this view.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $appointments->links() }}</div>
    </section>
@endsection
