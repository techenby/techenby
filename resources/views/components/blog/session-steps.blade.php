@props(['steps', 'toolRuns' => 0])

@php
    $count = count($steps);
@endphp

{{-- What Claude did between my prompt and its answer, folded away so the conversation reads first. --}}
<details class="group/steps">
    <summary class="inline-flex h-8 cursor-pointer list-none items-center gap-2 rounded-md border border-zinc-200 border-b-zinc-300/80 bg-white ps-2 pe-3 text-sm font-medium text-zinc-800 shadow-xs hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-enby-purple dark:border-zinc-600 dark:bg-zinc-700 dark:text-white dark:hover:bg-zinc-600/75 [&::-webkit-details-marker]:hidden">
        <flux:icon.chevron-right variant="micro" class="text-zinc-500 group-open/steps:rotate-90 dark:text-zinc-400" />
        <span><span class="group-open/steps:hidden">Show</span><span class="hidden group-open/steps:inline">Hide</span> {{ $count }} {{ Str::plural('step', $count) }}</span>
        @if ($toolRuns)
            <span class="-ms-1 font-normal text-zinc-500 dark:text-zinc-400">· {{ $toolRuns }} tool {{ Str::plural('run', $toolRuns) }}</span>
        @endif
    </summary>

    <div class="mt-4 flex flex-col gap-5 border-l-2 border-zinc-200 pl-5 dark:border-white/10">
        @foreach ($steps as $step)
            @if ($step['set'] === null)
                <div class="space-y-4">{!! $step['html'] !!}</div>
            @else
                @includeIf('blog.sets.'.$step['set'], [...$step['values'], 'bare' => true])
            @endif
        @endforeach
    </div>
</details>
