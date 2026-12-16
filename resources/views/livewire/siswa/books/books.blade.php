<div>
    <x-siswa.page-header :title="__('siswa.books.title')" :subtitle="__('siswa.books.subtitle')" />

    <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="relative w-full lg:max-w-md">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="pointer-events-none absolute inset-y-0 left-3.5 my-auto size-5 text-muted" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>

            <label for="q" class="sr-only">{{ __('siswa.app.search') }}</label>
            <input id="q" type="search" wire:model.live.debounce.300ms="search" enterkeyhint="search"
                   placeholder="{{ __('siswa.books.search_placeholder') }}"
                   class="block h-12 w-full rounded-xl border border-muted bg-white pr-20 pl-11 text-base transition-colors placeholder:text-muted hover:border-brand-700 focus:border-brand-700 focus:ring-3 focus:ring-brand-100 focus:outline-none [&::-webkit-search-cancel-button]:hidden">

            <span wire:loading wire:target="search" class="absolute inset-y-0 right-4 my-auto h-5">
                <svg class="size-5 animate-spin text-muted" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                </svg>
            </span>

            @if ($search !== '')
                <button type="button" wire:click="clearSearch" wire:loading.remove wire:target="search"
                        class="absolute inset-y-0 right-1 my-auto h-10 rounded-lg px-3 text-sm font-medium text-brand-700 transition-colors hover:bg-brand-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700">
                    {{ __('siswa.books.clear') }}
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span class="text-[15px] text-muted" aria-hidden="true">{{ __('siswa.books.sort') }}</span>
            <div class="isolate flex rounded-xl bg-line/60 p-1" role="group" aria-label="{{ __('siswa.books.sort_aria') }}">
                @foreach ([
                    '' => ['label' => __('siswa.books.sort_title'), 'hint' => __('siswa.books.sort_title_hint')],
                    'terbaru' => ['label' => __('siswa.books.sort_newest'), 'hint' => __('siswa.books.sort_newest_hint')],
                    'populer' => ['label' => __('siswa.books.sort_popular'), 'hint' => __('siswa.books.sort_popular_hint')],
                ] as $value => $meta)
                    <button type="button" wire:click="setSort('{{ $value }}')"
                            title="{{ $meta['hint'] }}"
                            aria-pressed="{{ $sort === $value ? 'true' : 'false' }}"
                            @class([
                                'relative min-h-10 rounded-lg px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-brand-700',
                                'text-brand-900' => $sort === $value,
                                'text-ink/75 hover:text-ink' => $sort !== $value,
                            ])>
                        {{-- One marker that slides to the chosen button (resources/js/layout-animation.js) --}}
                        @if ($sort === $value)
                            <span data-layout-id="sort-marker" data-layout-size class="absolute inset-0 -z-10 rounded-lg bg-white shadow-sm" aria-hidden="true"></span>
                        @endif
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @php
        $categoryChip = 'flex min-h-11 shrink-0 items-center gap-2.5 rounded-lg border px-3.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700';
        $categoryChipOn = 'border-brand-700 bg-brand-700 text-white';
        $categoryChipOff = 'border-line bg-white text-ink/80 hover:border-brand-700 hover:text-brand-700';
    @endphp
    {{-- Same colour per category as on the dashboard --}}
    <div class="mt-4 flex gap-2 overflow-x-auto pb-2" role="group" aria-label="{{ __('siswa.books.category_aria') }}">
        <button type="button" wire:click="setCategory('')" aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                @class([$categoryChip, $categoryChipOn => $category === '', $categoryChipOff => $category !== ''])>
            {{ __('siswa.books.all_categories') }}
        </button>

        @foreach ($categories as $option)
            <button type="button" wire:click="setCategory('{{ $option->id }}')" wire:key="category-{{ $option->id }}" data-layout-id="category-{{ $option->id }}"
                    aria-pressed="{{ $category === (string) $option->id ? 'true' : 'false' }}"
                    @class([$categoryChip, 'border-ink '.\App\Support\Student\SpinePalette::for($option->id) => $category === (string) $option->id, $categoryChipOff => $category !== (string) $option->id])>
                @if ($category !== (string) $option->id)
                    <span class="h-6 w-2 rounded-xs {{ \App\Support\Student\SpinePalette::for($option->id) }}" aria-hidden="true"></span>
                @endif
                {{ $option->name }}
            </button>
        @endforeach
    </div>

    {{-- Result summary --}}
    <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-[15px] text-muted">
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
            <button type="button" wire:click="resetFilters" class="rounded font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                {{ __('siswa.books.clear_all') }}
            </button>
        @endif
    </div>

    @if ($books->isEmpty())
        <x-siswa.empty-state
            class="mt-5"
            data-layout-id="empty"
            :title="__('siswa.books.empty')">
            <p class="mt-1 max-w-md text-muted">
                @if ($hasFilters)
                    {{ __('siswa.books.empty_filtered') }}
                @else
                    {{ __('siswa.books.empty_default') }}
                @endif
            </p>

            @if ($hasFilters)
                <x-siswa.button wire:click="resetFilters" class="mt-5">{{ __('siswa.books.clear_filters') }}</x-siswa.button>
            @endif
        </x-siswa.empty-state>
    @else
        <div class="mt-5 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
            @foreach ($books as $book)
                <x-siswa.book-card wire:key="book-{{ $book->getKey() }}" data-layout-id="book-{{ $book->getKey() }}"
                                   :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                   :meta="$sort === 'populer'
                                       ? $book->loan_items_count.__('siswa.common.borrowed_times')
                                       : ($book->available_copies_count > 0 ? $book->available_copies_count.' '.__('siswa.common.available') : __('siswa.common.out_of_stock'))" />
            @endforeach
        </div>

        <x-siswa.pagination data-layout-id="pagination" :paginator="$books" :label="__('siswa.common.books')" />
    @endif
</div>
