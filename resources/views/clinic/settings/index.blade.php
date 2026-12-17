@extends('layouts.app')

@section('title', 'Schedule')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <p class="text-sm font-semibold text-dwcc-green">Doctor</p>
            <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Schedule and clinic closures</h1>
            <p class="mt-2 text-sm text-dwcc-muted">Recurring schedules generate bookable slots for the next 30 days. Lunch-time slots are not generated.</p>
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('clinic.settings.schedules.store') }}" class="rounded-xl bg-dwcc-pale p-5">
                    @csrf
                    <h2 class="font-bold text-dwcc-deep">Add a weekly schedule</h2>
                    <div class="mt-4 space-y-3">
                        <label class="block text-sm font-semibold text-dwcc-deep">Day
                            <select name="day_of_week" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2">
                                @foreach ($days as $number => $day)
                                    <option value="{{ $number }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-sm font-semibold text-dwcc-deep">Opens<input type="time" name="opens_at" value="08:00" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                            <label class="text-sm font-semibold text-dwcc-deep">Closes<input type="time" name="closes_at" value="17:00" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-sm font-semibold text-dwcc-deep">Minutes per slot<input type="number" name="slot_duration_minutes" min="10" max="240" value="30" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                            <label class="text-sm font-semibold text-dwcc-deep">Slot capacity<input type="number" name="capacity" min="1" max="500" value="5" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                        </div>
                        <button class="rounded-lg bg-dwcc-green px-4 py-2 text-sm font-bold text-white hover:bg-dwcc-deep">Save schedule</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('clinic.settings.closed-dates.store') }}" class="rounded-xl bg-dwcc-pale p-5">
                    @csrf
                    <h2 class="font-bold text-dwcc-deep">Add a closure date</h2>
                    <label class="mt-4 block text-sm font-semibold text-dwcc-deep">Date<input type="date" name="closed_on" min="{{ today()->toDateString() }}" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                    <label class="mt-3 block text-sm font-semibold text-dwcc-deep">Reason <span class="font-normal text-dwcc-muted">(optional)</span><input name="reason" maxlength="255" class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                    <button class="mt-4 rounded-lg bg-dwcc-green px-4 py-2 text-sm font-bold text-white hover:bg-dwcc-deep">Add closure</button>
                </form>
            </div>
        </section>

        <section id="slots" class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <div>
                <h2 class="text-xl font-bold text-dwcc-deep">Appointment slots</h2>
                <p class="mt-2 text-sm text-dwcc-muted">Create one-time slots or disable slots without bookings. Weekly schedules generate slots automatically.</p>
            </div>
            <form method="POST" action="{{ route('clinic.slots.store') }}" class="mt-5 grid gap-4 rounded-xl bg-dwcc-pale p-5 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <label class="text-sm font-semibold text-dwcc-deep">Starts at<input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Ends at<input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Maximum bookings<input type="number" name="capacity" min="1" max="500" value="{{ old('capacity', 5) }}" required class="mt-1 block w-full rounded-lg border border-dwcc-green/25 bg-white px-3 py-2"></label>
                <div class="flex items-end"><button class="rounded-lg bg-dwcc-green px-4 py-2 text-sm font-bold text-white hover:bg-dwcc-deep">Create slot</button></div>
            </form>
            <div class="mt-5 space-y-3">
                @forelse ($slots as $slot)
                    <article class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-dwcc-pale p-4">
                        <div>
                            <p class="font-semibold text-dwcc-deep">{{ $slot->starts_at->format('D, M j · g:i A') }}–{{ $slot->ends_at->format('g:i A') }}</p>
                            <p class="mt-1 text-sm text-dwcc-muted">{{ $slot->active_appointments_count }} active bookings · capacity {{ $slot->capacity }} · {{ $slot->is_active ? 'Active' : 'Disabled' }}</p>
                        </div>
                        @if ($slot->is_active)
                            <form method="POST" action="{{ route('clinic.slots.disable', $slot) }}">@csrf<button class="rounded-lg border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Disable</button></form>
                        @endif
                    </article>
                @empty
                    <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No appointment slots are configured.</p>
                @endforelse
            </div>
            <div class="mt-6">{{ $slots->links() }}</div>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <article class="rounded-2xl border border-dwcc-line bg-white p-6">
                <h2 class="font-bold text-dwcc-deep">Recurring schedules</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($schedules as $schedule)
                        <div class="rounded-xl bg-dwcc-pale p-4 text-sm">
                            <p class="font-semibold text-dwcc-deep">{{ $days[$schedule->day_of_week] }} · {{ \Illuminate\Support\Carbon::parse($schedule->opens_at)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($schedule->closes_at)->format('g:i A') }}</p>
                            <p class="mt-1 text-dwcc-muted">{{ $schedule->slot_duration_minutes }} minute slots · capacity {{ $schedule->capacity }} · {{ $schedule->is_active ? 'Active' : 'Inactive' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-dwcc-muted">No weekly schedule configured.</p>
                    @endforelse
                </div>
            </article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-6">
                <h2 class="font-bold text-dwcc-deep">Upcoming closures</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($closedDates as $closedDate)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-dwcc-pale p-4 text-sm">
                            <div><p class="font-semibold text-dwcc-deep">{{ $closedDate->closed_on->format('D, M j, Y') }}</p><p class="mt-1 text-dwcc-muted">{{ $closedDate->reason ?: 'Clinic closed' }}</p></div>
                            <form method="POST" action="{{ route('clinic.settings.closed-dates.destroy', $closedDate) }}">@csrf @method('DELETE')<button class="rounded-lg border border-dwcc-green/30 px-3 py-2 text-xs font-semibold text-dwcc-green hover:bg-white">Remove</button></form>
                        </div>
                    @empty
                        <p class="text-sm text-dwcc-muted">No upcoming closures.</p>
                    @endforelse
                </div>
            </article>
        </section>
    </div>
@endsection
