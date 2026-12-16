@php
    $name = trim((string) ($name ?? ''));
    $handle = ltrim(trim((string) ($handle ?? '')), '@');
    $text = trim((string) ($text ?? ''));
    $quote = trim((string) ($quote ?? ''));
    $quoteBy = trim((string) ($quote_by ?? ''));
    $url = trim((string) ($url ?? ''));
    $url = preg_match('#^https?://#i', $url) ? $url : null;
    $date = $date ?? null;
    $avatar = $avatar ?? null;
    $avatarUrl = $avatar instanceof \Statamic\Contracts\Assets\Asset ? $avatar->url() : null;

    $paragraphs = fn (string $value): array => preg_split('/\R\s*\R/', $value) ?: [];
@endphp

@if ($text !== '' && $handle !== '')
    <figure data-tweet class="max-w-[36rem]">
        <blockquote class="space-y-3 rounded-2xl border border-zinc-200 bg-white px-5 py-4 text-base/7 text-zinc-800 not-italic dark:border-white/10 dark:bg-white/5 dark:text-zinc-100">
            <p class="flex items-center gap-3">
                @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="" loading="lazy" class="size-10 shrink-0 rounded-full object-cover ring-1 ring-zinc-950/10 dark:ring-white/10">
                @else
                    <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-full bg-zinc-100 font-display text-base font-semibold text-zinc-600 ring-1 ring-zinc-950/10 dark:bg-white/10 dark:text-zinc-300 dark:ring-white/10">{{ mb_strtoupper(mb_substr($name !== '' ? $name : $handle, 0, 1)) }}</span>
                @endif
                <span class="flex flex-col leading-5">
                    @if ($name !== '')
                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $name }}</span>
                    @endif
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ '@'.$handle }}</span>
                </span>
            </p>

            @foreach ($paragraphs($text) as $paragraph)
                <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
            @endforeach

            @if ($quote !== '')
                <div data-tweet-quote class="space-y-2 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-[0.9375rem]/6 text-zinc-700 dark:border-white/10 dark:bg-white/5 dark:text-zinc-300">
                    @if ($quoteBy !== '')
                        <p class="text-sm/5 font-semibold text-zinc-500 dark:text-zinc-400">{{ $quoteBy }}</p>
                    @endif

                    @foreach ($paragraphs($quote) as $paragraph)
                        <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
                    @endforeach
                </div>
            @endif
        </blockquote>

        @if ($date || $url)
            <figcaption class="mt-2 flex flex-wrap items-baseline gap-x-3 px-1 text-sm text-zinc-500 dark:text-zinc-400">
                @if ($date)
                    <time datetime="{{ $date->toDateString() }}">{{ $date->format('M j, Y') }}</time>
                @endif

                @if ($url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="underline decoration-zinc-300 underline-offset-4 hover:text-zinc-800 dark:decoration-white/20 dark:hover:text-white">View the original post</a>
                @endif
            </figcaption>
        @endif
    </figure>
@endif
