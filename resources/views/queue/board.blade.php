@extends('layouts.app')

@section('title', 'Live queue')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6" aria-live="polite">
        <section class="rounded-3xl bg-dwcc-forest px-6 py-8 text-center text-white sm:px-10 sm:py-12">
            <img src="{{ asset('images/dwcc-new-logo.png') }}" alt="Divine Word College of Calapan seal" class="mx-auto size-16 bg-white object-contain p-1">
            <p class="mt-4 text-sm font-semibold uppercase tracking-[0.18em] text-white/75">DWCC ClinicQ</p>
            <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Clinic queue</h1>
            <p class="mt-2 text-white/80">Queue numbers only are shown on this public display.</p>
        </section>
        <div class="grid gap-5 md:grid-cols-2">
            <section class="rounded-3xl border border-dwcc-line bg-white p-8 text-center">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-dwcc-muted">Now serving</h2>
                <p id="now-serving" class="mt-4 text-6xl font-extrabold tracking-tight text-dwcc-green">{{ $nowServing ?? '—' }}</p>
            </section>
            <section class="rounded-3xl border border-dwcc-line bg-dwcc-mint p-8 text-center">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-dwcc-muted">Up next</h2>
                <p id="next-number" class="mt-4 text-6xl font-extrabold tracking-tight text-dwcc-deep">{{ $next ?? '—' }}</p>
            </section>
        </div>
        <section class="rounded-2xl border border-dwcc-line bg-white p-6">
            <h2 class="text-lg font-bold text-dwcc-deep">Waiting after next</h2>
            <div id="waiting-numbers" class="mt-4 flex flex-wrap gap-3">
                @forelse ($waiting as $number)
                    <span class="rounded-xl bg-dwcc-pale px-5 py-3 text-lg font-bold text-dwcc-green">{{ $number }}</span>
                @empty
                    <span class="text-sm text-dwcc-muted">No one else is waiting.</span>
                @endforelse
            </div>
            <p class="mt-5 text-xs text-dwcc-muted">This board refreshes automatically. Please follow staff instructions when your number is called.</p>
        </section>
    </div>
    <script>
        const updateQueueBoard = async () => {
            const response = await fetch(@json(route('queue.board.data')), { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const queue = await response.json();
            document.getElementById('now-serving').textContent = queue.nowServing ?? '—';
            document.getElementById('next-number').textContent = queue.next ?? '—';
            const waiting = document.getElementById('waiting-numbers');
            waiting.replaceChildren();
            if (queue.waiting.length === 0) {
                const empty = document.createElement('span');
                empty.className = 'text-sm text-dwcc-muted';
                empty.textContent = 'No one else is waiting.';
                waiting.append(empty);
                return;
            }
            queue.waiting.forEach((number) => {
                const badge = document.createElement('span');
                badge.className = 'rounded-xl bg-dwcc-pale px-5 py-3 text-lg font-bold text-dwcc-green';
                badge.textContent = number;
                waiting.append(badge);
            });
        };
        window.setInterval(updateQueueBoard, 10000);
    </script>
@endsection
