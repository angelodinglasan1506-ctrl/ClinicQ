@extends('layouts.app')

@section('title', 'User accounts')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <div><p class="text-sm font-semibold text-dwcc-green">{{ $canManageSystemAccounts ? 'Super administrator' : 'Doctor' }}</p><h1 class="mt-1 text-2xl font-bold text-dwcc-deep">User accounts</h1><p class="mt-2 text-sm text-dwcc-muted">Manage account details and activation. Only a Super Admin can assign Doctor or Super Admin roles.</p></div>
        <details class="mt-6 rounded-xl border border-dwcc-line p-4">
            <summary class="block cursor-pointer rounded-lg px-2 py-1 font-semibold text-dwcc-green transition-colors hover:bg-dwcc-mint hover:text-dwcc-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green">Create a clinic account</summary>
            <form method="POST" action="{{ route($canManageSystemAccounts ? 'superadmin.users.store' : 'clinic.users.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <label class="text-sm font-semibold text-dwcc-deep">Name<input name="name" value="{{ old('name') }}" required maxlength="255" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Email<input type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Role<select name="role" required class="mt-1 block w-full rounded-lg border border-dwcc-line bg-white px-3 py-2">@foreach ($roles as $role)<option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ str_replace('_', ' ', $role->value) }}</option>@endforeach</select></label>
                <label class="text-sm font-semibold text-dwcc-deep">Department<input name="department" value="{{ old('department') }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Password<input type="password" name="password" minlength="6" pattern="(?=.*[0-9]).{6,}" title="Use at least 6 characters and include at least one number." required autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Confirm password<input type="password" name="password_confirmation" minlength="6" required autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Student / employee ID<input name="student_employee_id" value="{{ old('student_employee_id') }}" maxlength="50" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Patient contact number<input name="contact_number" type="tel" inputmode="numeric" pattern="[0-9]{11}" minlength="11" maxlength="11" title="Enter exactly 11 digits (0-9)." value="{{ old('contact_number') }}" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"><span class="mt-1 block text-xs font-normal text-dwcc-muted">Patient accounts need 11 digits (0-9); leave blank for staff.</span></label>
                <label class="text-sm font-semibold text-dwcc-deep">Year level<input name="year_level" value="{{ old('year_level') }}" maxlength="80" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep">Staff employee ID<input name="employee_id" value="{{ old('employee_id') }}" maxlength="50" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <label class="text-sm font-semibold text-dwcc-deep sm:col-span-2">Staff position<input name="position" value="{{ old('position') }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-dwcc-line px-3 py-2"></label>
                <p class="text-xs text-dwcc-muted sm:col-span-2">Passwords must be at least 6 characters and include one number. Other character types are optional.</p>
                <button class="w-fit rounded-lg bg-dwcc-green px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-dwcc-deep hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green">Create account</button>
            </form>
        </details>
        <div class="mt-6 space-y-3">
            @foreach ($users as $user)
                <article class="rounded-xl bg-dwcc-pale p-4">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div><h2 class="font-semibold text-dwcc-deep">{{ $user->name }}</h2><p class="mt-1 text-sm text-dwcc-muted">{{ $user->email }}</p></div>
                        <span class="rounded-full bg-white px-3 py-2 text-sm font-semibold capitalize text-dwcc-deep">{{ str_replace('_', ' ', $user->role->value) }} · {{ $user->is_active ? 'Active' : 'Deactivated' }}{{ auth()->user()->is($user) ? ' · you' : '' }}</span>
                    </div>
                    @unless (auth()->user()->is($user))
                        <div class="mt-4 flex flex-wrap items-end gap-3">
                            <form method="POST" action="{{ route($canManageSystemAccounts ? 'superadmin.users.update' : 'clinic.users.update', $user) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                                @method('PUT')
                                <label class="text-xs font-semibold text-dwcc-deep">Name<input name="name" value="{{ $user->name }}" required maxlength="255" class="mt-1 block rounded-lg border border-dwcc-green/25 bg-white px-3 py-2 text-sm"></label>
                                <label class="text-xs font-semibold text-dwcc-deep">Email<input name="email" type="email" value="{{ $user->email }}" required maxlength="255" class="mt-1 block rounded-lg border border-dwcc-green/25 bg-white px-3 py-2 text-sm"></label>
                                <button class="rounded-lg border border-dwcc-green/30 bg-white px-3 py-2 text-sm font-semibold text-dwcc-green transition-colors hover:border-dwcc-green hover:bg-dwcc-green hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green">Save details</button>
                            </form>
                            @if ($canManageSystemAccounts)
                                <form method="POST" action="{{ route('superadmin.users.role.update', $user) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label class="text-xs font-semibold text-dwcc-deep">Access level<select name="role" aria-label="Access level for {{ $user->email }}" class="mt-1 block rounded-lg border border-dwcc-green/25 bg-white px-3 py-2 text-sm capitalize text-dwcc-deep">@foreach ($roles as $role)<option value="{{ $role->value }}" @selected($user->role === $role)>{{ str_replace('_', ' ', $role->value) }}</option>@endforeach</select></label>
                                    <button class="rounded-lg bg-dwcc-green px-3 py-2 text-sm font-semibold text-white transition-colors hover:bg-dwcc-deep hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green">Save role</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route($canManageSystemAccounts ? 'superadmin.users.activation.update' : 'clinic.users.activation.update', $user) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                <button class="rounded-lg border px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 {{ $user->is_active ? 'border-red-300 bg-red-50 text-red-700 hover:border-red-600 hover:bg-red-600 hover:text-white focus-visible:outline-red-600' : 'border-dwcc-green/30 bg-white text-dwcc-green hover:border-dwcc-green hover:bg-dwcc-green hover:text-white focus-visible:outline-dwcc-green' }}">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </div>
                    @endunless
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $users->links() }}</div>
    </section>
@endsection
