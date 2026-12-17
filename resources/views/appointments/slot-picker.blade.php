@php
    $slotsByDate = $slots->groupBy(fn ($slot) => $slot->starts_at->toDateString());
    $selectedSlotId = old('appointment_slot_id');
@endphp

<div data-appointment-slot-picker class="space-y-5">
    @if ($slots->isEmpty())
        <p class="rounded-xl border border-dwcc-line bg-dwcc-pale px-4 py-3 text-sm text-dwcc-muted">There are no available appointment times right now. Please check again later.</p>
    @else
        <div>
            <p class="text-sm font-bold text-dwcc-deep">1. Choose a date</p>
            <p class="mt-1 text-sm text-dwcc-muted">Select an available day to see its appointment times.</p>
        </div>

        <div data-slot-date-controls hidden role="group" aria-label="Available appointment dates" class="grid grid-flow-col auto-cols-[5.5rem] gap-3 overflow-x-auto pb-2 sm:grid-flow-row sm:grid-cols-4 sm:auto-cols-auto lg:grid-cols-5">
            @foreach ($slotsByDate as $date => $dateSlots)
                @php
                    $dateValue = $dateSlots->first()->starts_at;
                @endphp
                <button
                    type="button"
                    data-slot-date-button
                    data-slot-date="{{ $date }}"
                    aria-pressed="false"
                    class="min-w-[5.5rem] rounded-xl border border-dwcc-line bg-white px-3 py-3 text-center text-dwcc-deep transition-colors hover:border-dwcc-green hover:bg-dwcc-mint aria-pressed:border-dwcc-green aria-pressed:bg-dwcc-green aria-pressed:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green"
                >
                    <span class="block text-xs font-semibold uppercase tracking-wide text-current">{{ $dateValue->format('D') }}</span>
                    <span class="mt-1 block text-2xl font-bold leading-none text-current">{{ $dateValue->format('j') }}</span>
                    <span class="mt-1 block text-xs font-semibold text-current">{{ $dateValue->format('M') }}</span>
                    <span class="mt-2 block text-[11px] font-medium text-current">{{ $dateSlots->count() }} {{ \Illuminate\Support\Str::plural('time', $dateSlots->count()) }}</span>
                </button>
            @endforeach
        </div>

        <div>
            <p class="mb-3 text-sm font-bold text-dwcc-deep">2. Choose a time</p>
            @foreach ($slotsByDate as $date => $dateSlots)
                @php
                    $dateValue = $dateSlots->first()->starts_at;
                @endphp
                <fieldset data-slot-group="{{ $date }}" class="mb-4 last:mb-0">
                    <legend class="mb-3 text-sm font-medium text-dwcc-muted">{{ $dateValue->format('l, F j') }}</legend>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($dateSlots as $slot)
                            @php
                                $slotId = 'appointment-slot-'.$slot->id;
                                $availableSpots = $slot->capacity - $slot->booked_count;
                            @endphp
                            <label for="{{ $slotId }}" class="block cursor-pointer">
                                <input
                                    id="{{ $slotId }}"
                                    type="radio"
                                    name="appointment_slot_id"
                                    value="{{ $slot->id }}"
                                    data-slot-option
                                    @checked((string) $selectedSlotId === (string) $slot->id)
                                    @required($loop->first)
                                    class="peer sr-only"
                                >
                                <span class="flex min-h-20 flex-col justify-center rounded-xl border border-dwcc-line bg-white px-3 py-3 transition-colors hover:border-dwcc-green hover:bg-dwcc-pale peer-checked:border-dwcc-green peer-checked:bg-dwcc-mint peer-checked:ring-2 peer-checked:ring-dwcc-green/20 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-dwcc-green">
                                    <span class="text-base font-bold text-dwcc-deep">{{ $slot->starts_at->format('g:i A') }}</span>
                                    <span class="mt-1 text-xs text-dwcc-muted">{{ $availableSpots }} {{ \Illuminate\Support\Str::plural('spot', $availableSpots) }} left</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    @endif
</div>
