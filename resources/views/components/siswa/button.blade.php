@props([
    'href' => null,
    'variant' => 'primary',
    'navigate' => true,
])

@php
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-[15px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 '.match ($variant) {
        'secondary' => 'border border-muted bg-white text-brand-900 hover:border-brand-700 hover:bg-brand-50 focus-visible:outline-brand-700',
        'inverse' => 'bg-white text-brand-900 hover:bg-brand-100 focus-visible:outline-white',
        'inverse-outline' => 'border border-white/50 text-white hover:border-white hover:bg-white/10 focus-visible:outline-white',
        default => 'bg-brand-700 text-white hover:bg-brand-900 focus-visible:outline-brand-700',
    };
@endphp

{{-- The one button shape of the student area. Renders a link when `href` is given. --}}
@if ($href)
    <a href="{{ $href }}" @if ($navigate) wire:navigate @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
