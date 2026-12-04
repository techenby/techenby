@php
    $title = trim((string) ($title ?? ''));
@endphp

@if ($title !== '')
    <h2 id="{{ $id }}">Update: {{ $title }}</h2>

    @if ($date ?? null)
        <p class="mt-1.5! text-sm/5 text-zinc-500 dark:text-zinc-400"><time datetime="{{ $date->toDateString() }}">{{ $date->format('M j, Y') }}</time></p>
    @endif
@endif
