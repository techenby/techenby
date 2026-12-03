@php
    $kinds = [
        'note' => [
            'label' => 'Note',
            'icon' => 'information-circle',
            'box' => 'border-blue-200 bg-blue-50 dark:border-blue-400/30 dark:bg-blue-400/10',
            'heading' => 'text-blue-800 dark:text-blue-200',
            'glyph' => 'text-blue-600 dark:text-blue-400',
        ],
        'tip' => [
            'label' => 'Tip',
            'icon' => 'light-bulb',
            'box' => 'border-green-300 bg-green-50 dark:border-green-400/30 dark:bg-green-400/10',
            'heading' => 'text-green-800 dark:text-green-200',
            'glyph' => 'text-green-600 dark:text-green-400',
        ],
        'important' => [
            'label' => 'Important',
            'icon' => 'megaphone',
            'box' => 'border-enby-purple/40 bg-enby-purple/5 dark:border-enby-purple/50 dark:bg-enby-purple/10',
            'heading' => 'text-enby-purple-text',
            'glyph' => 'text-enby-purple dark:text-enby-purple-on-dark',
        ],
        'warning' => [
            'label' => 'Warning',
            'icon' => 'exclamation-triangle',
            'box' => 'border-amber-300 bg-amber-50 dark:border-amber-400/30 dark:bg-amber-400/10',
            'heading' => 'text-amber-800 dark:text-amber-200',
            'glyph' => 'text-amber-600 dark:text-amber-400',
        ],
        'caution' => [
            'label' => 'Caution',
            'icon' => 'hand-raised',
            'box' => 'border-red-200 bg-red-50 dark:border-red-400/30 dark:bg-red-400/10',
            'heading' => 'text-red-800 dark:text-red-200',
            'glyph' => 'text-red-600 dark:text-red-400',
        ],
    ];

    $kind = (string) ($kind ?? 'note');
    $kind = array_key_exists($kind, $kinds) ? $kind : 'note';
    $style = $kinds[$kind];
    $heading = filled($label ?? null) ? (string) $label : $style['label'];
    $text = (string) ($text ?? '');
@endphp

@if (filled(trim(strip_tags($text))))
    <div role="note" data-callout="{{ $kind }}" class="rounded-xl border px-5 py-4 {{ $style['box'] }}">
        <p class="flex items-center gap-2 font-display text-sm/5 font-semibold tracking-[0.04em] {{ $style['heading'] }}">
            <flux:icon :icon="$style['icon']" variant="mini" class="size-5 shrink-0 {{ $style['glyph'] }}" />
            {{ $heading }}
        </p>

        <div class="mt-2 space-y-3 text-base/7 text-zinc-700 dark:text-zinc-300">
            {!! $text !!}
        </div>
    </div>
@endif
