@extends('layouts.app')

@section('title', 'My clinic documents')

@section('content')
    <section class="rounded-2xl border border-dwcc-line bg-white p-6 sm:p-8">
        <p class="text-sm font-semibold text-dwcc-green">Patient account</p>
        <h1 class="mt-1 text-2xl font-bold text-dwcc-deep">My clinic documents</h1>
        <div class="mt-6 space-y-3">
            @forelse ($documents as $document)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-dwcc-pale p-4">
                    <div><h2 class="font-semibold capitalize text-dwcc-deep">{{ str_replace('_', ' ', $document->type) }}</h2><p class="mt-1 text-sm text-dwcc-muted">{{ $document->reference }} · {{ $document->issued_at->format('M j, Y') }}</p></div>
                    <a href="{{ route('medical-documents.show', $document) }}" class="rounded-lg bg-dwcc-green px-4 py-2 text-sm font-semibold text-white hover:bg-dwcc-deep">View document</a>
                </article>
            @empty
                <p class="rounded-xl bg-dwcc-pale p-5 text-sm text-dwcc-muted">No clinic documents have been issued to you.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $documents->links() }}</div>
    </section>
@endsection
