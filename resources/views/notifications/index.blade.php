@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold text-dwcc-deep">Notifications</h1>
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="rounded-lg border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Mark all as read</button></form>
        </div>
        <div class="mt-6 space-y-3">
            @forelse ($notifications as $notification)
                <article class="flex flex-wrap items-start justify-between gap-4 rounded-xl {{ $notification->read_at ? 'bg-dwcc-pale' : 'bg-dwcc-mint' }} p-4">
                    <a href="{{ $notification->data['url'] ?? route('dashboard') }}" class="flex-1 text-sm font-medium text-dwcc-deep">{{ $notification->data['message'] ?? 'You have a clinic notification.' }}<span class="mt-1 block text-xs font-normal text-dwcc-muted">{{ $notification->created_at->diffForHumans() }}</span></a>
                    @unless ($notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf<button class="text-xs font-semibold text-dwcc-green hover:text-dwcc-deep">Mark read</button></form>
                    @endunless
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No notifications to display.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $notifications->links() }}</div>
    </section>
@endsection
