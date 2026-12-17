@extends('layouts.app')

@section('title', 'Patient registration')

@section('content')
    <div class="mx-auto grid max-w-5xl gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
        <section class="pt-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-dwcc-green">DWCC campus clinic</p>
            <h1 class="mt-4 text-3xl font-semibold tracking-tight text-dwcc-deep sm:text-4xl">Create your ClinicQ account</h1>
            <p class="mt-4 max-w-md text-sm leading-6 text-dwcc-forest">Use your school or employee details to book appointments and follow your clinic queue.</p>
            <div class="mt-7 flex items-center gap-3 rounded-2xl border border-dwcc-line bg-white p-4">
                <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="" class="size-12 border border-dwcc-line bg-white object-contain">
                <p class="text-sm font-semibold text-dwcc-deep">Your account is a patient account. Clinic staff roles are assigned by a Super Admin.</p>
            </div>
        </section>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-5 rounded-3xl border border-dwcc-line bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-2 block text-sm font-semibold text-dwcc-deep">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="student_employee_id" class="mb-2 block text-sm font-semibold text-dwcc-deep">Student / employee ID</label>
                    <input id="student_employee_id" name="student_employee_id" type="text" value="{{ old('student_employee_id') }}" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="contact_number" class="mb-2 block text-sm font-semibold text-dwcc-deep">Contact number</label>
                    <input id="contact_number" name="contact_number" type="tel" inputmode="numeric" pattern="[0-9]{11}" minlength="11" maxlength="11" title="Enter exactly 11 digits (0-9)." value="{{ old('contact_number') }}" autocomplete="tel" aria-describedby="contact-number-help" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                    <span id="contact-number-help" class="mt-1 block text-xs font-normal text-dwcc-muted">Enter exactly 11 digits (0-9).</span>
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="mb-2 block text-sm font-semibold text-dwcc-deep">School email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="department" class="mb-2 block text-sm font-semibold text-dwcc-deep">Department / course <span class="font-normal text-dwcc-forest">(optional)</span></label>
                    <input id="department" name="department" type="text" value="{{ old('department') }}" class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="year_level" class="mb-2 block text-sm font-semibold text-dwcc-deep">Year level <span class="font-normal text-dwcc-forest">(optional)</span></label>
                    <input id="year_level" name="year_level" type="text" value="{{ old('year_level') }}" class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-dwcc-deep">Password</label>
                    <input id="password" name="password" type="password" minlength="6" pattern="(?=.*[0-9]).{6,}" title="Use at least 6 characters and include at least one number." autocomplete="new-password" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-dwcc-deep">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="6" autocomplete="new-password" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
                </div>
            </div>
            <p class="text-xs leading-5 text-dwcc-forest">Use at least 6 characters and include one number. Uppercase, lowercase, and special characters are optional.</p>
            <button type="submit" class="w-full rounded-full bg-dwcc-green px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-dwcc-deep">Create patient account</button>
            <p class="text-center text-sm text-dwcc-forest">Already registered? <a href="{{ route('login') }}" class="font-semibold text-dwcc-green underline underline-offset-4">Log in</a></p>
        </form>
    </div>
@endsection
