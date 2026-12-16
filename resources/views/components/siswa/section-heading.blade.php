@props([
    'title' => null,
    'href' => null,
    'linkLabel' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'mb-4 flex items-end justify-between gap-4']) }}>
    <div>
        <h2 class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-0.5 text-[15px] text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($href)
        <a href="{{ $href }}" wire:navigate
           class="shrink-0 rounded text-[15px] font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            {{ $linkLabel ?? __('siswa.common.see_all') }}
        </a>
    @endif
</div>
