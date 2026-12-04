@php
    $calls = collect($calls ?? [])->map(fn ($call) => trim((string) $call))->filter()->values();
    $visibleCount = $calls->count() > 5 ? 3 : $calls->count();
@endphp

@if ($calls->isNotEmpty())
    <div data-tool-calls @class([
        'text-sm/6 text-zinc-600 dark:text-zinc-300',
        'rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-white/10 dark:bg-white/5' => ! ($bare ?? false),
    ])>
        <ul role="list" class="list-none pl-0 space-y-0.5">
            @foreach ($calls->take($visibleCount) as $call)
                <li class="flex gap-2.5"><span aria-hidden="true" class="text-enby-purple dark:text-enby-purple-on-dark">⏺</span><span class="min-w-0 break-words">{{ $call }}</span></li>
            @endforeach
        </ul>

        @if ($calls->count() > $visibleCount)
            <details class="group mt-0.5">
                <summary class="flex cursor-pointer list-none gap-2.5 text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white [&::-webkit-details-marker]:hidden">
                    <span aria-hidden="true">…</span>
                    <span class="group-open:hidden">{{ $calls->count() - $visibleCount }} more</span>
                    <span class="hidden group-open:inline">Hide</span>
                </summary>

                <ul role="list" class="list-none pl-0 mt-0.5 space-y-0.5">
                    @foreach ($calls->slice($visibleCount) as $call)
                        <li class="flex gap-2.5"><span aria-hidden="true" class="text-enby-purple dark:text-enby-purple-on-dark">⏺</span><span class="min-w-0 break-words">{{ $call }}</span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
@endif
