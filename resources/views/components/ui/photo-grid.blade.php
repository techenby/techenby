@props(['photos', 'title', 'name', 'models' => [], 'columns' => 'grid-cols-4', 'limit' => null])

@php
    $photos = collect($photos);
    $tileCount = $photos->count() + count($models);
    $shownCount = $limit ? min($limit, $tileCount) : $tileCount;
    $hiddenCount = $tileCount - $shownCount;

    // In the two-column phone grid, an odd last photo spans the row instead of leaving a gap beside it.
    $widensLastPhoto = str_starts_with($columns, 'grid-cols-2 ') && $shownCount % 2 === 1 && $shownCount <= $photos->count();
@endphp

<div {{ $attributes }} data-lightbox>
    {{-- Tiles past the limit stay in the page (hidden) so each thumb still lines up with its lightbox slide. --}}
    <ul role="list" aria-label="Photos of {{ $title }}" class="grid list-none gap-3 space-y-0 pl-0 {{ $columns }}">
        @foreach ($photos as $photo)
            @php($isWide = $widensLastPhoto && $loop->iteration === $shownCount)

            <li @class(['relative', 'hidden' => $loop->index >= $shownCount, 'max-sm:col-span-full' => $isWide])>
                {{-- Uncropped thumbs (cropped by CSS instead) share the full photo's aspect ratio, so the open/close morph doesn't reframe mid-flight. --}}
                <button
                    type="button"
                    aria-haspopup="dialog"
                    data-lightbox-trigger
                    class="relative block w-full rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-enby-purple"
                >
                    <span class="sr-only">View larger:</span>
                    <img src="{{ $photo['thumb'] }}" alt="{{ $photo['alt'] }}" loading="lazy" style="object-position: {{ $photo['focus'] }}" data-lightbox-thumb data-focus="{{ $photo['focus'] }}" @class(['aspect-square w-full rounded-lg object-cover ring-1 ring-zinc-950/10 dark:ring-white/10', 'max-sm:aspect-2/1' => $isWide])>
                    @if ($hiddenCount && $loop->iteration === $shownCount)
                        <x-ui.photo-grid-more :count="$hiddenCount" />
                    @endif
                </button>
            </li>
        @endforeach

        @foreach ($models as $model)
            @continue($photos->count() + $loop->index >= $shownCount)

            <li class="relative">
                <x-ui.stl-viewer :$model :$title :several="count($models) > 1" compact />
                @if ($hiddenCount && $photos->count() + $loop->iteration === $shownCount)
                    <x-ui.photo-grid-more :count="$hiddenCount" />
                @endif
            </li>
        @endforeach
    </ul>

    <flux:modal :$name variant="bare" class="lightbox-dialog m-0 h-dvh max-h-none w-full max-w-none overflow-hidden p-0 text-white backdrop:bg-zinc-950/95!">
        <div
            class="flex h-full flex-col"
            x-data="{
                announcement: '',
                init() {
                    const dialog = this.$el.closest('dialog')
                    const carousel = this.$el.querySelector('ui-carousel')

                    {{-- Flux only forwards a few attributes to the dialog, so name it from here. --}}
                    dialog.setAttribute('aria-labelledby', @js($name.'-title'))

                    {{-- Browsers make the scrolling track its own unnamed tab stop. The arrow keys already drive it. --}}
                    carousel.querySelector('[data-flux-carousel-track]').tabIndex = -1

                    {{-- Scrolling between slides doesn't change the DOM, so Flux's live track stays silent. Announce the selected photo instead. --}}
                    new MutationObserver(() => {
                        if (dialog.open) {
                            this.announcement = carousel.querySelector('[data-selected] [data-photo-label]')?.dataset.photoLabel ?? ''
                        }
                    }).observe(carousel, { attributeFilter: ['data-selected'], subtree: true })
                },
            }"
            x-on:keydown.right.window="$el.closest('dialog').open && $el.querySelector('ui-carousel').next()"
            x-on:keydown.left.window="$el.closest('dialog').open && $el.querySelector('ui-carousel').previous()"
        >
            <p aria-live="polite" class="sr-only" x-text="announcement"></p>

            <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6" data-lightbox-chrome>
                <h2 id="{{ $name }}-title" class="mt-0 font-display text-lg font-semibold tracking-tight text-white">{{ $title }}</h2>

                <flux:modal.close>
                    <flux:button variant="ghost" icon="x-mark" aria-label="Close photos" class="text-white! hover:bg-white/10!" />
                </flux:modal.close>
            </div>

            <flux:carousel snap="mandatory" aria-label="Photos of {{ $title }}" autofocus tabindex="-1" :arrows="$photos->count() > 1" arrows:class="max-sm:hidden" class="min-h-0 flex-1 outline-none [&>[data-flux-carousel-viewport]]:h-full" track:class="h-full gap-0" data-lightbox-carousel>
                @foreach ($photos as $photo)
                    <flux:carousel.slide class="w-full" data-lightbox-slide>
                        <figure
                            class="flex h-full flex-col items-center justify-center gap-4 px-4 pb-6 sm:px-16"
                            data-photo-label="Photo {{ $loop->iteration }} of {{ $photos->count() }}: {{ $photo['alt'] }}"
                            x-on:click.self="$flux.modal('{{ $name }}').close()"
                        >
                            {{-- The image box hugs the photo (no letterboxing), so it's an exact target for the morph. --}}
                            <div class="relative min-h-0 w-full flex-1" x-on:click.self="$flux.modal('{{ $name }}').close()">
                                <img src="{{ $photo['full'] }}" alt="" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" loading="lazy" data-lightbox-image class="absolute inset-0 m-auto h-auto max-h-full w-auto max-w-full rounded-lg">
                            </div>
                            <figcaption class="max-w-prose text-center text-sm text-pretty text-zinc-300" data-lightbox-chrome>
                                @if ($photos->count() > 1)
                                    <span aria-hidden="true" class="font-semibold text-white">{{ $loop->iteration }} of {{ $photos->count() }}</span>
                                    <span aria-hidden="true" class="text-zinc-500">·</span>
                                @endif
                                {{ $photo['alt'] }}
                            </figcaption>
                        </figure>
                    </flux:carousel.slide>
                @endforeach
            </flux:carousel>
        </div>
    </flux:modal>
</div>
