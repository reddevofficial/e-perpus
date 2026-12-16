@props([
    'book' => null,
    'href' => null,
    'bookmarkable' => true,
    'bookmarked' => false,
    'bookmarkAction' => 'toggleBookmark',
    'meta' => null,
    'eager' => false,
])

@php
    $title = $book?->title ?? __('siswa.common.title_unknown');
    $href = $href ?? ($book ? route('siswa.books.show', $book) : null);
@endphp

{{-- The cover is the card: no box around it. --}}
<article {{ $attributes->merge(['class' => 'group flex min-w-0 flex-col']) }}>
    <div class="relative">
        {{-- Same target as the title below, so it stays out of the tab order --}}
        <a @if ($href) href="{{ $href }}" wire:navigate @endif tabindex="-1" aria-hidden="true" class="block rounded-lg">
            <x-siswa.cover :book="$book" :eager="$eager" class="aspect-[3/4] w-full rounded-lg transition-transform duration-200 ease-out motion-safe:group-hover:-translate-y-1" />
        </a>

        @if ($book && $bookmarkable)
            <button type="button"
                    wire:click="{{ $bookmarkAction }}({{ $book->getKey() }})"
                    wire:loading.attr="disabled"
                    title="{{ $bookmarked ? __('siswa.card.bookmark_remove') : __('siswa.card.bookmark_add') }}"
                    aria-label="{{ $bookmarked ? __('siswa.card.bookmark_remove') : __('siswa.card.bookmark_add') }}: {{ $title }}"
                    aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                    @class([
                        'absolute top-1.5 right-1.5 grid size-11 place-items-center rounded-xl border border-line bg-white transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 motion-safe:active:scale-90',
                        'text-spine-coral' => $bookmarked,
                        'text-ink/75' => ! $bookmarked,
                    ])>
                <svg viewBox="0 0 24 24" class="size-5" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                </svg>
            </button>
        @endif
    </div>

    <a @if ($href) href="{{ $href }}" wire:navigate @endif
       class="mt-3 line-clamp-2 rounded leading-snug font-semibold underline-offset-4 group-hover:text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
        {{ $title }}
    </a>
    <p class="mt-0.5 truncate text-sm text-muted">{{ $book?->author?->name ?? __('siswa.common.author_unknown') }}</p>

    <p class="mt-1 text-sm text-muted">
        @if ($meta)
            <span class="font-medium text-ink">{{ $meta }}</span> ·
        @endif
        {{ $book?->category?->name ?? __('siswa.common.general') }}
    </p>
</article>
