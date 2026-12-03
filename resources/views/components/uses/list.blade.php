<section
    class="grid gap-4 border-t border-zinc-950/10 pt-8 dark:border-white/10"
    aria-labelledby="uses-list-heading"
    x-data="{
        search: '',
        types: [],
        matches(title, type) {
            return title.toLowerCase().includes(this.search.trim().toLowerCase())
                && (this.types.length === 0 || this.types.includes(type))
        },
    }"
>
    <h2 id="uses-list-heading" class="font-display text-2xl font-semibold tracking-tight text-zinc-800 dark:text-white">Everything I use</h2>

    <div class="flex gap-4">
        <flux:input x-model="search" placeholder="Looking for something?" aria-label="Search" icon="magnifying-glass" />

        <flux:dropdown>
            <flux:button icon="funnel" icon:variant="outline">Filter</flux:button>

            <flux:menu keep-open>
                <flux:menu.checkbox.group x-model="types">
                    <s:taxonomy:types>
                        <flux:menu.checkbox :value="$slug">{{ $title }}</flux:menu.checkbox>
                    </s:taxonomy:types>
                </flux:menu.checkbox.group>
            </flux:menu>
        </flux:dropdown>
    </div>

    <div class="min-w-0 max-w-full">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Item</flux:table.column>
                <flux:table.column>Type</flux:table.column>
                <flux:table.column>Links</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                <s:collection:uses>
                    <flux:table.row :key="$id" x-show="matches({{ Js::from((string) $title) }}, {{ Js::from((string) ($types?->slug ?? '')) }})">
                        <flux:table.cell variant="strong" class="font-semibold">{{ $title }}</flux:table.cell>

                        <flux:table.cell>{{ $types->title }}</flux:table.cell>

                        <flux:table.cell>
                            <div class="flex flex-wrap gap-x-4 gap-y-1">
                                @foreach ($links as $link)
                                    <a href="{{ $link->url }}" class="whitespace-nowrap text-zinc-600 underline decoration-enby-purple decoration-2 underline-offset-4 hover:text-zinc-800 dark:text-zinc-300 dark:hover:text-white">{{ $link->label }}</a>
                                @endforeach
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                </s:collection:uses>
            </flux:table.rows>
        </flux:table>
    </div>
</section>
