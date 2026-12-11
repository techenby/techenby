@php
    /**
     * A corner cobweb in a 100×100 box anchored at the top-left corner: spokes fan out from
     * the corner, and each ring sags toward it between neighbouring spokes.
     */
    $spokeAngles = [0, 17, 36, 54, 73, 90];
    $ringRadii = [16, 31, 47, 64, 82, 98];

    $point = fn (float $radius, float $degrees): array => [$radius * cos(deg2rad($degrees)), $radius * sin(deg2rad($degrees))];
    $format = fn (array $point): string => round($point[0], 2) . ' ' . round($point[1], 2);

    $spokes = collect($spokeAngles)->map(fn (int $angle): string => 'M0 0L' . $format($point(104, $angle)));

    $rings = collect($ringRadii)->map(function (int $radius) use ($spokeAngles, $point, $format): string {
        return collect($spokeAngles)->sliding(2)->map(function ($pair) use ($radius, $point, $format): string {
            [$from, $to] = $pair->values()->all();
            $start = $point($radius, $from);
            $end = $point($radius, $to);
            $sag = [($start[0] + $end[0]) / 2 * 0.86, ($start[1] + $end[1]) / 2 * 0.86];

            return 'M' . $format($start) . 'Q' . $format($sag) . ' ' . $format($end);
        })->implode('');
    });

    $web = $spokes->merge($rings)->implode('');
@endphp

<div {{ $attributes->class('holiday-spooky pointer-events-none fixed inset-0 z-50 overflow-hidden text-zinc-400 dark:text-zinc-500') }} aria-hidden="true">
    <svg viewBox="0 0 100 100" class="absolute top-0 right-0 size-24 -scale-x-100 sm:size-44" fill="none" stroke="currentColor" stroke-width="0.7" stroke-linecap="round">
        <path d="{{ $web }}" />
    </svg>

    <svg viewBox="0 0 100 100" class="absolute right-0 bottom-0 size-20 rotate-180 sm:size-32" fill="none" stroke="currentColor" stroke-width="0.8" stroke-linecap="round">
        <path d="{{ $web }}" />
    </svg>

    <div class="holiday-spider absolute -top-20 right-5 flex flex-col items-center sm:right-7">
        <span class="h-36 w-px bg-current"></span>
        <svg viewBox="0 0 32 32" class="-mt-1 size-7 text-zinc-800 dark:text-zinc-200">
            <g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
                <path d="M12 13 L6 8 L2 10 M12 16 L5 14 L1 17 M12 19 L5 20 L2 25 M13 21 L8 25 L7 30" />
                <path d="M20 13 L26 8 L30 10 M20 16 L27 14 L31 17 M20 19 L27 20 L30 25 M19 21 L24 25 L25 30" />
            </g>
            <circle cx="16" cy="11" r="3.5" fill="currentColor" />
            <ellipse cx="16" cy="19" rx="5.5" ry="6.5" fill="currentColor" />
            <circle cx="14.6" cy="10.4" r="0.9" fill="#FCF434" />
            <circle cx="17.4" cy="10.4" r="0.9" fill="#FCF434" />
        </svg>
    </div>
</div>
