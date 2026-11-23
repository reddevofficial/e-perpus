@props([
    'icon' => null,
    'title' => null,
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

{{-- Friendly, illustrated empty state shared by every student page. --}}
<section {{ $attributes->merge(['class' => 'rounded-3xl border border-line bg-white px-6 py-12 text-center sm:px-10']) }}>
    <div class="flex flex-col items-center">
        @if ($icon)
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </span>
        @endif

        @if ($title)
            <p class="mt-4 text-base font-semibold text-ink">{{ $title }}</p>
        @endif

        @if ($description)
            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-muted">{{ $description }}</p>
        @endif

        {{ $slot }}

        @if ($actionLabel && $actionHref)
            <a href="{{ $actionHref }}" wire:navigate
               class="mt-5 inline-flex items-center gap-2 rounded-full bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900">
                {{ $actionLabel }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0l-6-6m6 6l-6 6" />
                </svg>
            </a>
        @endif
    </div>
</section>
