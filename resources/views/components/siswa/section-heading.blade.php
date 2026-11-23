@props([
    'title' => null,
    'href' => null,
    'linkLabel' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'mb-4 flex items-end justify-between gap-3']) }}>
    <div>
        <h2 class="text-lg font-semibold tracking-tight text-ink">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-0.5 text-sm text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($href)
        <a href="{{ $href }}" wire:navigate class="shrink-0 text-sm font-medium text-brand-700 transition hover:text-brand-900">
            {{ $linkLabel ?? __('siswa.common.see_all') }}
        </a>
    @endif
</div>
