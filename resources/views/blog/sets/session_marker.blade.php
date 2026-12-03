@php
    $heading = (string) ($edge ?? 'start') === 'end' ? 'Session end' : 'Session start';
    $note = filled($note ?? null) ? (string) $note : null;
@endphp

<div data-session-marker role="separator" aria-label="{{ $heading }}" class="flex items-center gap-3 text-xs/4 font-semibold tracking-[0.04em] text-zinc-500 dark:text-zinc-400">
    <span aria-hidden="true" class="h-px flex-1 bg-zinc-200 dark:bg-white/10"></span>
    <span>{{ $heading }}@if ($note) <span class="font-normal">· {{ $note }}</span>@endif</span>
    <span aria-hidden="true" class="h-px flex-1 bg-zinc-200 dark:bg-white/10"></span>
</div>
