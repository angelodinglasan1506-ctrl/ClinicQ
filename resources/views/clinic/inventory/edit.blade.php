@extends('layouts.app')

@section('title', 'Manage inventory item')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        @can('update', $item)
        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-bold text-dwcc-deep">Manage {{ $item->name }}</h1>
            <form method="POST" action="{{ route('clinic.inventory.update', $item) }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <label class="text-sm font-semibold text-dwcc-deep">SKU<input name="sku" value="{{ old('sku', $item->sku) }}" maxlength="80" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Name<input name="name" value="{{ old('name', $item->name) }}" maxlength="255" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Category<input name="category" value="{{ old('category', $item->category) }}" maxlength="120" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Unit<input name="unit" value="{{ old('unit', $item->unit) }}" maxlength="40" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Minimum stock<input type="number" name="minimum_stock" min="0" value="{{ old('minimum_stock', $item->minimum_stock) }}" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Expiry date<input type="date" name="expires_on" value="{{ old('expires_on', $item->expires_on?->toDateString()) }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Supplier<input name="supplier" value="{{ old('supplier', $item->supplier) }}" maxlength="255" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
                <label class="text-sm font-semibold text-dwcc-deep sm:col-span-2">Description<textarea name="description" rows="3" maxlength="2000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('description', $item->description) }}</textarea></label>
                <div class="flex gap-3 sm:col-span-2"><button class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Save details</button><a href="{{ route('clinic.inventory.index') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green">Back</a></div>
            </form>
        </section>
        @else
            <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
                <h1 class="text-2xl font-bold text-dwcc-deep">{{ $item->name }}</h1>
                <p class="mt-2 text-sm text-dwcc-muted">{{ $item->sku }} · {{ $item->category }} · {{ $item->quantity }} {{ $item->unit }} available</p>
            </section>
        @endcan

        <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
            <h2 class="text-lg font-bold text-dwcc-deep">Record stock movement</h2>
            <p class="mt-1 text-sm text-dwcc-muted">Available quantity: {{ $item->quantity }} {{ $item->unit }}</p>
            <form method="POST" action="{{ route('clinic.inventory.movements.store', $item) }}" class="mt-5 grid gap-4 sm:grid-cols-[1fr_1fr_2fr_auto]">
                @csrf
                <select name="type" required class="rounded-xl border border-dwcc-green/25 px-3 py-3 text-sm text-dwcc-deep"><option value="stock_in">Stock in</option><option value="stock_out">Stock out</option></select>
                <input type="number" name="quantity" min="1" required placeholder="Quantity" class="rounded-xl border border-dwcc-green/25 px-3 py-3 text-sm">
                <input name="notes" maxlength="2000" placeholder="Reason or reference (optional)" class="rounded-xl border border-dwcc-green/25 px-3 py-3 text-sm">
                <button class="rounded-xl bg-dwcc-green px-4 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Record</button>
            </form>
        </section>

        @can('delete', $item)
        <form method="POST" action="{{ route('clinic.inventory.destroy', $item) }}" onsubmit="return confirm('Archive this inventory item? Its transaction history will be retained.')">
            @csrf
            @method('DELETE')
            <button class="rounded-xl border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Archive item</button>
        </form>
        @endcan
    </div>
@endsection
