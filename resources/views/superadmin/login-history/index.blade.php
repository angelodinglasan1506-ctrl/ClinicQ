@extends('layouts.app')

@section('title', 'Login history')

@section('content')
    <div class="space-y-6">
        <section class="rounded-3xl bg-dwcc-forest px-6 py-7 text-white sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-white/75">Super administrator</p>
            <h1 class="mt-2 text-3xl font-bold">Login history</h1>
            <p class="mt-2 text-white/85">Review successful logins, failed attempts, and logouts recorded by ClinicQ.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('superadmin.dashboard') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Dashboard</a>
                <a href="{{ route('superadmin.users.index') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Manage accounts</a>
                <a href="{{ route('superadmin.audit.index') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Audit log</a>
            </div>
        </section>

        <section class="rounded-2xl border border-dwcc-line bg-white p-5 sm:p-6">
            <form method="GET" action="{{ route('superadmin.login-history.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <label class="text-sm font-medium text-dwcc-deep">Event
                    <select name="event" class="mt-1 w-full rounded-lg border border-dwcc-line bg-white px-3 py-2">
                        <option value="">All events</option>
                        @foreach (['login' => 'Successful login', 'failed_login' => 'Failed login', 'logout' => 'Logout'] as $event => $label)
                            <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium text-dwcc-deep">Email
                    <input type="email" name="email" value="{{ $filters['email'] ?? '' }}" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <label class="text-sm font-medium text-dwcc-deep">From
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <label class="text-sm font-medium text-dwcc-deep">To
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <div class="flex items-end gap-2">
                    <button class="rounded-lg bg-dwcc-green px-4 py-2 text-sm font-semibold text-white hover:bg-dwcc-deep">Filter</button>
                    <a href="{{ route('superadmin.login-history.index') }}" class="rounded-lg border border-dwcc-line px-4 py-2 text-sm font-semibold text-dwcc-deep hover:bg-dwcc-pale">Clear</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-dwcc-line bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="border-b border-dwcc-line bg-dwcc-pale text-xs uppercase text-dwcc-muted">
                        <tr><th class="px-5 py-3">Time</th><th class="px-5 py-3">Account</th><th class="px-5 py-3">Event</th><th class="px-5 py-3">IP address</th><th class="px-5 py-3">Browser details</th></tr>
                    </thead>
                    <tbody class="divide-y divide-dwcc-line">
                        @forelse ($loginHistory as $history)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4">{{ $history->created_at->format('M j, Y g:i A') }}</td>
                                <td class="px-5 py-4">{{ $history->user?->name ?? 'Unregistered account' }}<span class="block text-xs text-dwcc-muted">{{ $history->email }}</span></td>
                                <td class="px-5 py-4 font-semibold capitalize text-dwcc-deep">{{ str_replace('_', ' ', $history->event) }}</td>
                                <td class="px-5 py-4">{{ $history->ip_address ?? 'Not recorded' }}</td>
                                <td class="max-w-sm break-all px-5 py-4 text-xs text-dwcc-muted">{{ $history->user_agent ?? 'Not recorded' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-dwcc-muted">No login events match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-dwcc-line px-5 py-4">{{ $loginHistory->links() }}</div>
        </section>
    </div>
@endsection
