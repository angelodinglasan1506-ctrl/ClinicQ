<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#075B35">
        <title>@yield('title', 'ClinicQ') — DWCC</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-dwcc-pale font-sans text-dwcc-ink antialiased">
        @auth
            @php
                $currentRoleValue = auth()->user()->role?->value;
                $currentRoleLabel = $currentRoleValue === null
                    ? 'Unassigned'
                    : ucwords(str_replace('_', ' ', $currentRoleValue));
                $headerActionClasses = 'inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center whitespace-nowrap rounded-full border border-white/40 bg-transparent px-4 text-sm font-semibold leading-none text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
                $logoutActionClasses = 'inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center whitespace-nowrap rounded-full border border-red-600 bg-red-600 px-4 text-sm font-semibold leading-none text-white transition-colors hover:border-red-700 hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300';
            @endphp
        @endauth

        <header class="bg-dwcc-forest text-white">
            <nav class="mx-auto flex w-full max-w-[1800px] items-center justify-between gap-2 px-4 py-4 sm:gap-6 sm:px-8 lg:px-10" aria-label="Main navigation">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex shrink-0 items-center gap-3" aria-label="ClinicQ home">
                    <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="Divine Word College of Calapan seal" class="size-11 object-contain">
                    <span>
                        <span class="flex items-center gap-2">
                            <span class="block text-lg font-bold leading-tight">ClinicQ</span>
                            @auth
                                <span aria-label="Current account role" class="whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-white/75 2xl:hidden">{{ $currentRoleLabel }}</span>
                            @endauth
                        </span>
                        <span class="mt-1 hidden text-[10px] font-semibold uppercase tracking-[0.16em] sm:block">DWCC campus care</span>
                    </span>
                </a>
                <div class="flex items-center gap-2 sm:gap-3">
                    @auth
                        @php
                            $userRole = $currentRoleValue;
                            $navigationLinks = [
                                ['label' => 'Dashboard', 'route' => $userRole === 'super_administrator' ? 'superadmin.dashboard' : 'dashboard', 'active' => $userRole === 'super_administrator' ? 'superadmin.dashboard' : 'dashboard'],
                            ];

                            if ($userRole === 'patient') {
                                $navigationLinks[] = ['label' => 'My profile', 'route' => 'profile.edit', 'active' => 'profile.*'];
                                $navigationLinks[] = ['label' => 'My appointments', 'route' => 'appointments.index', 'active' => 'appointments.*'];
                                $navigationLinks[] = ['label' => 'Medical history', 'route' => 'records.own', 'active' => 'records.own'];
                                $navigationLinks[] = ['label' => 'Documents', 'route' => 'medical-documents.own', 'active' => 'medical-documents.own'];
                            }

                            if (in_array($userRole, ['nurse', 'doctor'], true)) {
                                $navigationLinks[] = ['label' => 'Queue', 'route' => 'clinic.queue.index', 'active' => 'clinic.queue.*'];
                                $navigationLinks[] = ['label' => 'Appointments', 'route' => 'clinic.appointments.index', 'active' => 'clinic.appointments.index'];
                            }

                            if ($userRole === 'doctor') {
                                $navigationLinks[] = ['label' => 'Rejection archive', 'route' => 'clinic.appointments.archive', 'active' => 'clinic.appointments.archive'];
                            }

                            if (in_array($userRole, ['nurse', 'doctor'], true)) {
                                $navigationLinks[] = ['label' => 'Inventory', 'route' => 'clinic.inventory.index', 'active' => 'clinic.inventory.*'];
                            }

                            if ($userRole === 'doctor') {
                                $navigationLinks[] = ['label' => 'Reports', 'route' => 'clinic.reports.index', 'active' => 'clinic.reports.*'];
                            }

                            if ($userRole === 'doctor') {
                                $navigationLinks[] = ['label' => 'Schedule', 'route' => 'clinic.settings.index', 'active' => 'clinic.settings.*'];
                            }

                            if (in_array($userRole, ['patient', 'nurse', 'doctor'], true)) {
                                $navigationLinks[] = ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*'];
                            }

                            if ($userRole === 'super_administrator') {
                                $navigationLinks[] = ['label' => 'Accounts', 'route' => 'superadmin.users.index', 'active' => 'superadmin.users.*'];
                                $navigationLinks[] = ['label' => 'Audit log', 'route' => 'superadmin.audit.index', 'active' => 'superadmin.audit.*'];
                                $navigationLinks[] = ['label' => 'Login history', 'route' => 'superadmin.login-history.index', 'active' => 'superadmin.login-history.*'];
                            }
                        @endphp
                        <div class="hidden items-center gap-1 2xl:flex" aria-label="Account navigation">
                            @foreach ($navigationLinks as $link)
                                <a
                                    href="{{ route($link['route']) }}"
                                    @if (request()->routeIs($link['active'])) aria-current="page" @endif
                                    class="whitespace-nowrap rounded-full px-3 py-2 text-sm font-medium transition {{ request()->routeIs($link['active']) ? 'bg-white/15' : 'hover:bg-white/10' }}"
                                >{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                        <details class="relative 2xl:hidden">
                            <summary class="{{ $headerActionClasses }} list-none">Menu</summary>
                            <div class="absolute right-0 top-full z-50 mt-2 w-56 rounded-2xl border border-dwcc-line bg-white p-2 text-dwcc-deep shadow-xl">
                                @foreach ($navigationLinks as $link)
                                    <a
                                        href="{{ route($link['route']) }}"
                                        @if (request()->routeIs($link['active'])) aria-current="page" @endif
                                        class="block rounded-xl px-4 py-2.5 text-sm font-medium {{ request()->routeIs($link['active']) ? 'bg-dwcc-pale text-dwcc-green' : 'hover:bg-dwcc-pale' }}"
                                    >{{ $link['label'] }}</a>
                                @endforeach
                            </div>
                        </details>
                        <span aria-label="Current account role" class="hidden shrink-0 whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-white/75 2xl:inline-flex">{{ $currentRoleLabel }}</span>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 shrink-0" data-logout-form>
                            @csrf
                            <button type="submit" class="{{ $logoutActionClasses }}">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="whitespace-nowrap rounded-full px-2 py-2 text-sm font-medium hover:bg-white/10 sm:px-3">Log in</a>
                        <a href="{{ route('register') }}" class="whitespace-nowrap rounded-full bg-dwcc-green px-3 py-2 text-xs font-semibold text-white hover:bg-dwcc-deep sm:px-4 sm:text-sm">Create account</a>
                    @endauth
                </div>
            </nav>
        </header>

        <dialog
            data-logout-dialog
            aria-labelledby="logout-confirmation-title"
            aria-describedby="logout-confirmation-description"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl border border-dwcc-green/15 bg-white p-0 text-dwcc-ink shadow-2xl backdrop:bg-dwcc-deep/60"
        >
            <div class="p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <div class="grid size-12 shrink-0 place-items-center rounded-full bg-dwcc-soft text-dwcc-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3m9-8h5a2 2 0 012 2v12a2 2 0 01-2 2h-5" />
                        </svg>
                    </div>
                    <div>
                        <h2 id="logout-confirmation-title" class="text-xl font-bold text-dwcc-deep">Log out of ClinicQ?</h2>
                        <p id="logout-confirmation-description" class="mt-2 text-sm leading-6 text-dwcc-muted">You’ll need to sign in again to access your account.</p>
                    </div>
                </div>
                <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-logout-cancel class="rounded-xl border border-dwcc-green/25 bg-white px-4 py-3 text-sm font-semibold text-dwcc-green transition-colors hover:border-dwcc-green hover:bg-dwcc-mint hover:text-dwcc-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dwcc-green">Stay signed in</button>
                    <button type="button" data-logout-confirm class="rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-red-700 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Yes, log out</button>
                </div>
            </div>
        </dialog>

        <main class="mx-auto w-full max-w-7xl flex-1 px-5 py-8 sm:px-8 lg:px-10 lg:py-12">
            <div class="min-w-0">
                @if (session('status'))
                    <div role="status" class="mb-6 rounded-2xl border px-5 py-4 text-sm font-medium {{ session('status_type') === 'danger' ? 'border-red-200 bg-red-50 text-red-800' : 'border-dwcc-green/20 bg-dwcc-mint text-dwcc-deep' }}">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-6 rounded-2xl border border-dwcc-forest/20 bg-dwcc-mint px-5 py-4 text-sm text-dwcc-deep">
                        <p class="font-semibold">Please review the following:</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="border-t border-dwcc-line bg-white px-5 py-6 sm:px-8 lg:px-10">
            <div class="mx-auto flex w-full max-w-[1800px] flex-col gap-3 text-xs text-dwcc-muted sm:flex-row sm:items-center sm:justify-between">
                <span>Divine Word College of Calapan · ClinicQ</span>
                <span>Clinic hours: Monday–Friday, 8:00 AM–5:00 PM</span>
            </div>
        </footer>
    </body>
</html>
