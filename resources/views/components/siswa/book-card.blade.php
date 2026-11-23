@props([
    'book' => null,
    'href' => null,
    'bookmarked' => false,
    'bookmarkAction' => 'toggleBookmark',
    'meta' => null,
    'eager' => false,
])

@php
    $cover = $book?->cover_image;
    $url = $cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($cover) : null;
    $title = $book?->title ?? __('siswa.common.title_unknown');
    $href = $href ?? ($book ? route('siswa.books.show', $book) : null);
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col rounded-2xl border border-line bg-white p-3 transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_18px_36px_-24px_rgba(15,118,110,0.35)]']) }}>
    <div class="relative overflow-hidden rounded-xl bg-brand-50">
        <a @if ($href) href="{{ $href }}" wire:navigate @endif class="block aspect-[3/4]">
            <x-siswa.cover :book="$book" :eager="$eager"
                           class="h-full w-full rounded-xl ring-0 transition-transform duration-300 group-hover:scale-[1.03]" />
        </a>

        @if ($book)
            <button type="button"
                    wire:click="{{ $bookmarkAction }}({{ $book->getKey() }})"
                    wire:loading.attr="disabled"
                    title="{{ $bookmarked ? __('siswa.card.bookmark_remove') : __('siswa.card.bookmark_add') }}"
                    aria-label="{{ $bookmarked ? __('siswa.card.bookmark_remove') : __('siswa.card.bookmark_add') }}"
                    aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                    class="absolute top-2 right-2 grid size-8 place-items-center rounded-full bg-white/95 text-muted shadow-sm backdrop-blur transition hover:scale-105 hover:text-brand-700">
                <svg viewBox="0 0 24 24" class="size-4" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z"
                          @class(['text-brand-700' => $bookmarked, 'text-muted' => ! $bookmarked]) />
                </svg>
            </button>
        @endif
    </div>

    <div class="mt-3 flex flex-1 flex-col">
        <a @if ($href) href="{{ $href }}" wire:navigate @endif class="line-clamp-2 text-sm leading-snug font-semibold text-ink transition group-hover:text-brand-700">
            {{ $title }}
        </a>
        <p class="mt-0.5 line-clamp-1 text-xs text-muted">{{ $book?->author?->name ?? __('siswa.common.author_unknown') }}</p>

        <div class="mt-2 flex items-center justify-between gap-2">
            @if ($book?->category)
                <span class="truncate rounded-full bg-brand-100/70 px-2 py-0.5 text-[11px] font-medium text-brand-700">{{ $book->category->name }}</span>
            @else
                <span class="text-[11px] text-muted">{{ __('siswa.common.general') }}</span>
            @endif

            @if ($meta)
                <span class="shrink-0 rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium text-muted">{{ $meta }}</span>
            @endif
        </div>
    </div>
</article>
