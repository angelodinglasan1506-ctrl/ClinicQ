@extends('layouts.app')

@section('title', 'Super administrator dashboard')

@section('content')
    <div class="space-y-8">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-dwcc-green">System administration</p>
            <h1 class="mt-1 text-3xl font-bold text-dwcc-deep">Super administrator dashboard</h1>
        </div>

        <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 xl:gap-6">
            <article class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-7">
                <p class="text-base font-medium text-dwcc-muted">Total accounts</p>
                <p class="mt-3 text-4xl font-bold text-dwcc-green">{{ $totalUsers }}</p>
            </article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-7">
                <p class="text-base font-medium text-dwcc-muted">Successful logins today</p>
                <p class="mt-3 text-4xl font-bold text-dwcc-green">{{ $successfulLoginsToday }}</p>
            </article>
            <article class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-7">
                <p class="text-base font-medium text-dwcc-muted">Failed logins today</p>
                <p class="mt-3 text-4xl font-bold text-dwcc-green">{{ $failedLoginsToday }}</p>
            </article>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <article class="rounded-2xl border border-dwcc-line bg-white p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-dwcc-deep">Accounts by access level</h2>
                    <a href="{{ route('superadmin.users.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">Manage</a>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Enums\UserRole::cases() as $role)
                        <div class="flex items-center justify-between rounded-xl bg-dwcc-pale px-4 py-3">
                            <span class="text-sm font-medium capitalize text-dwcc-deep">{{ str_replace('_', ' ', $role->value) }}</span>
                            <span class="font-bold text-dwcc-green">{{ $roleCounts[$role->value] ?? 0 }}</span>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="rounded-2xl border border-dwcc-line bg-white p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-dwcc-deep">Recent audit activity</h2>
                    <a href="{{ route('superadmin.audit.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">View all</a>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse ($recentAuditLogs as $auditLog)
                        <div class="rounded-xl bg-dwcc-pale px-4 py-3">
                            <p class="font-semibold text-dwcc-deep">{{ str_replace(['_', '.'], ' ', $auditLog->action) }}</p>
                            <p class="mt-1 text-sm text-dwcc-muted">{{ $auditLog->user?->name ?? 'System' }} · {{ $auditLog->created_at->format('M j, Y g:i A') }}</p>
                        </div>
                    @empty
                        <p class="rounded-xl bg-dwcc-pale px-4 py-5 text-sm text-dwcc-muted">No audit activity has been recorded yet.</p>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="rounded-2xl border border-dwcc-line bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-dwcc-deep">Recent login history</h2>
                <a href="{{ route('superadmin.login-history.index') }}" class="text-sm font-semibold text-dwcc-green hover:text-dwcc-deep">View all</a>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left text-sm">
                    <thead class="border-b border-dwcc-line text-xs uppercase text-dwcc-muted">
                        <tr><th class="py-3 pr-4">Account</th><th class="py-3 pr-4">Event</th><th class="py-3 pr-4">IP address</th><th class="py-3">Time</th></tr>
                    </thead>
                    <tbody class="divide-y divide-dwcc-line">
                        @forelse ($recentLoginHistory as $history)
                            <tr>
                                <td class="py-3 pr-4">{{ $history->user?->name ?? $history->email }}<span class="block text-xs text-dwcc-muted">{{ $history->email }}</span></td>
                                <td class="py-3 pr-4 capitalize">{{ str_replace('_', ' ', $history->event) }}</td>
                                <td class="py-3 pr-4">{{ $history->ip_address ?? 'Not recorded' }}</td>
                                <td class="py-3">{{ $history->created_at->format('M j, Y g:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-5 text-center text-dwcc-muted">No login activity has been recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
