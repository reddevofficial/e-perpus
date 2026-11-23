<div>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-siswa.page-header
            icon="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"
            :title="__('siswa.books.title')"
            :subtitle="__('siswa.books.subtitle')" />

        <div class="relative w-full sm:w-80">
            <span class="pointer-events-none absolute inset-y-0 left-3 my-auto grid place-items-center text-muted">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="size-4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>

            <label for="q" class="sr-only">{{ __('siswa.app.search') }}</label>
            <input id="q" type="search" wire:model.live.debounce.300ms="search"
                   placeholder="{{ __('siswa.books.search_placeholder') }}"
                   class="w-full rounded-full border border-line bg-white py-2.5 pr-10 pl-9 text-sm shadow-sm placeholder:text-muted/80 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none">

            <span wire:loading wire:target="search" class="absolute inset-y-0 right-3 my-auto grid place-items-center">
                <svg class="size-4 animate-spin text-muted" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                </svg>
            </span>

            @if ($search !== '')
                <button type="button" wire:click="clearSearch" wire:loading.remove wire:target="search"
                        class="absolute inset-y-0 right-2 my-auto h-7 rounded-full px-2 text-xs font-medium text-muted transition hover:bg-brand-50 hover:text-brand-700">
                    {{ __('siswa.books.clear') }}
                </button>
            @endif
        </div>
    </div>

    {{-- Filters --}}
    <div class="mt-5 rounded-2xl border border-line bg-white p-3">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="min-w-0 flex-1">
                <p class="px-1 text-[11px] font-semibold tracking-widest text-muted uppercase">{{ __('siswa.books.category') }}</p>
                <div class="mt-1.5 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('siswa.books.category_aria') }}">
                    <button type="button" wire:click="setCategory('')"
                            @class([
                                'shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition',
                                'bg-brand-700 text-white shadow-sm' => $category === '',
                                'border border-line text-muted hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700' => $category !== '',
                            ])
                            @if ($category === '') aria-pressed="true" @endif>
                        {{ __('siswa.books.all_categories') }}
                    </button>

                    @foreach ($categories as $option)
                        <button type="button" wire:click="setCategory('{{ $option->id }}')"
                                wire:key="category-{{ $option->id }}"
                                @class([
                                    'shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition',
                                    'bg-brand-700 text-white shadow-sm' => $category === (string) $option->id,
                                    'border border-line text-muted hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700' => $category !== (string) $option->id,
                                ])
                                @if ($category === (string) $option->id) aria-pressed="true" @endif>
                            {{ $option->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="shrink-0 lg:border-l lg:border-line lg:pl-3">
                <p class="px-1 text-[11px] font-semibold tracking-widest text-muted uppercase">{{ __('siswa.books.sort') }}</p>
                <div class="mt-1.5 flex gap-1 rounded-full bg-canvas p-1" role="group" aria-label="{{ __('siswa.books.sort_aria') }}">
                    @foreach ([
                        '' => ['label' => __('siswa.books.sort_title'), 'hint' => __('siswa.books.sort_title_hint')],
                        'terbaru' => ['label' => __('siswa.books.sort_newest'), 'hint' => __('siswa.books.sort_newest_hint')],
                        'populer' => ['label' => __('siswa.books.sort_popular'), 'hint' => __('siswa.books.sort_popular_hint')],
                    ] as $value => $meta)
                        <button type="button" wire:click="setSort('{{ $value }}')"
                                title="{{ $meta['hint'] }}"
                                @class([
                                    'shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition',
                                    'bg-white text-brand-700 shadow-sm' => $sort === $value,
                                    'text-muted hover:text-brand-700' => $sort !== $value,
                                ])
                                @if ($sort === $value) aria-pressed="true" @endif>
                            {{ $meta['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Result summary --}}
    <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
        <span>
            {{ $books->total() }} {{ __('siswa.common.books') }}
            @if (trim($search) !== '')
                {{ __('siswa.books.summary_for') }} <span class="font-semibold text-ink">“{{ $search }}”</span>
            @endif
            @if ($activeCategory)
                {{ __('siswa.books.summary_in_category') }} <span class="font-semibold text-ink">{{ $activeCategory->name }}</span>
            @endif
            @if ($sort === 'populer')
                {{ __('siswa.books.summary_popular') }}
            @elseif ($sort === 'terbaru')
                {{ __('siswa.books.summary_newest') }}
            @endif
        </span>

        @if ($hasFilters)
            <span aria-hidden="true">·</span>
            <button type="button" wire:click="resetFilters" class="font-medium text-brand-700 hover:underline">
                {{ __('siswa.books.clear_all') }}
            </button>
        @endif
    </div>

    @if ($books->isEmpty())
        <x-siswa.empty-state
            class="mt-5"
            icon="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"
            :title="__('siswa.books.empty')">
            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-muted">
                @if ($hasFilters)
                    {{ __('siswa.books.empty_filtered') }}
                @else
                    {{ __('siswa.books.empty_default') }}
                @endif
            </p>

            @if ($hasFilters)
                <button type="button" wire:click="resetFilters"
                        class="mt-5 inline-flex items-center gap-2 rounded-full bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900">
                    {{ __('siswa.books.clear_filters') }}
                </button>
            @endif
        </x-siswa.empty-state>
    @else
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($books as $book)
                <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                   :meta="$sort === 'populer'
                                       ? $book->loan_items_count.__('siswa.common.borrowed_times')
                                       : ($book->available_copies_count > 0 ? $book->available_copies_count.' '.__('siswa.common.available') : __('siswa.common.out_of_stock'))" />
            @endforeach
        </div>

        <x-siswa.pagination :paginator="$books" :label="__('siswa.common.books')" />
    @endif
</div>
