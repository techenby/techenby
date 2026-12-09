@php
    use Statamic\Contracts\Assets\Asset;
    use Statamic\Fields\Value;

    $plain = fn ($value) => $value instanceof Value ? $value->value() : $value;

    // Each row is a screenshot, its alt text and a caption; rows without a screenshot are skipped.
    $screens = collect($plain($screens ?? []))
        ->map(function ($row) use ($plain): ?array {
            $image = $plain($row['image'] ?? null);
            $image = is_iterable($image) && ! $image instanceof Asset ? collect($image)->first() : $image;

            return $image instanceof Asset ? [
                'url' => $image->url(),
                'alt' => (string) $plain($row['alt'] ?? ''),
                'caption' => (string) $plain($row['caption'] ?? ''),
            ] : null;
        })
        ->filter()
        ->values();

    $text = (string) $plain($text ?? '');
    $hasText = filled(trim(strip_tags($text)));
@endphp

@if ($screens->isNotEmpty())
    {{-- With text, the phone sits on the left and the text reads beside it; on small screens the text comes first. --}}
    @if ($hasText)
        <div data-phone-screens-beside class="grid items-start gap-8 sm:grid-cols-[15rem_minmax(0,1fr)]">
            <div class="space-y-6 sm:order-last">{!! $text !!}</div>
    @endif

    <figure
        data-phone-screens
        x-data="{ current: 0, total: {{ $screens->count() }} }"
        x-on:keydown.left.prevent="current = Math.max(current - 1, 0)"
        x-on:keydown.right.prevent="current = Math.min(current + 1, total - 1)"
        @class([
            'flex w-full flex-col items-center gap-4',
            'mx-auto max-w-72' => ! $hasText,
            'mx-auto max-w-60 sm:mx-0' => $hasText,
        ])
    >
        {{-- Screens stack in one cell and hide with visibility, so every one loads up front and stepping never waits on an image. --}}
        <div class="grid w-full overflow-hidden rounded-[2.75rem] border-[6px] border-zinc-900 bg-zinc-900 shadow-lg dark:border-zinc-700">
            @foreach ($screens as $screen)
                <img
                    src="{{ $screen['url'] }}"
                    alt="{{ $screen['alt'] }}"
                    loading="lazy"
                    x-bind:class="{ 'invisible': current !== {{ $loop->index }} }"
                    @class(['col-start-1 row-start-1 block h-auto w-full rounded-[2.35rem]', 'invisible' => ! $loop->first])
                >
            @endforeach
        </div>

        <figcaption class="flex w-full flex-col items-center gap-2 text-center">
            @if ($screens->count() > 1)
                <div class="flex items-center gap-3">
                    <flux:button size="sm" square icon="chevron-left" icon:variant="micro" aria-label="Previous screen" x-on:click="current = Math.max(current - 1, 0)" x-bind:disabled="current === 0" />

                    <span aria-live="polite" class="min-w-14 font-display text-xs/4 tracking-[0.04em] text-zinc-500 tabular-nums [font-variation-settings:'MONO'_1] dark:text-zinc-400">
                        <span x-text="current + 1">1</span> of {{ $screens->count() }}
                    </span>

                    <flux:button size="sm" square icon="chevron-right" icon:variant="micro" aria-label="Next screen" x-on:click="current = Math.min(current + 1, total - 1)" x-bind:disabled="current === total - 1" />
                </div>
            @endif

            @foreach ($screens as $screen)
                @if (filled($screen['caption']))
                    <span
                        x-show="current === {{ $loop->index }}"
                        @unless ($loop->first) style="display: none" @endunless
                        class="inline-block font-hand text-[1.1875rem]/[1.375rem] text-enby-purple-text motion-ok:-rotate-1"
                    >{{ $screen['caption'] }}</span>
                @endif
            @endforeach
        </figcaption>
    </figure>

    @if ($hasText)
        </div>
    @endif
@endif
