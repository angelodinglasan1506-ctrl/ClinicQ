@extends('layouts.app')

@section('title', 'Welcome to ClinicQ')

@section('content')
    <section class="mx-auto max-w-3xl rounded-3xl border border-dwcc-line bg-white px-6 py-12 text-center sm:px-10">
        <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="Divine Word College of Calapan seal" class="mx-auto size-20 object-contain">
        <p class="mt-5 text-sm font-semibold uppercase tracking-wide text-dwcc-green">Divine Word College of Calapan</p>
        <h1 class="mt-2 text-3xl font-bold text-dwcc-deep">Welcome to ClinicQ</h1>
        <p class="mx-auto mt-4 max-w-xl text-sm leading-6 text-dwcc-muted">Book clinic visits, follow queue updates, and keep your care team connected.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="rounded-xl bg-dwcc-green px-5 py-3 text-sm font-bold text-white hover:bg-dwcc-deep">Explore ClinicQ</a>
            <a href="{{ route('queue.board') }}" class="rounded-xl border border-dwcc-green/30 px-5 py-3 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Live queue board</a>
        </div>
    </section>
@endsection
