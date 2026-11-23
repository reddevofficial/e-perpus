@props(['book' => null, 'eager' => false])

@php
    $cover = $book?->cover_image;
    $url = $cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($cover) : null;
    $title = $book?->title ?? 'Buku';
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl bg-brand-50']) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ __('siswa.card.cover', ['title' => $title]) }}"
             loading="{{ $eager ? 'eager' : 'lazy' }}"
             decoding="async"
             fetchpriority="{{ $eager ? 'high' : 'auto' }}"
             class="h-full w-full object-cover">
    @else
        <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-brand-700 to-brand-900 p-2.5 text-left text-white">
            <span class="text-[9px] font-semibold tracking-widest uppercase opacity-70">E-Perpus</span>
            <span class="line-clamp-4 text-[10px] leading-tight font-semibold">{{ $title }}</span>
        </div>
    @endif
</div>
