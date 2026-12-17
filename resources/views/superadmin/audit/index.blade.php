@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    <div class="space-y-6">
        <section class="rounded-3xl bg-dwcc-forest px-6 py-7 text-white sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-white/75">Super administrator</p>
            <h1 class="mt-2 text-3xl font-bold">Audit log</h1>
            <p class="mt-2 text-white/85">Review account and clinic-system changes recorded by ClinicQ.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('superadmin.dashboard') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Dashboard</a>
                <a href="{{ route('superadmin.users.index') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Manage accounts</a>
                <a href="{{ route('superadmin.login-history.index') }}" class="rounded-xl border border-white/50 px-4 py-2 text-sm font-semibold text-white hover:bg-white/10">Login history</a>
            </div>
        </section>

        <section class="rounded-2xl border border-dwcc-line bg-white p-5 sm:p-6">
            <form method="GET" action="{{ route('superadmin.audit.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm font-medium text-dwcc-deep">Action
                    <input type="text" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="user.role_updated" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <label class="text-sm font-medium text-dwcc-deep">From
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <label class="text-sm font-medium text-dwcc-deep">To
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 w-full rounded-lg border border-dwcc-line px-3 py-2">
                </label>
                <div class="flex items-end gap-2">
                    <button class="rounded-lg bg-dwcc-green px-4 py-2 text-sm font-semibold text-white hover:bg-dwcc-deep">Filter</button>
                    <a href="{{ route('superadmin.audit.index') }}" class="rounded-lg border border-dwcc-line px-4 py-2 text-sm font-semibold text-dwcc-deep hover:bg-dwcc-pale">Clear</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-dwcc-line bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead class="border-b border-dwcc-line bg-dwcc-pale text-xs uppercase text-dwcc-muted">
                        <tr><th class="px-5 py-3">Time</th><th class="px-5 py-3">Actor</th><th class="px-5 py-3">Action</th><th class="px-5 py-3">Subject</th><th class="px-5 py-3">Details</th></tr>
                    </thead>
                    <tbody class="divide-y divide-dwcc-line">
                        @forelse ($auditLogs as $auditLog)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4">{{ $auditLog->created_at->format('M j, Y g:i A') }}</td>
                                <td class="px-5 py-4">{{ $auditLog->user?->name ?? 'System' }}</td>
                                <td class="px-5 py-4 font-semibold capitalize text-dwcc-deep">{{ str_replace(['_', '.'], ' ', $auditLog->action) }}</td>
                                <td class="px-5 py-4">{{ $auditLog->subject_type ? class_basename($auditLog->subject_type) : '—' }}{{ $auditLog->subject_id ? ' #'.$auditLog->subject_id : '' }}</td>
                                <td class="max-w-sm break-all px-5 py-4 text-xs text-dwcc-muted">{{ json_encode($auditLog->metadata ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-dwcc-muted">No audit entries match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-dwcc-line px-5 py-4">{{ $auditLogs->links() }}</div>
        </section>
    </div>
@endsection
