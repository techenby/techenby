@php
    use Statamic\Facades\GlobalSet;

    $src = GlobalSet::findByHandle('andy')?->inCurrentSite()?->augmentedValue('avatar')->value()?->url();
@endphp

<span {{ $attributes->only('class')->class('relative inline-flex shrink-0') }}>
    <flux:avatar circle :$src {{ $attributes->except('class')->merge(['alt' => 'Andy Swick']) }} />

    <x-ui.santa-hat class="holiday-winter pointer-events-none absolute -top-[20%] left-[5%] w-[64%] -scale-x-100 -rotate-[12deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
    <x-ui.party-hat class="holiday-birthday pointer-events-none absolute -top-[24%] left-[20%] w-[40%] -rotate-[12deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
    <x-ui.party-hat palette="newyear" class="holiday-newyear pointer-events-none absolute -top-[24%] left-[20%] w-[40%] -rotate-[12deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
    <x-ui.witch-hat class="holiday-spooky pointer-events-none absolute -top-[29%] left-[13%] w-[76%] -rotate-[6deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
    <x-ui.straw-hat class="holiday-pirate pointer-events-none absolute -top-[25%] -left-[2%] w-[104%] -rotate-[4deg] drop-shadow-[0_1px_2px_rgb(0_0_0_/_0.55)]" />
</span>
