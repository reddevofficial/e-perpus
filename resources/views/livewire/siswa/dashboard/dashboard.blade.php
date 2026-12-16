<div>
    @php
        $overdueCount = $borrowedItems->filter(fn ($item) => $item->loan->isOverdue())->count();
        $next = $borrowedItems->first();
        $nextDays = $next?->loan->due_date ? (int) today()->diffInDays($next->loan->due_date, false) : null;
        $nextTitle = $next?->bookCopy?->book?->title ?? __('siswa.common.title_unknown');
        $status = match (true) {
            $overdueCount > 0 => __('siswa.dashboard.status_overdue', ['count' => $overdueCount]),
            $next === null || $nextDays === null => __('siswa.dashboard.status_none'),
            $nextDays === 0 => __('siswa.dashboard.status_today', ['title' => $nextTitle]),
            default => __('siswa.dashboard.status_due', ['title' => $nextTitle, 'days' => $nextDays]),
        };
    @endphp

    <div class="flex flex-col gap-12">
        {{-- Greeting and what needs attention now --}}
        <section class="overflow-hidden rounded-2xl bg-brand-900 text-white md:grid md:grid-cols-2 md:items-center xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            {{-- The picture is the taller half on wide screens; lamps and books take up the height the text leaves --}}
            <div class="flex min-w-0 flex-col md:self-stretch">
                <x-siswa.hero-lamps class="max-md:hidden" />

                <div class="px-5 py-6 sm:px-8">
                    <h1 class="text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">{{ $greeting }}, {{ $firstName }}</h1>
                    <p class="mt-2 text-lg leading-snug text-brand-100">{{ $status }}</p>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <x-siswa.button variant="inverse" :href="route('siswa.books')">{{ __('siswa.nav.books') }}</x-siswa.button>
                        <x-siswa.button variant="inverse-outline" :href="route('siswa.loans')">{{ __('siswa.nav.loans') }}</x-siswa.button>
                    </div>

                    <x-siswa.stats inverse class="mt-8" :items="[
                        ['label' => __('siswa.dashboard.stat_reading'), 'value' => $stats['reading']],
                        ['label' => __('siswa.dashboard.fact_finished'), 'value' => $stats['books_read']],
                        ['label' => __('siswa.dashboard.fact_saved'), 'value' => $stats['saved']],
                    ]" />
                </div>

                <x-siswa.hero-books class="max-md:hidden grow-[1.5]" />
            </div>

            {{-- A house of books beside a river, for Banjarmasin. The file animates itself in and respects reduced motion --}}
            <img src="{{ asset('images/book-house.svg') }}?v={{ filemtime(public_path('images/book-house.svg')) }}" width="779" height="575" alt="" decoding="async"
                 class="mx-auto h-auto w-full max-w-xl px-3 pb-5 md:max-w-none md:py-4 md:pr-4 md:pl-0">
        </section>

        <div @class(['grid items-start gap-x-10 gap-y-12', 'xl:grid-cols-[minmax(0,1fr)_20rem]' => $popular->isNotEmpty()])>
            <div class="flex min-w-0 flex-col gap-12">
                @if ($borrowedItems->isNotEmpty())
                    <section>
                        <x-siswa.section-heading :title="__('siswa.dashboard.borrowed')" :href="route('siswa.loans')" />

                        <ul role="list" class="divide-y divide-line rounded-2xl border border-line bg-white px-4 sm:px-5">
                            @foreach ($borrowedItems as $item)
                                @php
                                    $borrowedBook = $item->bookCopy?->book;
                                    $late = $item->loan->isOverdue();
                                    $left = $item->loan->due_date ? (int) today()->diffInDays($item->loan->due_date, false) : null;
                                @endphp
                                <li class="flex items-center gap-4 py-4">
                                    <x-siswa.cover :book="$borrowedBook" class="aspect-[3/4] w-14 shrink-0 rounded-md" />
                                    <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-6 gap-y-1">
                                        <div class="min-w-0">
                                            <p class="line-clamp-2 font-semibold">{{ $borrowedBook?->title ?? __('siswa.common.title_unknown') }}</p>
                                            <p class="text-sm text-muted">{{ __('siswa.loans.due_on', ['date' => $item->loan->due_date?->translatedFormat('d F Y') ?? '—']) }}</p>
                                        </div>
                                        @if ($late)
                                            <p class="font-semibold text-rose-700">{{ __('siswa.loans.late_days', ['count' => $item->loan->daysOverdue()]) }}</p>
                                        @elseif (! is_null($left))
                                            <p @class(['font-medium first-letter:uppercase', 'text-amber-700' => $left <= 3, 'text-muted' => $left > 3])>
                                                {{ $left === 0 ? __('siswa.loans.due_today') : __('siswa.loans.days_left', ['count' => $left]) }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @else
                    <section>
                        <x-siswa.section-heading :title="__('siswa.dashboard.how_to')" />

                        {{-- A real sequence, so the steps are numbered --}}
                        <ol class="grid gap-3 md:grid-cols-3">
                            @foreach ([
                                'find' => ['bg-spine-mint', 'M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z'],
                                'desk' => ['bg-spine-mustard', 'M3 7.5A1.5 1.5 0 014.5 6h15A1.5 1.5 0 0121 7.5v9a1.5 1.5 0 01-1.5 1.5h-15A1.5 1.5 0 013 16.5v-9zM6.5 14.5c.3-1.4 1.200-2 2.250-2s1.950.6 2.250 2M8.750 10.500a1.250 1.250 0 100-2.500 1.250 1.250 0 000 2.500zM14 10h4M14 13.500h3'],
                                'return' => ['bg-blush', 'M9 14l-4-4 4-4M5 10h9a5 5 0 015 5v3'],
                            ] as $step => [$surface, $icon])
                                <li class="flex flex-col rounded-2xl p-5 {{ $surface }}">
                                    <div class="flex items-start justify-between">
                                        <span class="text-4xl leading-none font-semibold tabular-nums">{{ $loop->iteration }}</span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-9" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                                        </svg>
                                    </div>
                                    <p class="mt-6 text-lg leading-snug font-semibold text-balance">{{ __('siswa.dashboard.step_'.$step) }}</p>
                                    <p class="mt-1 text-[15px]">{{ __('siswa.dashboard.step_'.$step.'_desc', ['limit' => $loanLimit]) }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </div>

            {{-- Popular: a ranking, so the order is numbered --}}
            @if ($popular->isNotEmpty())
                <section>
                    <x-siswa.section-heading :title="__('siswa.dashboard.popular')" :subtitle="__('siswa.dashboard.popular_sub')" />

                    <ol class="divide-y divide-line border-y border-line">
                        @foreach ($popular as $book)
                            <li>
                                <a href="{{ route('siswa.books.show', $book) }}" wire:navigate
                                   class="group flex items-center gap-3 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                    <span class="w-5 shrink-0 text-center font-semibold text-muted tabular-nums">{{ $loop->iteration }}</span>
                                    <x-siswa.cover :book="$book" class="aspect-[3/4] w-12 shrink-0 rounded-md" />
                                    <span class="min-w-0 flex-1">
                                        <span class="line-clamp-2 leading-snug font-semibold underline-offset-4 group-hover:text-brand-700 group-hover:underline">{{ $book->title }}</span>
                                        <span class="mt-0.5 block text-sm text-muted tabular-nums">{{ $book->loan_items_count }}{{ __('siswa.common.borrowed_times') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        @if ($textbooks->isNotEmpty())
            @php
                $textbooksHeld = $textbooks->where('status', 'held')->count();
                $textbooksMissing = $textbooks->where('status', 'missing')->count();
            @endphp
            <section>
                <x-siswa.section-heading :title="__('siswa.dashboard.textbooks')" :href="route('siswa.textbooks')" />

                {{-- One place per textbook: a spine once the student has it, a gap until then --}}
                <div class="flex flex-col gap-6 rounded-2xl border border-line bg-white p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6">
                    <div class="min-w-0">
                        <p class="text-lg leading-snug font-semibold">{{ __('siswa.textbooks.held_of', ['count' => $textbooksHeld, 'total' => $textbooks->count()]) }}</p>
                        @if ($textbooksMissing > 0)
                            <p class="mt-0.5 text-muted">{{ __('siswa.dashboard.textbooks_missing', ['count' => $textbooksMissing]) }}</p>
                        @elseif ($textbooksHeld === $textbooks->count())
                            <p class="mt-0.5 text-muted">{{ __('siswa.dashboard.textbooks_complete') }}</p>
                        @endif
                    </div>

                    <div class="max-w-full min-w-0 shrink-0" aria-hidden="true">
                        <div class="flex h-16 items-end gap-1 overflow-hidden px-3">
                            @foreach ($textbooks->take(16) as $textbook)
                                <span @class([
                                    'w-5 shrink rounded-t-sm',
                                    ['h-16', 'h-14', 'h-15'][$loop->index % 3],
                                    \App\Support\Student\SpinePalette::for($textbook['book']->getKey()) => $textbook['status'] === 'held',
                                    'border-2 border-b-0 border-dashed border-muted/50' => $textbook['status'] !== 'held',
                                ])></span>
                            @endforeach
                        </div>
                        <div class="h-2 rounded-sm bg-shelf"></div>
                    </div>
                </div>
            </section>
        @endif

        <section>
            <x-siswa.section-heading :title="__('siswa.dashboard.shelf')"
                                     :subtitle="$finishedBooks->isNotEmpty() ? __('siswa.dashboard.shelf_sub') : null"
                                     :href="$finishedBooks->isNotEmpty() ? route('siswa.history') : null" />
            <x-siswa.shelf :books="$finishedBooks" />
        </section>

        {{-- Featured --}}
        @if ($featured)
            @php
                $featuredSaved = $bookmarked->contains($featured->getKey());
                $featuredFacts = array_filter([
                    $featured->category?->name,
                    $featured->publication_year,
                    $featured->copies()->available()->count().' '.__('siswa.dashboard.copies_available'),
                ]);
            @endphp
            <section>
                <x-siswa.section-heading :title="__('siswa.dashboard.featured_badge')" />

                <div class="flex flex-col gap-6 rounded-2xl bg-spine-mustard p-5 sm:flex-row sm:items-center sm:gap-8 sm:p-8">
                    <x-siswa.cover :book="$featured" class="aspect-[3/4] w-32 shrink-0 rounded-lg sm:w-44" />

                    <div class="min-w-0 flex-1">
                        <h3 class="line-clamp-3 text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">{{ $featured->title }}</h3>
                        <p class="mt-1.5 font-medium">{{ $featured->author?->name ?? __('siswa.common.author_unknown') }}</p>

                        @if ($featured->description)
                            <p class="mt-4 line-clamp-3 max-w-[65ch] leading-relaxed">{{ $featured->description }}</p>
                        @endif

                        <p class="mt-4 text-sm font-medium">{{ implode(' · ', $featuredFacts) }}</p>

                        <div class="mt-5 flex flex-wrap gap-3">
                            <x-siswa.button :href="route('siswa.books.show', $featured)">{{ __('siswa.dashboard.view_borrow') }}</x-siswa.button>

                            <x-siswa.button variant="secondary" wire:click="toggleBookmark({{ $featured->getKey() }})" aria-pressed="{{ $featuredSaved ? 'true' : 'false' }}">
                                <svg viewBox="0 0 24 24" fill="{{ $featuredSaved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                                </svg>
                                {{ $featuredSaved ? __('siswa.common.saved') : __('siswa.common.save') }}
                            </x-siswa.button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Recommended --}}
        <section>
            <x-siswa.section-heading :title="__('siswa.dashboard.recommended')" :subtitle="__('siswa.dashboard.recommended_sub')" :href="route('siswa.books')" />

            @if ($recommended->isEmpty())
                <x-siswa.empty-state :title="__('siswa.dashboard.recommended_empty')" :description="__('siswa.dashboard.recommended_empty_desc')" />
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
                    @foreach ($recommended as $book)
                        <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                           :meta="$book->available_copies_count.' '.__('siswa.common.available')" />
                    @endforeach
                </div>
            @endif
        </section>

        @if ($categories->isNotEmpty())
            <section>
                <x-siswa.section-heading :title="__('siswa.dashboard.categories')" />

                <ul role="list" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($categories as $category)
                        <li>
                            {{-- A book lying flat, with its call-number label --}}
                            <a href="{{ route('siswa.books', ['kategori' => $category->getKey()]) }}" wire:navigate
                               class="group/category block rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                <span class="flex min-h-16 items-center gap-3 rounded-md pr-3 pl-5 transition-transform duration-200 ease-out motion-safe:group-hover/category:translate-x-2 {{ \App\Support\Student\SpinePalette::for($category->getKey()) }}">
                                    <span class="h-16 w-1.5 shrink-0 border-x border-current opacity-50" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1 truncate text-lg font-semibold">{{ $category->name }}</span>
                                    <span class="shrink-0 rounded-sm bg-white px-2 py-1 text-sm font-medium text-ink tabular-nums">{{ $category->books_count }} {{ __('siswa.common.books') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($newest->isNotEmpty())
            <section>
                <x-siswa.section-heading :title="__('siswa.dashboard.newest')" :href="route('siswa.books', ['urut' => 'terbaru'])" />

                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
                    @foreach ($newest as $book)
                        <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                           :meta="$book->available_copies_count > 0 ? $book->available_copies_count.' '.__('siswa.common.available') : __('siswa.common.out_of_stock')" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
