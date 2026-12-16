<div>
    <nav class="flex items-center gap-1.5 text-[15px] text-muted" aria-label="Breadcrumb">
        <a href="{{ route('siswa.books') }}" wire:navigate class="shrink-0 rounded font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">{{ __('siswa.nav.books') }}</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4 shrink-0" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
        </svg>
        <span class="truncate" aria-current="page">{{ $book->title }}</span>
    </nav>

    {{-- Identity, then the two things a student came for: is it on the shelf, and save it --}}
    <div class="mt-4 overflow-hidden rounded-2xl border border-line bg-white sm:flex">
        {{-- The book on its own colour; the white edge keeps a plain cover apart from it --}}
        <div class="grid shrink-0 place-items-center p-8 sm:px-10 lg:px-14 {{ \App\Support\Student\SpinePalette::for($book->getKey()) }}">
            <x-siswa.cover :book="$book" eager class="aspect-[3/4] w-40 rounded-lg border-4 border-white sm:w-44 lg:w-56" />
        </div>

        <div class="min-w-0 flex-1 p-5 sm:p-8">
            <h1 class="text-3xl leading-tight font-semibold tracking-tight text-balance lg:text-4xl">{{ $book->title }}</h1>

            <p class="mt-2 text-muted">
                {{ __('siswa.book.by', ['author' => $book->author?->name ?? __('siswa.common.author_unknown')]) }}
                @if ($book->publisher)
                    · {{ $book->publisher->name }}
                @endif
            </p>

            <section class="mt-6 max-w-xl border-t border-line pt-5">
                <h2 class="text-sm text-muted">{{ __('siswa.book.availability') }}</h2>

                @if ($available > 0)
                    <p class="mt-0.5 text-lg font-semibold text-brand-700">{{ __('siswa.book.on_shelf') }}</p>
                    <p>{{ __('siswa.book.available_count', ['available' => $available, 'total' => $total]) }}</p>
                @else
                    <p class="mt-0.5 text-lg font-semibold">{{ __('siswa.book.out_now') }}</p>
                    <p>{{ __('siswa.book.all_borrowed') }}</p>
                @endif

                @if ($book->is_textbook)
                    <p class="mt-2">{{ __('siswa.book.textbook', ['classes' => filled($book->textbook_classes) ? implode(', ', $book->textbook_classes) : __('siswa.book.textbook_every_class')]) }}</p>
                @endif

                @if ($isBorrowedByMe)
                    <p class="mt-2 font-semibold text-brand-700">{{ __('siswa.book.borrowed_by_me') }}</p>
                @endif

                <x-siswa.button class="mt-5" :variant="$bookmarked ? 'secondary' : 'primary'"
                                wire:click="toggleBookmark({{ $book->getKey() }})" aria-pressed="{{ $bookmarked ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                    </svg>
                    {{ $bookmarked ? __('siswa.book.bookmark_remove') : __('siswa.book.bookmark_add') }}
                </x-siswa.button>

                <p class="mt-4 text-[15px] text-muted">{{ __('siswa.book.borrow_note') }}</p>
            </section>
        </div>
    </div>

    <div class="mt-10 flex flex-col gap-10">
        @if ($book->description)
            <section>
                <h2 class="text-xl font-semibold tracking-tight">{{ __('siswa.book.description') }}</h2>
                <p class="mt-3 max-w-[70ch] leading-relaxed whitespace-pre-line">{{ $book->description }}</p>
            </section>
        @endif

        <section>
            <h2 class="text-xl font-semibold tracking-tight">{{ __('siswa.book.specs') }}</h2>

            <dl class="mt-3 max-w-2xl divide-y divide-line border-y border-line">
                @foreach ([
                    ['label' => __('siswa.book.publisher_label'), 'value' => $book->publisher?->name],
                    ['label' => __('siswa.book.year_label'), 'value' => $book->publication_year],
                    ['label' => __('siswa.book.pages_label'), 'value' => $book->page_count ? $book->page_count.' '.__('siswa.common.pages') : null],
                    ['label' => __('siswa.book.isbn_label'), 'value' => $book->isbn],
                    ['label' => __('siswa.book.category_label'), 'value' => $book->category?->name],
                    ['label' => __('siswa.book.borrowed_label'), 'value' => $loanItemsCount.'×'],
                ] as $row)
                    <div class="grid grid-cols-[9rem_minmax(0,1fr)] gap-4 py-2.5">
                        <dt class="text-muted">{{ $row['label'] }}</dt>
                        <dd class="break-words tabular-nums">{{ $row['value'] ?: __('siswa.book.empty_value') }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    {{-- Related titles --}}
    @if ($related->isNotEmpty())
        <section class="mt-12">
            <x-siswa.section-heading :title="__('siswa.book.related')" :subtitle="__('siswa.book.related_hint')" />

            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 sm:gap-y-8 lg:gap-x-6">
                @foreach ($related as $item)
                    <x-siswa.book-tile :book="$item" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Related recommendations (bottom of the page) --}}
    @if ($recommended->isNotEmpty())
        <section class="mt-12">
            <x-siswa.section-heading :title="__('siswa.book.recommended')" :subtitle="__('siswa.book.recommended_hint')" />

            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 sm:gap-y-8 lg:gap-x-6">
                @foreach ($recommended as $item)
                    <x-siswa.book-tile :book="$item" />
                @endforeach
            </div>
        </section>
    @endif
</div>
