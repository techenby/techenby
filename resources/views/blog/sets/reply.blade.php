@php
    use App\Support\BlogCodeHighlighter;

    $text = (string) ($text ?? '');
    $heading = filled($label ?? null) ? (string) $label : 'Claude';

    // A long reply shows a preview: its end when my next prompt answers it, its start when it closes the session.
    $clamp = in_array($clamp ?? null, ['start', 'end'], true) ? $clamp : null;
@endphp

@if (filled(trim(strip_tags($text, '<img><hr><table>'))))
    <figure data-chat-reply @if ($clamp) x-data="{ open: false }" @endif>
        <figcaption class="mb-2 flex items-center gap-2 text-sm/5 font-semibold text-zinc-800 dark:text-white">
            <span aria-hidden="true" class="grid size-6 shrink-0 place-items-center rounded-full bg-zinc-100 text-zinc-600 ring-1 ring-zinc-950/10 dark:bg-white/10 dark:text-zinc-300 dark:ring-white/10">
                <flux:icon.sparkles variant="micro" class="size-3.5" />
            </span>
            {{ $heading }}
        </figcaption>

        <div class="flex flex-col rounded-2xl rounded-tl-md border border-zinc-200 bg-white text-base/7 text-zinc-700 dark:border-white/10 dark:bg-white/5 dark:text-zinc-300">
            @if ($clamp)
                <div x-show="! open" @class(['px-5', 'order-first pt-4' => $clamp === 'end', 'order-last pb-4' => $clamp === 'start'])>
                    <flux:button size="sm" :icon="$clamp === 'end' ? 'chevron-up' : 'chevron-down'" icon:variant="micro" aria-expanded="false" x-on:click="open = true">Show the full reply</flux:button>
                </div>
            @endif

            <div
                @if ($clamp) data-clamped x-bind:data-clamped="! open" @endif
                @class([
                    'space-y-4 px-5 py-4',
                    'data-clamped:flex data-clamped:max-h-48 data-clamped:flex-col data-clamped:overflow-hidden data-clamped:*:shrink-0' => $clamp,
                    'data-clamped:justify-end data-clamped:mask-t-from-60%' => $clamp === 'end',
                    'data-clamped:mask-b-from-60%' => $clamp === 'start',
                ])
            >
                {!! app(BlogCodeHighlighter::class)->highlight($text) !!}
            </div>
        </div>
    </figure>
@endif
