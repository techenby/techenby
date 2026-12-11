@props(['palette' => 'birthday'])

@php
    /** @var array{cone: string, stripes: string, dots: string, trim: string} $colors */
    $colors = match ($palette) {
        'newyear' => ['cone' => '#1F1F23', 'stripes' => '#E0B341', 'dots' => '#C9CED6', 'trim' => '#E0B341'],
        default => ['cone' => '#9C59D1', 'stripes' => '#FCF434', 'dots' => '#3B8FE4', 'trim' => '#E43B44'],
    };
@endphp

<svg {{ $attributes }} viewBox="0 0 48 60" aria-hidden="true" focusable="false">
    <path d="M24 6 L42 52 H6 Z" fill="{{ $colors['cone'] }}" />
    <g fill="{{ $colors['stripes'] }}">
        <path d="M18.52 20 L29.48 20 L31.43 25 L16.57 25 Z" />
        <path d="M13.04 34 L34.96 34 L36.91 39 L11.09 39 Z" />
    </g>
    <g fill="{{ $colors['dots'] }}">
        <circle cx="21" cy="30" r="1.6" />
        <circle cx="28" cy="29" r="1.4" />
        <circle cx="19" cy="45" r="1.6" />
        <circle cx="30" cy="45" r="1.4" />
    </g>
    <rect x="4" y="49" width="40" height="7" rx="3.5" fill="{{ $colors['trim'] }}" />
    <circle cx="24" cy="6" r="5" fill="{{ $colors['trim'] }}" />
</svg>
