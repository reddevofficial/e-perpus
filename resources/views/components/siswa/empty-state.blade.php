@props([
    'title' => null,
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

{{-- Empty state shared by every student page: what is missing and how to fill it. --}}
<section {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-2xl border border-line bg-white px-6 py-12 text-center']) }}>
    {{-- Three books and the gap where one is missing --}}
    <div class="mb-5" aria-hidden="true">
        <div class="flex items-end justify-center gap-1 px-4">
            <span class="h-16 w-5 rounded-t-sm bg-spine-maroon"></span>
            <span class="h-14 w-7 rounded-t-sm bg-spine-mustard"></span>
            <span class="h-16 w-6 rounded-t-sm border-2 border-b-0 border-dashed border-muted/50"></span>
            <span class="h-15 w-5 origin-bottom-left translate-x-2 -rotate-12 rounded-t-sm bg-spine-forest"></span>
        </div>
        <div class="h-2 w-36 rounded-sm bg-shelf"></div>
    </div>

    @if ($title)
        <p class="text-lg font-semibold">{{ $title }}</p>
    @endif

    @if ($description)
        <p class="mt-1 max-w-md text-muted">{{ $description }}</p>
    @endif

    {{ $slot }}

    @if ($actionLabel && $actionHref)
        <x-siswa.button :href="$actionHref" class="mt-5">{{ $actionLabel }}</x-siswa.button>
    @endif
</section>
