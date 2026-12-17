@extends('layouts.app')

@section('title', 'My profile')

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Patient account</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">My profile</h1>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <label class="text-sm font-semibold text-dwcc-deep">Name<input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Email<input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Student / employee ID<input name="student_employee_id" value="{{ old('student_employee_id', $patientProfile->student_employee_id) }}" required maxlength="50" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Contact number<input name="contact_number" type="tel" inputmode="numeric" pattern="[0-9]{11}" minlength="11" maxlength="11" title="Enter exactly 11 digits (0-9)." value="{{ old('contact_number', $patientProfile->contact_number) }}" required class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"><span class="mt-1 block text-xs font-normal text-dwcc-muted">Enter exactly 11 digits (0-9).</span></label>
            <label class="text-sm font-semibold text-dwcc-deep">Department<input name="department" value="{{ old('department', $patientProfile->department) }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
            <label class="text-sm font-semibold text-dwcc-deep">Year level<input name="year_level" value="{{ old('year_level', $patientProfile->year_level) }}" maxlength="80" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
            <button class="w-fit rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Save profile</button>
        </form>
    </section>
@endsection
