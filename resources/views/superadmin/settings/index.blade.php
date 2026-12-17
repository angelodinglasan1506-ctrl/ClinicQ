@extends('layouts.app')

@section('title', 'System settings')

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Super administrator</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">System settings</h1>
        <p class="mt-2 text-sm text-dwcc-muted">Control public registration and online appointment booking. Changes are recorded in the system audit log.</p>
        <form method="POST" action="{{ route('superadmin.settings.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            <label class="flex items-start gap-3 rounded-xl bg-dwcc-pale p-4">
                <input type="hidden" name="registration_enabled" value="0">
                <input type="checkbox" name="registration_enabled" value="1" @checked(old('registration_enabled', $registrationEnabled)) class="mt-1 rounded border-dwcc-green/30 text-dwcc-green">
                <span><span class="block font-semibold text-dwcc-deep">Allow public registration</span><span class="mt-1 block text-sm text-dwcc-muted">When disabled, new users cannot register themselves. Staff can still create accounts through authorized account management.</span></span>
            </label>
            <label class="flex items-start gap-3 rounded-xl bg-dwcc-pale p-4">
                <input type="hidden" name="appointment_booking_enabled" value="0">
                <input type="checkbox" name="appointment_booking_enabled" value="1" @checked(old('appointment_booking_enabled', $appointmentBookingEnabled)) class="mt-1 rounded border-dwcc-green/30 text-dwcc-green">
                <span><span class="block font-semibold text-dwcc-deep">Allow online appointment booking</span><span class="mt-1 block text-sm text-dwcc-muted">When disabled, patients cannot open or submit online appointment bookings.</span></span>
            </label>
            <button class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Save system settings</button>
        </form>
    </section>
@endsection
