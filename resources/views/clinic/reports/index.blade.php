@extends('layouts.app')

@section('title', 'Clinic reports')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div><p class="text-sm font-semibold text-dwcc-green">{{ $canViewClinicalReports ? 'Clinical care' : 'Administration' }}</p><h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Clinic reports</h1></div>
            </div>
            <form method="GET" class="mt-5 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                <label class="text-sm font-semibold text-dwcc-deep">From<input type="date" name="from" value="{{ $from }}" class="mt-1 block w-full rounded-lg border border-dwcc-green/25 px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">To<input type="date" name="to" value="{{ $to }}" class="mt-1 block w-full rounded-lg border border-dwcc-green/25 px-3 py-2"></label>
                <button class="self-end rounded-lg border border-dwcc-green/30 px-4 py-2 font-semibold text-dwcc-green hover:bg-dwcc-mint">Apply</button>
            </form>
        </section>

        <section class="grid gap-5 md:grid-cols-2">
            <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Completed clinic visits by day</h2><p class="mt-1 text-xs text-dwcc-muted">{{ $queueCount }} queue entries in period</p>
                <div class="mt-4 space-y-3">@forelse ($visitsByDay as $day)<div class="flex items-center justify-between gap-4 rounded-xl bg-dwcc-pale px-4 py-3 text-sm"><span class="text-dwcc-deep">{{ \Illuminate\Support\Carbon::parse($day->visit_date)->format('M j, Y') }}</span><strong class="text-dwcc-green">{{ $day->visit_count }}</strong></div>@empty<p class="text-sm text-dwcc-muted">No visits in this period.</p>@endforelse</div>
            </article>
            @if ($canViewClinicalReports)
                <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Common diagnoses</h2><div class="mt-4 space-y-3">@forelse ($commonDiagnoses as $diagnosis)<div class="flex items-center justify-between gap-4 rounded-xl bg-dwcc-pale px-4 py-3 text-sm"><span class="text-dwcc-deep">{{ $diagnosis->diagnosis }}</span><strong class="text-dwcc-green">{{ $diagnosis->diagnosis_count }}</strong></div>@empty<p class="text-sm text-dwcc-muted">No diagnosis data in this period.</p>@endforelse</div></article>
            @endif
            <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Peak appointment hours</h2><div class="mt-4 space-y-3">@forelse ($peakHours as $hour)<div class="flex items-center justify-between gap-4 rounded-xl bg-dwcc-pale px-4 py-3 text-sm"><span class="text-dwcc-deep">{{ str_pad((string) $hour->appointment_hour, 2, '0', STR_PAD_LEFT) }}:00</span><strong class="text-dwcc-green">{{ $hour->appointment_count }} appointments</strong></div>@empty<p class="text-sm text-dwcc-muted">No appointment data in this period.</p>@endforelse</div></article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-6"><h2 class="font-bold text-dwcc-deep">Inventory usage</h2><div class="mt-4 space-y-3">@forelse ($inventoryUsage as $movement)<div class="flex items-center justify-between gap-4 rounded-xl bg-dwcc-pale px-4 py-3 text-sm"><span class="text-dwcc-deep">{{ $movement->inventoryItem->name }}</span><strong class="text-dwcc-green">{{ $movement->quantity }} {{ $movement->inventoryItem->unit }}</strong></div>@empty<p class="text-sm text-dwcc-muted">No inventory usage in this period.</p>@endforelse</div></article>
        </section>
    </div>
@endsection
