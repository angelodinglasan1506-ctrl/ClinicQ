@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="mx-auto grid max-w-6xl gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center xl:gap-12">
        <section class="space-y-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-dwcc-green">Welcome to ClinicQ</p>
                <h1 class="mt-4 text-3xl font-semibold tracking-tight text-dwcc-deep sm:text-4xl">Your campus clinic, in one place.</h1>
                <p class="mt-4 max-w-xl text-sm leading-6 text-dwcc-forest">Sign in to access the tools and information available to your assigned account role.</p>
            </div>
        </section>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-3xl border border-dwcc-line bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-dwcc-deep">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-dwcc-deep">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-dwcc-line px-4 py-3 text-sm text-dwcc-deep outline-none transition focus:border-dwcc-green focus:ring-2 focus:ring-dwcc-green/20">
            </div>
            <label class="flex items-center gap-2 text-sm text-dwcc-forest">
                <input name="remember" type="checkbox" value="1" class="size-4 rounded border-dwcc-line text-dwcc-green focus:ring-dwcc-green">
                Remember me
            </label>
            <button type="submit" class="w-full rounded-full bg-dwcc-green px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-dwcc-deep">Log in</button>
            <p class="text-center text-sm text-dwcc-forest">New to ClinicQ? <a href="{{ route('register') }}" class="font-semibold text-dwcc-green underline underline-offset-4">Create a patient account</a></p>
        </form>
    </div>
@endsection
