<flux:card
    variant="outline"
    size="sm"
    :$attributes
    x-data="{
        textSize: document.documentElement.dataset.textSize ?? 'base',
        reduceMotion: document.documentElement.classList.contains('reduce-motion'),
        collapsed: 'readingComfortCollapsed' in document.documentElement.dataset,
        holidayFlare: 'holiday' in document.documentElement.dataset,
        remember(key, value) {
            try { localStorage.setItem(key, value) } catch {}
        },
        syncCarousels(reduce) {
            document.querySelectorAll('ui-carousel').forEach((carousel) => carousel.setAttribute('scroll', reduce ? 'instant' : 'smooth'))
        },
        init() {
            this.syncCarousels(this.reduceMotion)

            this.$nextTick(() => document.documentElement.removeAttribute('data-reading-comfort-collapsed'))

            this.$watch('textSize', (size) => {
                document.documentElement.dataset.textSize = size
                this.remember('techenby:text-size', size)
                this.$dispatch('techenby-preferences', { textSize: size })
            })

            this.$watch('reduceMotion', (reduce) => {
                document.documentElement.classList.toggle('reduce-motion', reduce)
                this.remember('techenby:reduce-motion', reduce)
                this.syncCarousels(reduce)
                this.$dispatch('techenby-preferences', { reduceMotion: reduce })
            })

            this.$watch('holidayFlare', (show) => {
                const root = document.documentElement

                if (show && root.dataset.holidaySeason) {
                    root.dataset.holiday = root.dataset.holidaySeason
                } else {
                    delete root.dataset.holiday
                }
                this.remember('techenby:holiday-flare', show)
                this.$dispatch('techenby-preferences', { holidayFlare: show })
            })

            this.$watch('collapsed', (collapsed) => {
                this.remember('techenby:reading-comfort-collapsed', collapsed)
                this.$dispatch('techenby-preferences', { collapsed })
            })
        },
    }"
    x-on:techenby-preferences.window="Object.assign($data, $event.detail)"
>
    <flux:accordion transition>
        <flux:accordion.item
            expanded
            x-effect="open = ! collapsed"
            x-init="$watch('open', (open) => collapsed = ! open)"
        >
            <flux:accordion.heading class="font-semibold">Reading comfort</flux:accordion.heading>

            <flux:accordion.content class="flex flex-col gap-4 pt-4! in-[[data-reading-comfort-collapsed]]:hidden">
                <div class="flex items-center justify-between gap-3">
                    <flux:label class="font-normal text-zinc-600 dark:text-zinc-300">Text size</flux:label>
                    <flux:radio.group variant="segmented" size="sm" x-model="textSize" aria-label="Text size" class="w-auto">
                        <flux:radio value="sm" aria-label="Small text"><span class="text-sm">A</span></flux:radio>
                        <flux:radio value="base" aria-label="Default text"><span class="text-base">A</span></flux:radio>
                        <flux:radio value="lg" aria-label="Large text"><span class="text-lg">A</span></flux:radio>
                    </flux:radio.group>
                </div>

                <flux:field variant="inline" class="justify-between">
                    <flux:label class="font-normal text-zinc-600 dark:text-zinc-300">Reduce motion</flux:label>
                    <flux:switch x-model="reduceMotion" />
                </flux:field>

                @if (config('app.holiday_flare'))
                    <flux:field variant="inline" class="holiday-season-only justify-between">
                        <flux:label class="font-normal text-zinc-600 dark:text-zinc-300">Holiday decorations</flux:label>
                        <flux:switch x-model="holidayFlare" />
                    </flux:field>
                @endif

                <div class="flex flex-col gap-2">
                    <flux:label class="font-normal text-zinc-600 dark:text-zinc-300">Appearance</flux:label>
                    <flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance" aria-label="Appearance" class="w-full *:flex-1">
                        <flux:radio value="light">Light</flux:radio>
                        <flux:radio value="dark">Dark</flux:radio>
                        <flux:radio value="system">Auto</flux:radio>
                    </flux:radio.group>
                </div>
            </flux:accordion.content>
        </flux:accordion.item>
    </flux:accordion>
</flux:card>
