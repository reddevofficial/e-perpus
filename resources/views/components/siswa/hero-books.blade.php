{{-- Books standing along the bottom edge of the hero, below the figures. Takes only the height left over in
     its column: the spines are taller than it ever gets, so they rise from the edge at any height. --}}
<div {{ $attributes->merge(['class' => 'min-h-0 basis-0 overflow-hidden [container-type:size]']) }} aria-hidden="true">
    <div class="hidden h-full items-start gap-1 px-8 [@container(height>=2.5rem)]:flex">
        @foreach ([
            ['bg-spine-coral text-white', 'grow-3', 'mt-3'],
            ['bg-spine-cream text-shelf', 'grow-2', 'mt-6'],
            ['bg-spine-forest text-white', 'grow-4', 'mt-1'],
            ['bg-spine-mustard text-ink', 'grow-2', 'mt-4'],
            ['bg-spine-navy text-white', 'grow-3', 'mt-0'],
            ['bg-spine-mint text-ink', 'grow-3', 'mt-5'],
            ['bg-spine-maroon text-white', 'grow-2', 'mt-2'],
            ['bg-spine-sky text-ink', 'grow-4', 'mt-6'],
            ['bg-spine-coral text-white', 'grow-2', 'mt-1'],
            ['bg-spine-mustard text-ink', 'grow-3', 'mt-3'],
            ['bg-spine-cream text-shelf', 'grow-2', 'mt-0'],
            ['bg-spine-forest text-white', 'grow-3', 'mt-5'],
            ['bg-spine-lilac text-ink', 'grow-2', 'mt-2'],
            ['bg-spine-navy text-white', 'grow-4', 'mt-4'],
        ] as [$spine, $thickness, $offset])
            <span class="flex h-100 min-w-0 shrink-0 basis-0 flex-col items-center rounded-t-sm pt-2.5 transition-[translate] duration-200 ease-out motion-safe:animate-rise-in motion-safe:hover:-translate-y-2.5 {{ $spine }} {{ $thickness }} {{ $offset }}" style="--i: {{ $loop->index }}">
                <span class="h-1.5 w-full shrink-0 border-y-2 border-current opacity-50"></span>
                <span class="mt-4 h-16 w-2/5 shrink-0 rounded-xs bg-current opacity-35"></span>
            </span>
        @endforeach
    </div>
</div>
