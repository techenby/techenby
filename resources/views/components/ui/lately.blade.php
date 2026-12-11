@props(['items' => []])

@php
    $items = collect($items);
@endphp

@if ($items->isNotEmpty())
    <section aria-labelledby="lately-heading" {{ $attributes }}>
        <div class="flex items-baseline justify-between gap-4 border-b border-zinc-950/10 pb-3 dark:border-white/10">
            <h2 id="lately-heading" class="font-display text-xl font-semibold tracking-tight text-zinc-800 dark:text-white">Lately</h2>
            <a href="/log" class="text-sm font-bold text-zinc-800 underline decoration-enby-purple decoration-3 underline-offset-5 dark:text-white">The whole log</a>
        </div>

        <ol role="list" class="divide-y divide-zinc-950/10 dark:divide-white/10">
            @foreach ($items as $item)
                @php($photo = $item['photos'][0] ?? null)

                <li @class([
                    'grid min-h-22 items-center gap-x-6 gap-y-1 py-4 sm:grid-cols-[7rem_minmax(0,1fr)_3.5rem]',
                    'grid-cols-[minmax(0,1fr)_3.5rem]' => $photo,
                    'grid-cols-1 content-center' => ! $photo,
                ])>
                    <p class="text-sm/5 text-zinc-600 dark:text-zinc-400">
                        <span class="font-semibold text-zinc-800 sm:block dark:text-zinc-200">{{ $item['type'] }}</span>
                        @if ($item['date'])
                            <span aria-hidden="true" class="sm:hidden">·</span>
                            <time datetime="{{ $item['date']->toDateString() }}" class="sm:block">{{ $item['date']->format('M j') }}</time>
                        @endif
                    </p>

                    <h3 class="font-display text-lg/6 font-semibold tracking-[-0.01em] text-zinc-800 dark:text-white">
                        @if ($item['url'])
                            <flux:link :href="$item['url']" variant="ghost" class="font-semibold! text-inherit hover:decoration-enby-purple">{{ $item['title'] }}</flux:link>
                        @else
                            {{ $item['title'] }}
                        @endif
                    </h3>

                    @if ($photo)
                        <img src="{{ $photo['thumb'] }}" alt="" loading="lazy" style="object-position: {{ $photo['focus'] }}" class="col-start-2 row-span-2 row-start-1 size-14 rounded-lg object-cover ring-1 ring-zinc-950/10 sm:col-start-3 sm:row-span-1 dark:ring-white/10">
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endif
