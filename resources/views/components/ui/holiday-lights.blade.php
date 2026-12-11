@props(['decoration'])

@php
    $bulbColors = ['#E43B44', '#3FA34D', '#FCF434', '#9C59D1', '#3B8FE4'];
    $flags = ['rainbow', 'trans', 'nonbinary', 'bi', 'pan', 'lesbian', 'ace'];

    /**
     * Pride bunting: seven flags along each 10rem swag of the string drawn in site.css,
     * whose curve sits at y = 0.1 + 1.2t(1 − t) rem. Each flag's top edge rests on the
     * string, tilted to the string's slope at that point.
     */
    $flagsPerSwag = 7;
    $swagWidth = 10;
    $bunting = collect(range(0, 16 * $flagsPerSwag - 1))->map(function (int $index) use ($flagsPerSwag, $swagWidth, $flags): array {
        $t = ($index % $flagsPerSwag + 0.5) / $flagsPerSwag;

        return [
            'flag' => $flags[$index % count($flags)],
            'x' => round((intdiv($index, $flagsPerSwag) + $t) * $swagWidth, 3),
            'y' => round(0.1 + 1.2 * $t * (1 - $t), 3),
            'angle' => round(rad2deg(atan(0.12 * (1 - 2 * $t))), 2),
            'delay' => ($index * 7 % 11) * 0.15,
        ];
    });
@endphp

<div {{ $attributes->class(["holiday-{$decoration} holiday-lights pointer-events-none absolute inset-x-0 top-0 z-50 overflow-hidden h-7"]) }} aria-hidden="true">
    <div class="flex">
        @if ($decoration === 'pride')
            @foreach ($bunting as $pennant)
                <span class="holiday-flag holiday-flag-{{ $pennant['flag'] }}" style="--flag-x: {{ $pennant['x'] }}rem; --flag-y: {{ $pennant['y'] }}rem; --flag-angle: {{ $pennant['angle'] }}deg; --ornament-delay: {{ $pennant['delay'] }}s"></span>
            @endforeach
        @else
            @foreach (range(0, 79) as $index)
                <span class="holiday-bulb" style="--bulb-color: {{ $bulbColors[$index % count($bulbColors)] }}; --ornament-delay: {{ ($index * 7 % 11) * 0.15 }}s"></span>
            @endforeach
        @endif
    </div>
</div>
