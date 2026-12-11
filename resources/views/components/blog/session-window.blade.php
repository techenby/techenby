@props(['window'])

{{-- One Claude session, framed like a window: its model and length in the bar, then each turn. --}}
<section data-session-window aria-label="Session with {{ $window['title'] }}" class="overflow-hidden rounded-xl border border-zinc-950/10 bg-zinc-50 shadow-xs dark:border-white/10 dark:bg-white/2.5">
    <div class="flex h-10 items-center justify-between gap-4 border-b border-zinc-200 bg-white px-6 font-display text-xs/4 tracking-[0.04em] text-zinc-500 [font-variation-settings:'MONO'_1] dark:border-white/10 dark:bg-white/5 dark:text-zinc-400">
        <p>
            <span class="font-semibold text-zinc-700 dark:text-zinc-200">{{ $window['title'] }}</span>
            @if ($window['meta'])
                <span aria-hidden="true">·</span> {{ $window['meta'] }}
            @endif
        </p>

        @if ($window['date'])
            <time datetime="{{ $window['date']->toDateString() }}">{{ $window['date']->format('M j') }}</time>
        @endif
    </div>

    <div class="flex flex-col gap-6 p-4 sm:p-6">
        @foreach ($window['turns'] as $turn)
            @if ($turn['prompt'])
                @include('blog.sets.prompt', [...$turn['prompt'], 'class' => $loop->first ? '' : 'mt-4'])
            @endif

            @if ($turn['steps'] !== [])
                <x-blog.session-steps :steps="$turn['steps']" :tool-runs="$turn['toolRuns']" />
            @endif

            @if ($turn['reply'])
                @include('blog.sets.reply', [...$turn['reply'], 'clamp' => $turn['clamp']])
            @endif
        @endforeach
    </div>
</section>
