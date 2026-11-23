<div>
    <nav class="text-sm text-muted" aria-label="Breadcrumb">
        <a href="{{ route('siswa.books') }}" wire:navigate class="transition hover:text-brand-700">{{ __('siswa.nav.books') }}</a>
        <span class="mx-1">/</span>
        <span class="text-ink">{{ $book->title }}</span>
    </nav>

    <div class="mt-5 grid gap-6 lg:grid-cols-[260px_1fr_300px]">
        {{-- Cover --}}
        <div class="flex justify-center lg:justify-start">
            <div class="relative w-48 sm:w-56 lg:w-full">
                <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-2xl bg-brand-100"></div>
                <x-siswa.cover :book="$book" eager class="relative aspect-[3/4] w-full rounded-2xl shadow-[0_24px_40px_-24px_rgba(19,78,74,0.5)]" />
            </div>
        </div>

        {{-- Details --}}
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $book->title }}</h1>

            <p class="mt-1 text-sm text-muted">
                {{ $book->author?->name ?? __('siswa.common.author_unknown') }}
                @if ($book->publisher)
                    · {{ $book->publisher->name }}
                @endif
                @if ($book->publication_year)
                    · {{ $book->publication_year }}
                @endif
            </p>

            <div class="mt-3 flex flex-wrap gap-2 text-[11px]">
                @if ($book->category)
                    <span class="rounded-full bg-brand-100/70 px-2.5 py-1 font-medium text-brand-700">{{ $book->category->name }}</span>
                @endif
                @if ($book->isbn)
                    <span class="rounded-full border border-line bg-white px-2.5 py-1 font-mono text-muted">ISBN {{ $book->isbn }}</span>
                @endif
                @if ($book->page_count)
                    <span class="rounded-full border border-line bg-white px-2.5 py-1 text-muted">{{ $book->page_count }} {{ __('siswa.common.pages') }}</span>
                @endif
                <span class="rounded-full border border-line bg-white px-2.5 py-1 text-muted">{{ $loanItemsCount }}{{ __('siswa.common.borrowed_times') }}</span>
            </div>

            @if ($book->description)
                <div class="mt-6">
                    <h2 class="text-sm font-semibold tracking-wide text-muted uppercase">{{ __('siswa.book.description') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-ink/90">{{ $book->description }}</p>
                </div>
            @endif

            {{-- Reading progress --}}
            <div class="mt-6 rounded-2xl border border-line bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">{{ __('siswa.book.reading_progress') }}</h2>
                    <span class="text-sm font-semibold text-brand-700">{{ $readingProgress }}%</span>
                </div>

                <input type="range" min="0" max="100" step="5" wire:model.live="readingProgress"
                       class="mt-3 h-1.5 w-full cursor-pointer appearance-none rounded-full bg-brand-50 accent-brand-700"
                       aria-label="{{ __('siswa.book.reading_progress') }}">

                <div class="mt-3 flex items-center justify-between gap-2">
                    <p class="text-xs text-muted">{{ __('siswa.book.progress_hint') }}</p>
                    <button type="button" wire:click="saveProgress"
                            class="shrink-0 rounded-full bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-900"
                            wire:loading.attr="disabled" wire:target="saveProgress">
                        {{ __('siswa.common.save') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <aside class="lg:sticky lg:top-24 lg:h-fit">
            <div class="rounded-2xl border border-line bg-white p-4">
                <p @class([
                    'rounded-xl px-3 py-2.5 text-sm',
                    'bg-brand-50 text-brand-700' => $available > 0,
                    'bg-canvas text-muted' => $available === 0,
                ])>
                    @if ($available > 0)
                        <span class="font-semibold">{{ __('siswa.book.available_count', ['available' => $available, 'total' => $total]) }}</span>
                    @else
                        <span class="font-semibold">{{ __('siswa.book.all_borrowed') }}</span>
                    @endif
                </p>

                @if ($isBorrowedByMe)
                    <p class="mt-2 rounded-xl bg-brand-100/70 px-3 py-2 text-xs font-medium text-brand-700">
                        {{ __('siswa.book.borrowed_by_me') }}
                    </p>
                @endif

                <button type="button" wire:click="toggleBookmark({{ $book->getKey() }})"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-full border border-line px-4 py-2.5 text-sm font-medium text-brand-700 transition hover:border-brand-500 hover:bg-brand-50">
                    <svg viewBox="0 0 24 24" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z" />
                    </svg>
                    {{ $bookmarked ? __('siswa.book.bookmark_remove') : __('siswa.book.bookmark_add') }}
                </button>

                <p class="mt-3 text-xs text-muted">
                    {{ __('siswa.book.borrow_note') }}
                </p>
            </div>

            <div class="mt-3 rounded-2xl bg-brand-100/60 p-4">
                <p class="text-xs font-semibold text-brand-700">{{ __('siswa.book.help') }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('siswa.book.help_text') }}</p>
                <a href="{{ route('siswa.profile') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-brand-700 hover:underline">{{ __('siswa.book.student_card') }}</a>
            </div>
        </aside>
    </div>
</div>
