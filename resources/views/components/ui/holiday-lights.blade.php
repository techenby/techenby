@php
    $colors = ['#E43B44', '#3FA34D', '#FCF434', '#9C59D1', '#3B8FE4'];
@endphp

<div {{ $attributes->class('holiday-only holiday-lights pointer-events-none absolute inset-x-0 top-0 z-50 h-7 overflow-hidden') }} aria-hidden="true">
    <div class="flex">
        @foreach (range(0, 79) as $index)
            <span class="holiday-bulb" style="--bulb-color: {{ $colors[$index % count($colors)] }}; --bulb-delay: {{ ($index * 7 % 11) * 0.15 }}s"></span>
        @endforeach
    </div>
</div>
