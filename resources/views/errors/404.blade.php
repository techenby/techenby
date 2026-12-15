<x-layout title="Page not found">
    <div class="max-w-[42.5rem] space-y-8">
        <x-ui.page-header heading="Page not found" subheading="Whatever was here has wandered off, or never existed in the first place." />

        <figure class="max-w-[27.5rem] space-y-4">
            {!! file_get_contents(resource_path('images/404-couch.svg')) !!}
            <figcaption class="font-hand text-[1.3125rem]/6 text-enby-purple-text">I checked under the couch, too</figcaption>
        </figure>

        <ul role="list" class="flex flex-wrap gap-x-6 gap-y-2">
            <li><a href="/" class="text-[0.9375rem] font-bold text-zinc-800 underline decoration-enby-yellow decoration-3 underline-offset-5 dark:text-white">Back home</a></li>
            <li><a href="/log" class="text-[0.9375rem] font-bold text-zinc-800 underline decoration-enby-purple decoration-3 underline-offset-5 dark:text-white">Browse the Log</a></li>
        </ul>
    </div>
</x-layout>
