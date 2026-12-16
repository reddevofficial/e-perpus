<div>
    <x-siswa.page-header surface="bg-blush" :title="__('siswa.bookmarks.title')" :subtitle="__('siswa.bookmarks.subtitle')">
        @if ($books->isNotEmpty())
            {{ __('siswa.bookmarks.count', ['count' => $books->count()]) }}
        @endif
    </x-siswa.page-header>

    @if ($books->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.bookmarks.empty_title')"
            :description="__('siswa.bookmarks.empty_desc')"
            :action-label="__('siswa.nav.books')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
            @foreach ($books as $book)
                <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                   :meta="$book->available_copies_count > 0 ? $book->available_copies_count.' '.__('siswa.common.available') : __('siswa.common.out_of_stock')" />
            @endforeach
        </div>
    @endif
</div>
