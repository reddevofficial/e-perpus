@props(['book'])

@php
    // Thicker for longer books; the height only varies so the row reads as a shelf.
    $width = 2.5 + min(1.25, ($book->page_count ?? 200) / 480);
    $height = 9 + ($book->getKey() * 7 % 5) * 0.5;
@endphp

{{-- One book on a shelf. The link stays put and only the spine inside moves, so hovering never flickers. --}}
<a href="{{ route('siswa.books.show', $book) }}" wire:navigate title="{{ $book->title }}"
   {{ $attributes->merge(['class' => 'group/spine block shrink-0 rounded-t-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700']) }}
   style="width: {{ $width }}rem; height: {{ $height }}rem">
    <span class="flex size-full flex-col items-center gap-2 rounded-t-sm py-2.5 transition-transform duration-200 ease-out motion-safe:group-hover/spine:-translate-y-2.5 motion-safe:group-focus-visible/spine:-translate-y-2.5 {{ \App\Support\Student\SpinePalette::for($book->getKey()) }}">
        <span class="h-1 w-full shrink-0 border-y border-current opacity-50" aria-hidden="true"></span>
        <span class="min-h-0 flex-1 overflow-hidden text-sm font-semibold text-ellipsis whitespace-nowrap [writing-mode:vertical-rl]">{{ $book->title }}</span>
        <span class="h-1 w-full shrink-0 border-y border-current opacity-50" aria-hidden="true"></span>
    </span>
</a>
