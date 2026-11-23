<div>
    <x-siswa.page-header
        icon="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z"
        :title="__('siswa.bookmarks.title')"
        :subtitle="__('siswa.bookmarks.subtitle')">
        <span class="rounded-full border border-line bg-white px-3 py-1.5 text-sm font-medium text-muted">
            {{ __('siswa.bookmarks.count', ['count' => $books->count()]) }}
        </span>
    </x-siswa.page-header>

    @if ($books->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            icon="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z"
            :title="__('siswa.bookmarks.empty_title')"
            :description="__('siswa.bookmarks.empty_desc')"
            :action-label="__('siswa.nav.books')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($books as $book)
                <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                   :meta="$book->available_copies_count > 0 ? $book->available_copies_count.' '.__('siswa.common.available') : __('siswa.common.out_of_stock')" />
            @endforeach
        </div>
    @endif
</div>
