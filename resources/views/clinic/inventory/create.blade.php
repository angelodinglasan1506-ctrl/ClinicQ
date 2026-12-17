@extends('layouts.app')

@section('title', 'Add inventory item')

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-dwcc-deep">Add an inventory item</h1>
        <form method="POST" action="{{ route('clinic.inventory.store') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
            @csrf
            <label class="text-sm font-semibold text-dwcc-deep">SKU<input name="sku" value="{{ old('sku') }}" maxlength="80" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Item name<input name="name" value="{{ old('name') }}" maxlength="255" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Category<input name="category" value="{{ old('category') }}" maxlength="120" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Unit<input name="unit" value="{{ old('unit') }}" maxlength="40" placeholder="boxes, tablets, bottles" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Opening quantity<input type="number" name="quantity" min="0" value="{{ old('quantity', 0) }}" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Minimum stock alert<input type="number" name="minimum_stock" min="0" value="{{ old('minimum_stock', 0) }}" required class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Expiry date <span class="font-normal text-dwcc-muted">(optional)</span><input type="date" name="expires_on" value="{{ old('expires_on') }}" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Supplier <span class="font-normal text-dwcc-muted">(optional)</span><input name="supplier" value="{{ old('supplier') }}" maxlength="255" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3"></label>
            <label class="text-sm font-semibold text-dwcc-deep sm:col-span-2">Description <span class="font-normal text-dwcc-muted">(optional)</span><textarea name="description" rows="3" maxlength="2000" class="mt-2 block w-full rounded-xl border border-dwcc-green/25 px-4 py-3">{{ old('description') }}</textarea></label>
            <div class="flex gap-3 sm:col-span-2"><button class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Add item</button><a href="{{ route('clinic.inventory.index') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green">Cancel</a></div>
        </form>
    </section>
@endsection
