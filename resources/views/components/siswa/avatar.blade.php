@props([
    'name' => '',
    'photo' => null,
    'size' => 'size-16',
    'text' => 'text-lg',
    'rounded' => 'rounded-2xl',
])

@php
    $initials = \Illuminate\Support\Str::of((string) $name)
        ->squish()
        ->explode(' ')
        ->map(fn (string $part): string => preg_replace('/[^\pL\pN]/u', '', \Illuminate\Support\Str::substr($part, 0, 1)) ?? '')
        ->filter()
        ->take(2)
        ->map(fn (string $letter): string => \Illuminate\Support\Str::upper($letter))
        ->implode('');

    $initials = $initials === '' ? '?' : $initials;
@endphp

{{-- The monogram sits underneath the photo: if the image cannot load, it removes
     itself and the initials are revealed. No JavaScript state required. --}}
<div {{ $attributes->merge(['class' => "relative grid shrink-0 place-items-center overflow-hidden border border-line bg-brand-100/70 {$rounded} {$size}"]) }}>
    <span aria-hidden="true" class="{{ $text }} font-semibold tracking-wide text-brand-700">{{ $initials }}</span>

    @if ($photo)
        <img src="{{ $photo }}"
             alt="Foto {{ $name }}"
             loading="lazy"
             decoding="async"
             referrerpolicy="no-referrer"
             class="absolute inset-0 size-full object-cover"
             onerror="this.remove()">
    @endif
</div>
