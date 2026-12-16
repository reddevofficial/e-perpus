@props([
    'percent' => 0,
    'tone' => 'brand',
])

{{-- Decorative: the number is always printed next to the bar. --}}
<div {{ $attributes->merge(['class' => 'h-1.5 overflow-hidden rounded-full bg-line']) }} aria-hidden="true">
    <div @class([
            'h-full rounded-full',
            'bg-rose-600' => $tone === 'danger',
            'bg-amber-500' => $tone === 'warning',
            'bg-brand-500' => $tone === 'brand',
         ])
         style="width: {{ max(0, min(100, (int) $percent)) }}%"></div>
</div>
