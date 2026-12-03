@props(['count'])

<span class="pointer-events-none absolute inset-0 grid place-items-center rounded-lg bg-zinc-800/55 font-display text-[1.375rem]/7 font-semibold tracking-[-0.01em] text-white">
    <span aria-hidden="true">+{{ $count }}</span>
    <span class="sr-only">and {{ $count }} more</span>
</span>
