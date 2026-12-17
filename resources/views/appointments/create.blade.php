@extends('layouts.app')

@section('title', 'Book an appointment')

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Patient portal</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">Request an appointment</h1>
        <p class="mt-2 text-sm text-dwcc-muted">Choose an available clinic time. Your appointment will be confirmed by clinic staff.</p>
        <form method="POST" action="{{ route('appointments.store') }}" class="mt-6 space-y-5">
            @csrf
            @include('appointments.slot-picker', ['slots' => $slots])
            <label class="block text-sm font-semibold text-dwcc-deep">Reason for visit
                <select name="reason" required class="mt-2 w-full rounded-xl border border-dwcc-green/25 bg-white px-4 py-3 text-sm text-dwcc-deep focus:border-dwcc-green focus:outline-none focus:ring-2 focus:ring-dwcc-green/20">
                    <option value="">Select a reason</option>
                    @foreach (['General Consultation', 'Headache', 'Fever', 'Cough and Colds', 'Stomach Pain', 'Injury or Wound', 'Medical Certificate Request', 'Follow-up Consultation', 'Other Concerns'] as $reason)
                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-dwcc-deep">Additional details <span class="font-normal text-dwcc-muted">(optional)</span>
                <textarea name="reason_details" rows="4" maxlength="2000" class="mt-2 w-full rounded-xl border border-dwcc-green/25 px-4 py-3 text-sm text-dwcc-deep focus:border-dwcc-green focus:outline-none focus:ring-2 focus:ring-dwcc-green/20">{{ old('reason_details') }}</textarea>
            </label>
            <div class="flex flex-wrap gap-3">
                <button @disabled($slots->isEmpty()) class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep disabled:cursor-not-allowed disabled:opacity-50">Submit request</button>
                <a href="{{ route('appointments.index') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Back to appointments</a>
            </div>
        </form>
    </section>
@endsection
