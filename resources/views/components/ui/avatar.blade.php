@php
    use Statamic\Facades\GlobalSet;

    $src = GlobalSet::findByHandle('andy')?->inCurrentSite()?->augmentedValue('avatar')->value()?->url();
@endphp

<span {{ $attributes->only('class')->class('relative inline-flex shrink-0') }}>
    <flux:avatar circle :$src {{ $attributes->except('class')->merge(['alt' => 'Andy Swick']) }} />

    <x-ui.santa-hat class="holiday-winter pointer-events-none absolute -top-[20%] left-[5%] w-[64%] -scale-x-100 -rotate-[12deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
</span>
