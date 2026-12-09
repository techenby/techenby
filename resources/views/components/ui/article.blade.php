@props([
    'entry',
    'badge' => null,
    'description' => null,
    'readingMinutes' => 1,
    'headings' => [],
    'series' => null,
    'update' => null,
    'bodyLede' => false,
])

@php
    use App\Support\Lately;

    $lately = app(Lately::class);
    $date = $lately->date($entry);
    $type = $entry->collection()?->handle() === Lately::COLLECTION ? $lately->type($entry) : null;
    $badge = $badge === $type ? null : $badge;
@endphp

<article class="space-y-10">
    <header class="max-w-[42.5rem] space-y-[1.125rem]">
        @if ($type || $badge)
            <div class="flex flex-wrap items-center gap-2">
                @if ($type)
                    <flux:badge size="sm">{{ $type }}</flux:badge>
                @endif

                @if ($badge)
                    @if ($series)
                        <x-ui.series-badge>{{ $badge }}</x-ui.series-badge>
                    @else
                        <flux:badge size="sm">{{ $badge }}</flux:badge>
                    @endif
                @endif
            </div>
        @endif

        <h1 class="font-display text-[2rem]/[2.3125rem] font-semibold tracking-tight text-balance text-zinc-800 sm:text-5xl/[3.375rem] dark:text-white">{{ $entry->get('title') }}</h1>

        @if (filled($description))
            <p class="text-xl/8 text-pretty text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
        @endif

        <p class="pt-1.5 text-sm/5 text-zinc-500 dark:text-zinc-400">
            @if ($date)
                <time datetime="{{ $date->toDateString() }}">{{ $date->format('M j, Y') }}</time>
            @endif
            @if ($date && $readingMinutes)
                <span aria-hidden="true">·</span>
            @endif
            @if ($readingMinutes)
                {{ $readingMinutes }} min read
            @endif
            @if ($update)
                <span aria-hidden="true">·</span>
                <a href="#{{ $update['id'] }}" class="font-medium text-enby-purple-text underline decoration-enby-purple decoration-2 underline-offset-4 dark:text-enby-purple-on-dark">Updated @if ($update['date']){{ $update['date']->format('M j, Y') }}: @endif{{ $update['title'] }}</a>
            @endif
        </p>
    </header>

    <div class="grid gap-x-16 xl:grid-cols-[minmax(0,42.5rem)_12.5rem]">
        <div class="min-w-0 space-y-12">
            <div id="intro" @class(['article-prose', 'body-lede' => $bodyLede])>
                {{ $slot }}
            </div>

            @if ($series && $series['parts']->isNotEmpty())
                <x-blog.series-nav :$series :current="$entry" />
            @endif

            <x-ui.newsletter />

            <x-ui.more-from-log :except="$entry->id()" />
        </div>

        @if (count($headings) > 1)
            <x-ui.on-this-page :items="[['id' => 'intro', 'text' => 'Intro'], ...$headings]" class="hidden xl:block" />
        @endif
    </div>
</article>
