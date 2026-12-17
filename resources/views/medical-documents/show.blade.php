@extends('layouts.app')

@section('title', 'Clinic document')

@section('content')
    <section class="mx-auto max-w-2xl border-2 border-dwcc-forest bg-white p-8 sm:p-12">
        <div class="text-center">
            <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="Divine Word College of Calapan seal" class="mx-auto size-20 object-contain">
            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.16em] text-dwcc-green">Divine Word College of Calapan</p>
            <h1 class="mt-2 text-2xl font-bold text-dwcc-deep">{{ $document->type === 'medical_certificate' ? 'Medical certificate' : 'Clinic pass' }}</h1>
        </div>
        <dl class="mt-8 space-y-4 text-sm">
            <div><dt class="font-semibold text-dwcc-deep">Issued to</dt><dd class="mt-1 text-dwcc-muted">{{ $document->patientProfile->user->name }}</dd></div>
            <div><dt class="font-semibold text-dwcc-deep">Reference</dt><dd class="mt-1 text-dwcc-muted">{{ $document->reference }}</dd></div>
            <div><dt class="font-semibold text-dwcc-deep">Issued on</dt><dd class="mt-1 text-dwcc-muted">{{ $document->issued_at->format('F j, Y · g:i A') }}</dd></div>
            @if ($document->appointment?->appointmentSlot)
                <div><dt class="font-semibold text-dwcc-deep">Clinic visit</dt><dd class="mt-1 text-dwcc-muted">{{ $document->appointment->appointmentSlot->starts_at->format('F j, Y') }}</dd></div>
            @endif
            <div><dt class="font-semibold text-dwcc-deep">Issued by</dt><dd class="mt-1 text-dwcc-muted">{{ $document->issuer->name }}</dd></div>
        </dl>
        <div class="mt-8 rounded-xl bg-dwcc-pale p-4 text-center">
            <p class="text-sm font-semibold text-dwcc-deep">Verification</p>
            <a href="{{ $verificationUrl }}" class="mt-1 break-all text-xs text-dwcc-green underline">{{ $verificationUrl }}</a>
            <p class="mt-2 text-xs text-dwcc-muted">Use this link to verify the document. No diagnosis or clinical notes are included.</p>
        </div>
        <div class="mt-8 flex justify-center print:hidden"><button onclick="window.print()" class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Print document</button></div>
    </section>
@endsection
