@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
])

{{-- Page heading for every student screen: icon tile + title, with room for chips/actions on the right. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-start justify-between gap-4']) }}>
    <div class="flex min-w-0 items-start gap-3.5">
        @if ($icon)
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-100 to-brand-50 text-brand-700 ring-1 ring-brand-200/70">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </span>
        @endif

        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-[26px]">{{ $title }}</h1>

            @if ($subtitle)
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if (! $slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
