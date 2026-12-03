@php
    $text = trim((string) ($text ?? ''));
    $heading = filled($label ?? null) ? (string) $label : 'Me';
@endphp

@if ($text !== '')
    <figure data-chat-prompt class="ml-auto w-fit max-w-[88%]">
        <figcaption class="mb-1.5 text-right font-display text-xs/4 font-semibold tracking-[0.04em] text-zinc-500 dark:text-zinc-400">
            {{ $heading }}
        </figcaption>

        <blockquote class="border-0 not-italic rounded-2xl rounded-tr-md bg-enby-purple/10 px-5 py-3.5 text-base/7 whitespace-pre-line text-zinc-800 dark:bg-enby-purple/20 dark:text-zinc-100">{{ $text }}</blockquote>
    </figure>
@endif
