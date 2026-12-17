@extends('layouts.app')

@section('title', 'Verify clinic document')

@section('content')
    <section class="mx-auto max-w-xl rounded-2xl border border-dwcc-line bg-white p-8 text-center">
        <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="Divine Word College of Calapan seal" class="mx-auto size-16 object-contain">
        <p class="mt-4 text-sm font-semibold uppercase tracking-wide text-dwcc-green">DWCC ClinicQ</p>
        <h1 class="mt-2 text-2xl font-bold text-dwcc-deep">Document verified</h1>
        <p class="mt-3 text-sm text-dwcc-muted">This document reference was issued by the DWCC clinic.</p>
        <dl class="mt-6 space-y-3 rounded-xl bg-dwcc-pale p-5 text-left text-sm">
            <div><dt class="font-semibold text-dwcc-deep">Type</dt><dd class="mt-1 capitalize text-dwcc-muted">{{ str_replace('_', ' ', $document->type) }}</dd></div>
            <div><dt class="font-semibold text-dwcc-deep">Reference</dt><dd class="mt-1 text-dwcc-muted">{{ $document->reference }}</dd></div>
            <div><dt class="font-semibold text-dwcc-deep">Issued on</dt><dd class="mt-1 text-dwcc-muted">{{ $document->issued_at->format('F j, Y') }}</dd></div>
        </dl>
        <p class="mt-5 text-xs text-dwcc-muted">Verification does not disclose patient identity or clinical information.</p>
    </section>
@endsection
