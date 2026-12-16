@props(['book' => null, 'eager' => false])

@php
    // The parent query counts available copies (`withCount`), so this never
    // triggers a query per card. The fallback keeps the component usable on its
    // own, e.g. from a page that did not pre-count.
    $available = $book?->available_copies ?? ($book ? $book->copies()->available()->count() : 0);
@endphp

<a href="{{ $book ? route('siswa.books.show', $book) : '#' }}" wire:navigate @if (! $book) aria-disabled="true" @endif
   {{ $attributes->merge(['class' => 'group flex flex-col rounded-2xl border border-line bg-white p-3 transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_18px_36px_-24px_rgba(15,118,110,0.35)]']) }}>
    <x-siswa.cover :book="$book" :eager="$eager" class="aspect-[3/4] w-full rounded-xl" />

    <p class="mt-2.5 line-clamp-2 text-sm leading-snug font-medium transition group-hover:text-brand-700">
        {{ $book?->title ?? __('siswa.common.title_unknown') }}
    </p>
    <p class="mt-1 truncate text-xs text-muted">
        {{ $book?->author?->name ?? __('siswa.common.author_unknown') }}
    </p>

    @if ($book)
        <p class="mt-2 inline-flex items-center gap-1 text-xs font-medium {{ $available > 0 ? 'text-brand-700' : 'text-muted' }}">
            <span class="size-1.5 rounded-full bg-current"></span>
            {{ $available > 0 ? __('siswa.common.available') : __('siswa.common.out_of_stock') }}
        </p>
    @endif
</a>
