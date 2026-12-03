@php
    use App\Support\BlogCodeHighlighter;

    $text = (string) ($text ?? '');
    $heading = filled($label ?? null) ? (string) $label : 'Claude';
@endphp

@if (filled(trim(strip_tags($text, '<img><hr><table>'))))
    <figure data-chat-reply class="mr-auto max-w-[94%]">
        <figcaption class="mb-1.5 font-display text-xs/4 font-semibold tracking-[0.04em] text-zinc-500 dark:text-zinc-400">
            {{ $heading }}
        </figcaption>

        <div class="space-y-4 rounded-2xl rounded-tl-md border border-zinc-200 bg-white px-5 py-4 text-base/7 text-zinc-700 dark:border-white/10 dark:bg-white/5 dark:text-zinc-300">
            {!! app(BlogCodeHighlighter::class)->highlight($text) !!}
        </div>
    </figure>
@endif
