<section data-live-queue data-endpoint="{{ route('queue.board.data') }}" class="rounded-2xl border border-dwcc-line bg-white p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-dwcc-deep">Live queue</h2>
            <p data-queue-update-status role="status" class="mt-1 text-xs text-dwcc-muted">Connecting to the live queue…</p>
        </div>
        <a href="{{ route('queue.board') }}" class="rounded-xl border border-dwcc-green/30 px-4 py-2 text-sm font-semibold text-dwcc-green hover:bg-dwcc-mint">Open public board</a>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl bg-dwcc-pale p-4 text-center">
            <p class="text-xs font-semibold uppercase tracking-wide text-dwcc-muted">Now serving</p>
            <p data-queue-now-serving class="mt-2 text-3xl font-extrabold text-dwcc-green">—</p>
        </div>
        <div class="rounded-xl bg-dwcc-mint p-4 text-center">
            <p class="text-xs font-semibold uppercase tracking-wide text-dwcc-muted">Up next</p>
            <p data-queue-next class="mt-2 text-3xl font-extrabold text-dwcc-deep">—</p>
        </div>
        <div class="rounded-xl border border-dwcc-line p-4 sm:col-span-2 lg:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-dwcc-muted">Waiting after next</p>
            <div data-queue-waiting class="mt-3 flex min-h-8 flex-wrap items-center gap-2">
                <span class="text-sm text-dwcc-muted">Loading queue…</span>
            </div>
        </div>
    </div>
</section>
