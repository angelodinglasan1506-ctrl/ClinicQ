@extends('layouts.app')

@section('title', 'Clinic inventory')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div><p class="text-sm font-semibold text-dwcc-green">Clinic operations</p><h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Medicine and supply inventory</h1></div>
            @can('create', \App\Models\InventoryItem::class)
                <a href="{{ route('clinic.inventory.create') }}" class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Add inventory item</a>
            @endcan
        </div>
        <div class="mt-5 flex flex-wrap gap-3 text-sm">
            <span class="rounded-xl bg-dwcc-mint px-4 py-3 font-semibold text-dwcc-deep">Low stock: {{ $lowStockCount }}</span>
            <span class="rounded-xl bg-dwcc-mint px-4 py-3 font-semibold text-dwcc-deep">Expiring in 60 days: {{ $expiringCount }}</span>
        </div>
        <div class="mt-6 space-y-4">
            @forelse ($items as $item)
                <article class="rounded-xl border border-dwcc-line p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2"><h2 class="font-bold text-dwcc-deep">{{ $item->name }}</h2><span class="rounded-full bg-dwcc-pale px-3 py-1 text-xs text-dwcc-muted">{{ $item->sku }}</span></div>
                            <p class="mt-2 text-sm text-dwcc-muted">{{ $item->category }} · {{ $item->quantity }} {{ $item->unit }} available · minimum {{ $item->minimum_stock }}</p>
                            <p class="mt-1 text-xs text-dwcc-muted">Expires {{ $item->expires_on?->format('M j, Y') ?? 'not specified' }} @if($item->isExpired()) · <strong class="text-dwcc-deep">Expired — do not issue</strong> @elseif($item->isLowStock()) · <strong class="text-dwcc-deep">Low stock</strong> @endif</p>
                        </div>
                        <a href="{{ route('clinic.inventory.edit', $item) }}" class="rounded-lg border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">{{ auth()->user()->can('update', $item) ? 'Manage' : 'View and record stock' }}</a>
                    </div>
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No inventory items have been added.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    </section>
@endsection
