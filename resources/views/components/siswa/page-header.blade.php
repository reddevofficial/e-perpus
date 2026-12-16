@props([
    'title' => null,
    'subtitle' => null,
    'surface' => 'bg-spine-mint',
])

@php
    // Same five books on every page, started at a different one so no two headers look alike.
    $spines = ['h-20 w-7 bg-spine-maroon', 'h-16 w-9 bg-white', 'h-24 w-8 bg-spine-navy', 'h-18 w-6 bg-spine-coral', 'h-22 w-10 bg-spine-forest'];
    $start = strlen((string) $title) % count($spines);
    $spines = [...array_slice($spines, $start), ...array_slice($spines, 0, $start)];
@endphp

{{-- Page heading for every student screen. `surface` is the colour of the section; text on it is always ink. --}}
<header {{ $attributes->merge(['class' => "flex items-end justify-between gap-8 overflow-hidden rounded-2xl px-5 sm:px-8 {$surface}"]) }}>
    <div class="min-w-0 py-6 sm:py-8">
        <h1 class="text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">{{ $title }}</h1>

        @if ($subtitle)
            <p class="mt-1.5 max-w-2xl text-ink/85">{{ $subtitle }}</p>
        @endif

        @if (! $slot->isEmpty())
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 font-semibold">{{ $slot }}</div>
        @endif
    </div>

    <div class="hidden shrink-0 items-end gap-1 md:flex" aria-hidden="true">
        @foreach ($spines as $spine)
            <span @class([$spine, 'flex flex-col justify-between rounded-t-sm py-2', 'origin-bottom-left translate-x-2 -rotate-6' => $loop->last])>
                <span class="h-1 border-y border-ink/30"></span>
                <span class="h-1 border-y border-ink/30"></span>
            </span>
        @endforeach
    </div>
</header>
