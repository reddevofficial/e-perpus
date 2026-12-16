@props(['book' => null, 'eager' => false])

@php
    $cover = $book?->cover_image;
    $url = $cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($cover) : null;
    $title = $book?->title ?? 'Buku';
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden bg-line']) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ __('siswa.card.cover', ['title' => $title]) }}"
             loading="{{ $eager ? 'eager' : 'lazy' }}"
             decoding="async"
             fetchpriority="{{ $eager ? 'high' : 'auto' }}"
             class="h-full w-full object-cover">
    @else
        {{-- No cover uploaded: print the title, sized to the width of the cover --}}
        <div class="@container flex h-full w-full flex-col p-[10%] {{ \App\Support\Student\SpinePalette::for($book?->getKey()) }}">
            <span class="mb-[10%] h-1.5 w-full shrink-0 border-y border-current opacity-50" aria-hidden="true"></span>
            <p class="line-clamp-6 text-[length:max(0.625rem,11cqw)] leading-tight font-semibold break-words">{{ $title }}</p>
        </div>
    @endif
</div>
