<div>
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-muted" aria-label="Breadcrumb">
        <a href="{{ route('siswa.books') }}" wire:navigate class="transition hover:text-brand-700">{{ __('siswa.nav.books') }}</a>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-3.5 shrink-0 text-line" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
        </svg>
        <span class="truncate font-medium text-ink">{{ $book->title }}</span>
    </nav>

    {{-- Hero: cover + identity --}}
    <section class="mt-4 overflow-hidden rounded-3xl border border-line bg-white shadow-[0_28px_56px_-48px_rgba(15,42,40,0.6)]">
        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[210px_minmax(0,1fr)] lg:gap-8">
            <div class="mx-auto w-40 sm:w-48 lg:mx-0 lg:w-full">
                <div class="relative">
                    <div class="absolute inset-0 translate-x-2.5 translate-y-2.5 rounded-2xl bg-brand-100/80"></div>
                    <x-siswa.cover :book="$book" eager
                                   class="relative aspect-[3/4] w-full rounded-2xl shadow-[0_28px_44px_-28px_rgba(19,78,74,0.55)]" />
                </div>
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-semibold',
                        'bg-brand-50 text-brand-700' => $available > 0,
                        'bg-canvas text-muted' => $available === 0,
                    ])>
                        <span class="size-1.5 rounded-full bg-current"></span>
                        {{ $available > 0 ? __('siswa.book.on_shelf') : __('siswa.book.out_now') }}
                    </span>

                    @if ($isBorrowedByMe)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-700 px-3 py-1 text-[11px] font-semibold text-white">
                            {{ __('siswa.book.borrowed_by_me') }}
                        </span>
                    @endif

                    @if ($book->category)
                        <span class="rounded-full bg-brand-100/70 px-3 py-1 text-[11px] font-medium text-brand-700">{{ $book->category->name }}</span>
                    @endif
                </div>

                <h1 class="mt-3 text-2xl leading-tight font-semibold tracking-tight sm:text-3xl">{{ $book->title }}</h1>

                <p class="mt-1.5 text-sm text-muted">
                    {{ __('siswa.book.by', ['author' => $book->author?->name ?? __('siswa.common.author_unknown')]) }}
                    @if ($book->publisher)
                        · {{ $book->publisher->name }}
                    @endif
                </p>

                {{-- Key facts --}}
                <dl class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    <div class="rounded-2xl border border-line bg-canvas/60 px-3.5 py-3">
                        <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.book.availability') }}</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-ink">
                            {{ __('siswa.book.copies_count', ['available' => $available, 'total' => $total]) }}
                        </dd>
                    </div>

                    <div class="rounded-2xl border border-line bg-canvas/60 px-3.5 py-3">
                        <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.book.borrowed_label') }}</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $loanItemsCount }}{{ __('siswa.common.borrowed_times') }}</dd>
                    </div>

                    @if ($book->page_count)
                        <div class="rounded-2xl border border-line bg-canvas/60 px-3.5 py-3">
                            <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.book.pages_label') }}</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $book->page_count }} {{ __('siswa.common.pages') }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($available === 0)
                    <p class="mt-3 rounded-xl bg-canvas px-3 py-2 text-xs font-medium text-muted">
                        {{ __('siswa.book.all_borrowed') }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-5">
            {{-- Description --}}
            @if ($book->description)
                <section class="rounded-2xl border border-line bg-white p-5">
                    <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wide text-muted uppercase">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4 text-brand-700" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 015.5 4H11v16H5.5A1.5 1.5 0 014 18.5v-13zM20 5.5A1.5 1.5 0 0018.5 4H13v16h5.5A1.5 1.5 0 0020 18.5v-13z" />
                        </svg>
                        {{ __('siswa.book.description') }}
                    </h2>
                    <p class="mt-2.5 text-sm leading-7 whitespace-pre-line text-ink/90">{{ $book->description }}</p>
                </section>
            @endif

            {{-- Specification --}}
            <section class="rounded-2xl border border-line bg-white p-5">
                <div>
                    <h2 class="text-sm font-semibold tracking-wide text-muted uppercase">{{ __('siswa.book.specs') }}</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ __('siswa.book.specs_hint') }}</p>
                </div>

                <dl class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    @foreach ([
                        ['label' => __('siswa.book.publisher_label'), 'value' => $book->publisher?->name, 'mono' => false],
                        ['label' => __('siswa.book.year_label'), 'value' => $book->publication_year, 'mono' => false],
                        ['label' => __('siswa.book.pages_label'), 'value' => $book->page_count ? $book->page_count.' '.__('siswa.common.pages') : null, 'mono' => false],
                        ['label' => __('siswa.book.isbn_label'), 'value' => $book->isbn, 'mono' => true],
                        ['label' => __('siswa.book.category_label'), 'value' => $book->category?->name, 'mono' => false],
                        ['label' => __('siswa.book.borrowed_label'), 'value' => $loanItemsCount.'×', 'mono' => false],
                    ] as $row)
                        <div class="flex items-baseline justify-between gap-4 border-b border-line/70 pb-2 last:border-0 sm:last:border-b">
                            <dt class="text-xs text-muted">{{ $row['label'] }}</dt>
                            <dd @class([
                                'min-w-0 truncate text-right text-sm font-medium text-ink',
                                'font-mono text-[13px]' => $row['mono'],
                                'text-muted' => blank($row['value']),
                            ])>
                                {{ $row['value'] ?: __('siswa.book.empty_value') }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        {{-- Action column --}}
        <aside class="space-y-4 lg:sticky lg:top-24">
            <section class="rounded-2xl border border-line bg-white p-4">
                <h2 class="text-sm font-semibold">{{ __('siswa.book.availability') }}</h2>

                <p @class([
                    'mt-2 rounded-xl px-3 py-2.5 text-sm',
                    'bg-brand-50 text-brand-700' => $available > 0,
                    'bg-canvas text-muted' => $available === 0,
                ])>
                    @if ($available > 0)
                        <span class="font-semibold">{{ __('siswa.book.available_count', ['available' => $available, 'total' => $total]) }}</span>
                    @else
                        <span class="font-semibold">{{ __('siswa.book.all_borrowed') }}</span>
                    @endif
                </p>

                <button type="button" wire:click="toggleBookmark({{ $book->getKey() }})"
                        aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                        @class([
                            'mt-3 flex w-full items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold transition',
                            'bg-brand-700 text-white hover:bg-brand-900' => ! $bookmarked,
                            'border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100' => $bookmarked,
                        ])>
                    <svg viewBox="0 0 24 24" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                    </svg>
                    {{ $bookmarked ? __('siswa.book.bookmark_remove') : __('siswa.book.bookmark_add') }}
                </button>

                <p class="mt-3 text-xs leading-relaxed text-muted">{{ __('siswa.book.borrow_note') }}</p>
            </section>

            {{-- Reading progress --}}
            <section class="rounded-2xl border border-line bg-white p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold">{{ __('siswa.book.reading_progress') }}</h2>
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">{{ $readingProgress }}%</span>
                </div>

                <input type="range" min="0" max="100" step="5" wire:model.live="readingProgress"
                       class="mt-3 h-1.5 w-full cursor-pointer appearance-none rounded-full accent-brand-700"
                       style="background-image: linear-gradient(to right, var(--color-brand-500) {{ $readingProgress }}%, var(--color-brand-100) {{ $readingProgress }}%)"
                       aria-label="{{ __('siswa.book.reading_progress') }}">

                <div class="mt-1 flex items-center justify-between text-[10px] font-medium text-muted">
                    <span>0%</span>
                    <span>100%</span>
                </div>

                <p class="mt-2 text-xs leading-relaxed text-muted">{{ __('siswa.book.progress_hint') }}</p>

                <button type="button" wire:click="saveProgress"
                        class="mt-3 w-full rounded-full border border-line px-4 py-2 text-xs font-semibold text-brand-700 transition hover:border-brand-500 hover:bg-brand-50"
                        wire:loading.attr="disabled" wire:target="saveProgress">
                    {{ __('siswa.common.save') }}
                </button>
            </section>

            <section class="rounded-2xl bg-brand-100/60 p-4">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-brand-700">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-3.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="8.5" />
                        <path stroke-linecap="round" d="M12 8v4.2M12 15.8h.01" />
                    </svg>
                    {{ __('siswa.book.help') }}
                </p>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('siswa.book.help_text') }}</p>
                <a href="{{ route('siswa.profile') }}" wire:navigate
                   class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-brand-700 transition hover:text-brand-900">
                    {{ __('siswa.book.student_card') }}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-3.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
                    </svg>
                </a>
            </section>
        </aside>
    </div>

    {{-- Related titles --}}
    @if ($related->isNotEmpty())
        <section class="mt-8">
            <x-siswa.section-heading :title="__('siswa.book.related')" :subtitle="__('siswa.book.related_hint')" />

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-siswa.book-tile :book="$item" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Related recommendations (bottom of the page) --}}
    @if ($recommended->isNotEmpty())
        <section class="mt-8">
            <x-siswa.section-heading :title="__('siswa.book.recommended')" :subtitle="__('siswa.book.recommended_hint')" />

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($recommended as $item)
                    <x-siswa.book-tile :book="$item" />
                @endforeach
            </div>
        </section>
    @endif
</div>
