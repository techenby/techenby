@props(['title' => null, 'description' => null, 'socialTitle' => null, 'socialImage' => null, 'updatedAt' => null, 'hideEmail' => false, 'rssFeedTitle' => null, 'rssFeedUrl' => null, 'noindex' => false])

@php
    use Carbon\CarbonInterface;
    use Statamic\Facades\Entry;
    use Statamic\Facades\GlobalSet;
    use Statamic\Fields\Value;

    $updatedAt = $updatedAt instanceof Value ? $updatedAt->value() : $updatedAt;
    $updatedAt = $updatedAt instanceof CarbonInterface ? $updatedAt : null;

    $comms = collect(GlobalSet::findByHandle('andy')?->inCurrentSite()?->toAugmentedCollection()->get('comms')?->value() ?? [])
        ->when($hideEmail, fn ($comms) => $comms->reject(fn ($method) => str_starts_with((string) $method->url, 'mailto:')));

    $allHolidays = config('app.holiday_flare') ? Entry::query()->where('collection', 'holidays')->get() : collect();

    $decorations = $allHolidays->map(fn ($holiday) => $holiday->get('decoration'))->unique()->values();

    // The head script takes the first holiday that covers today, so list the shortest ranges first:
    // a one-day holiday inside a longer season (New Year's Eve inside winter) wins on its days.
    $dayOfYear = fn (string $monthDay): int => Carbon\Carbon::createFromFormat('Y-m-d', "2000-{$monthDay}")->dayOfYear;

    $holidays = $allHolidays
        ->filter(fn ($holiday) => $holiday->published())
        ->map(fn ($holiday) => [
            'decoration' => $holiday->get('decoration'),
            'startsOn' => $holiday->get('starts_on'),
            'endsOn' => $holiday->get('ends_on'),
        ])
        ->sortBy(fn (array $holiday): int => ($dayOfYear($holiday['endsOn']) - $dayOfYear($holiday['startsOn']) + 366) % 366)
        ->values();
@endphp

<!doctype html>
<html lang="{{ Statamic\Facades\Site::current()->shortLocale() }}" class="antialiased has-[[data-sticky-heading]]:scroll-pt-16">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>

        @if ($noindex)
            <meta name="robots" content="noindex">
        @endif

        @if (filled($description))
            <meta name="description" content="{{ $description }}">
            <meta property="og:description" content="{{ $description }}">
        @endif

        @if (filled($socialImage))
            <meta property="og:type" content="article">
            <meta property="og:title" content="{{ $socialTitle }}">
            <meta property="og:image" content="{{ $socialImage }}">
            <meta property="og:image:width" content="{{ App\Support\SocialCard::WIDTH }}">
            <meta property="og:image:height" content="{{ App\Support\SocialCard::HEIGHT }}">
            <meta name="twitter:card" content="summary_large_image">
        @endif

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="alternate" type="application/rss+xml" title="Andy Swick’s Log" href="{{ route('log.feed') }}">
        @if (filled($rssFeedTitle) && filled($rssFeedUrl))
            <link rel="alternate" type="application/rss+xml" title="{{ $rssFeedTitle }}" href="{{ $rssFeedUrl }}">
        @endif

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible+Next:ital,wght@0,200..800;1,200..800&family=Recursive:wght,MONO@300..1000,0..1&family=Gaegu:wght@400;700&family=Pixelify+Sans:wght@400..700&display=swap" rel="stylesheet">
        @vite(['resources/js/site.js', 'resources/css/site.css'])

        @fluxAppearance

        <script>
            (() => {
                const root = document.documentElement;
                let textSize = null;
                let reduceMotion = null;
                let readingComfortCollapsed = null;

                try {
                    textSize = localStorage.getItem('techenby:text-size');
                    reduceMotion = localStorage.getItem('techenby:reduce-motion');
                    readingComfortCollapsed = localStorage.getItem('techenby:reading-comfort-collapsed');
                } catch {}

                if (['sm', 'base', 'lg'].includes(textSize)) {
                    root.dataset.textSize = textSize;
                }

                root.classList.toggle(
                    'reduce-motion',
                    reduceMotion === null ? matchMedia('(prefers-reduced-motion: reduce)').matches : reduceMotion === 'true',
                );

                root.toggleAttribute('data-reading-comfort-collapsed', readingComfortCollapsed === 'true');

                @if ($decorations->isNotEmpty())
                    const today = new Date();
                    const monthDay = `${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
                    const requestedDecoration = new URLSearchParams(location.search).get('holiday');
                    const previewDecoration = {{ Js::from($decorations) }}.includes(requestedDecoration) ? requestedDecoration : null;
                    const decoration = previewDecoration ?? {{ Js::from($holidays) }}.find(({ startsOn, endsOn }) => startsOn <= endsOn
                        ? monthDay >= startsOn && monthDay <= endsOn
                        : monthDay >= startsOn || monthDay <= endsOn)?.decoration;
                    let holidayFlare = null;

                    try {
                        holidayFlare = localStorage.getItem('techenby:holiday-flare');
                    } catch {}

                    if (decoration) {
                        root.dataset.holidaySeason = decoration;

                        if (previewDecoration || holidayFlare !== 'false') {
                            root.dataset.holiday = decoration;
                        }
                    }
                @endif
            })();
        </script>
    </head>
    <body class="enby-stripe min-h-dvh bg-zinc-50 dark:bg-zinc-900">
        @foreach ($decorations as $decoration)
            @if ($decoration === 'spooky')
                <x-ui.holiday-cobwebs />
            @else
                <x-ui.holiday-lights :$decoration />
            @endif
        @endforeach

        <flux:sidebar sticky collapsible="mobile" class="overscroll-x-auto! bg-zinc-50 dark:bg-zinc-900">
            <a href="/" class="max-lg:hidden self-start rounded-lg px-2 pt-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-enby-purple">
                <x-ui.wordmark class="h-8 w-auto" />
            </a>

            <flux:sidebar.header class="justify-start! gap-3 px-2">
                <x-ui.avatar size="lg" />
                <div>
                    <flux:heading size="lg" class="font-display font-semibold">Andy Swick</flux:heading>
                    <flux:text>they/them</flux:text>
                </div>
            </flux:sidebar.header>
            <x-ui.main-nav />

            <flux:sidebar.spacer />

            <x-ui.spicy-preferences />
        </flux:sidebar>

        <flux:header class="lg:hidden bg-white dark:bg-zinc-800">
            <a href="/" class="flex items-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-enby-purple">
                <x-ui.wordmark class="h-7 w-auto" />
            </a>
            <flux:spacer />
            <flux:button variant="outline" size="sm" icon="bars-2" x-data x-on:click="$dispatch('flux-sidebar-toggle')" data-flux-sidebar-toggle>Menu</flux:button>
        </flux:header>

        <flux:main inset class="lg:ms-0 xl:px-20 lg:overscroll-x-auto! has-[[data-sticky-heading]]:scroll-pt-16">
            {{ $slot }}

            <x-ui.site-footer :$comms :$updatedAt class="mt-16" />

            <x-ui.spicy-preferences class="mt-10 lg:hidden" />
        </flux:main>

        @livewireScripts
        @fluxScripts
    </body>
</html>
