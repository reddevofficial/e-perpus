<div class="space-y-8">
    {{-- Hero: who is reading, plus the two journeys that matter most. --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-700 to-brand-900 px-6 py-7 text-white sm:px-8 sm:py-8">

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold tracking-[0.18em] text-brand-100/90 uppercase">{{ __('siswa.dashboard.eyebrow') }}</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                    {{ $greeting }}, {{ $firstName }}
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-brand-100/85">
                    {{ __('siswa.dashboard.hero_text') }}
                </p>

                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('siswa.books') }}" wire:navigate
                       class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-brand-900 shadow-sm transition hover:bg-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        {{ __('siswa.nav.books') }}
                    </a>

                    <a href="{{ route('siswa.loans') }}" wire:navigate
                       class="inline-flex items-center gap-2 rounded-full border border-white/30 px-5 py-2.5 text-sm font-semibold text-white transition hover:border-white/60 hover:bg-white/10">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        {{ __('siswa.nav.loans') }}
                    </a>
                </div>
            </div>

            <dl class="grid shrink-0 grid-cols-3 gap-2.5 sm:gap-3">
                @foreach ([
                    ['label' => __('siswa.dashboard.stat_reading'), 'value' => $stats['reading'], 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ['label' => __('siswa.dashboard.fact_finished'), 'value' => $stats['books_read'], 'icon' => 'M5 13l4 4L19 7'],
                    ['label' => __('siswa.dashboard.fact_saved'), 'value' => $stats['saved'], 'icon' => 'M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z'],
                ] as $fact)
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3.5 py-3 backdrop-blur-sm">
                        <dt class="flex items-center gap-1.5 text-[11px] font-medium text-brand-100/90">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-3.5 shrink-0" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $fact['icon'] }}" />
                            </svg>
                            <span class="truncate">{{ $fact['label'] }}</span>
                        </dt>
                        <dd class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Featured --}}
    @if ($featured)
        <section class="relative overflow-hidden rounded-3xl bg-brand-100 p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-16 size-64 rounded-full bg-brand-200/60 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 size-56 rounded-full bg-white/70 blur-2xl"></div>

            <div class="relative grid items-center gap-6 lg:grid-cols-[1.5fr_1fr]">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-[11px] font-semibold tracking-wide text-brand-700 uppercase">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="size-3" aria-hidden="true">
                            <path d="M12 2.5l2.6 6.1 6.6.6-5 4.3 1.5 6.5L12 16.6 6.3 20l1.5-6.5-5-4.3 6.6-.6L12 2.5z" />
                        </svg>
                        {{ __('siswa.dashboard.featured_badge') }}
                    </span>

                    <h1 class="mt-3 line-clamp-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        {{ $featured->title }}
                    </h1>
                    <p class="mt-1 text-sm font-medium text-brand-700">{{ $featured->author?->name ?? __('siswa.common.author_unknown') }}</p>

                    @if ($featured->description)
                        <p class="mt-3 line-clamp-3 max-w-xl text-sm leading-relaxed text-muted">{{ $featured->description }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2 text-[11px]">
                        @if ($featured->category)
                            <span class="rounded-full bg-white/80 px-2.5 py-1 font-medium text-brand-700">{{ $featured->category->name }}</span>
                        @endif
                        @if ($featured->publication_year)
                            <span class="rounded-full bg-white/60 px-2.5 py-1 text-muted">{{ $featured->publication_year }}</span>
                        @endif
                        <span class="rounded-full bg-white/60 px-2.5 py-1 text-muted">
                            {{ $featured->copies()->available()->count() }} {{ __('siswa.dashboard.copies_available') }}
                        </span>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ route('siswa.books.show', $featured) }}" wire:navigate
                           class="inline-flex items-center gap-2 rounded-full bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900">
                            {{ __('siswa.dashboard.view_borrow') }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0l-6-6m6 6l-6 6" />
                            </svg>
                        </a>

                        <button type="button" wire:click="toggleBookmark({{ $featured->getKey() }})"
                                class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-4 py-2.5 text-sm font-medium text-brand-700 transition hover:border-brand-500">
                            <svg viewBox="0 0 24 24" fill="{{ $bookmarked->contains($featured->getKey()) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                            </svg>
                            {{ $bookmarked->contains($featured->getKey()) ? __('siswa.common.saved') : __('siswa.common.save') }}
                        </button>
                    </div>
                </div>

                <div class="flex justify-center lg:justify-end">
                    <div class="relative w-36 sm:w-44">
                        <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-2xl bg-brand-700/15"></div>
                        <x-siswa.cover :book="$featured" eager class="relative aspect-[3/4] w-full rounded-2xl shadow-[0_24px_40px_-24px_rgba(19,78,74,0.6)]" />
                    </div>
                </div>
            </div>
        </section>
    @endif
    
    {{-- Continue reading --}}
    @if ($continueReading->isNotEmpty())
        <section>
            <x-siswa.section-heading :title="__('siswa.dashboard.continue')" :subtitle="__('siswa.dashboard.continue_sub')" :href="route('siswa.progress')" />

            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($continueReading as $entry)
                <article class="flex gap-4 rounded-2xl border border-line bg-white p-3.5">
                        <a href="{{ route('siswa.books.show', $entry->book) }}" wire:navigate class="w-16 shrink-0">
                            <x-siswa.cover :book="$entry->book" class="aspect-[3/4] w-16" />
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <a href="{{ route('siswa.books.show', $entry->book) }}" wire:navigate class="line-clamp-1 text-sm font-semibold hover:text-brand-700">
                                {{ $entry->book?->title ?? __('siswa.common.title_unknown') }}
                            </a>
                            <p class="line-clamp-1 text-xs text-muted">{{ $entry->book?->author?->name ?? __('siswa.common.author_unknown') }}</p>

                            <div class="mt-auto pt-2">
                                <div class="flex items-center justify-between text-[11px] font-medium text-muted">
                                    <span>{{ $entry->progress }}% {{ __('siswa.common.done') }}</span>
                                    <span>{{ $entry->last_read_at?->translatedFormat('d M') }}</span>
                                </div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-brand-50">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $entry->progress }}%"></div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Recommended --}}
    <section>
        <x-siswa.section-heading :title="__('siswa.dashboard.recommended')" :subtitle="__('siswa.dashboard.recommended_sub')" :href="route('siswa.books')" />

        @if ($recommended->isEmpty())
            <x-siswa.empty-state
                icon="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"
                :title="__('siswa.dashboard.recommended_empty')"
                :description="__('siswa.dashboard.recommended_empty_desc')" />
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($recommended as $book)
                    <x-siswa.book-card :book="$book" :bookmarked="$bookmarked->contains($book->getKey())"
                                       :meta="$book->available_copies_count.' '.__('siswa.common.available')" />
                @endforeach
            </div>
        @endif
    </section>

    {{-- Popular --}}
    @if ($popular->isNotEmpty())
        <section>
            <x-siswa.section-heading :title="__('siswa.dashboard.popular')" :subtitle="__('siswa.dashboard.popular_sub')" :href="route('siswa.books')" />

            <div class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
                @foreach ($popular as $index => $book)
                    <a href="{{ route('siswa.books.show', $book) }}" wire:navigate class="flex items-center gap-4 px-4 py-3 transition hover:bg-brand-50/60">
                        <span class="w-5 text-sm font-semibold text-muted">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <x-siswa.cover :book="$book" class="aspect-[3/4] w-20 shrink-0 rounded-lg shadow-[0_12px_24px_-14px_rgba(19,78,74,0.6)] sm:w-24" />

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $book->title }}</p>
                            <p class="truncate text-xs text-muted">{{ $book->author?->name ?? __('siswa.common.author_unknown') }}</p>
                        </div>

                        <span class="hidden shrink-0 rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-medium text-brand-700 sm:block">
                            {{ $book->category?->name ?? __('siswa.common.general') }}
                        </span>
                        <span class="shrink-0 text-xs font-medium text-muted">{{ $book->loan_items_count }}{{ __('siswa.common.borrowed_times') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
