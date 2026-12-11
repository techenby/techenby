@php
    $text = trim((string) ($text ?? ''));
    $paragraphs = preg_split('/\R\s*\R/', $text) ?: [];
@endphp

@if ($text !== '')
    <figure data-chat-prompt class="ml-auto w-fit max-w-[94%] sm:max-w-[88%] {{ $class ?? '' }}">
        <figcaption class="mb-2 flex items-center justify-end gap-2 text-sm/5 font-semibold text-zinc-800 dark:text-white">
            Andy
            <x-ui.avatar size="xs" alt="" />
        </figcaption>

        <blockquote class="space-y-2.5 rounded-2xl rounded-tr-md border-0 bg-enby-purple/10 px-5 py-3.5 text-base/7 text-zinc-800 not-italic dark:bg-enby-purple/20 dark:text-zinc-100">
            @foreach ($paragraphs as $paragraph)
                <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
            @endforeach
        </blockquote>
    </figure>
@endif
