<div>
    <x-siswa.page-header
        icon="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"
        :title="__('siswa.loans.title')"
        :subtitle="__('siswa.loans.subtitle')">
        <span class="rounded-full border border-line bg-white px-3 py-1.5 text-sm font-medium text-muted">
            {{ __('siswa.loans.limit', ['on' => $onLoan, 'limit' => $limit]) }}
        </span>
        @if ($overdueCount > 0)
            <span class="rounded-full bg-rose-50 px-3 py-1.5 text-sm font-semibold text-rose-700">
                {{ __('siswa.loans.overdue_count', ['count' => $overdueCount]) }}
            </span>
        @endif
    </x-siswa.page-header>

    @if ($loans->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            icon="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"
            :title="__('siswa.loans.empty_title')"
            :description="__('siswa.loans.empty_desc')"
            :action-label="__('siswa.nav.books')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-6 space-y-3">
            @foreach ($loans as $loan)
                @php
                    $overdue = $loan->isOverdue();
                    $daysOverdue = $loan->daysOverdue();
                    $daysLeft = $loan->due_date ? (int) today()->diffInDays($loan->due_date, false) : null;

                    // How much of the loan window is already used, for the timeline bar.
                    $window = $loan->borrowed_at && $loan->due_date
                        ? max(1, (int) $loan->borrowed_at->startOfDay()->diffInDays($loan->due_date->startOfDay()))
                        : 0;
                    $elapsed = $loan->borrowed_at
                        ? max(0, (int) $loan->borrowed_at->startOfDay()->diffInDays(today()))
                        : 0;
                    $usedPercent = $window > 0 ? min(100, (int) round($elapsed / $window * 100)) : 0;
                @endphp

                <article @class([
                    'rounded-2xl border bg-white p-4 sm:p-5',
                    'border-line' => ! $overdue,
                    'border-rose-200 bg-rose-50/30' => $overdue,
                ])>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs text-muted">{{ $loan->loan_number }}</p>
                            <p class="mt-1 text-sm text-muted">
                                {{ __('siswa.loans.borrowed_on', ['date' => $loan->borrowed_at?->translatedFormat('d F Y') ?? '—']) }}
                            </p>
                        </div>

                        @if ($overdue)
                            <span class="rounded-full bg-rose-600 px-3 py-1 text-xs font-semibold text-white">{{ __('siswa.loans.late_days', ['count' => $daysOverdue]) }}</span>
                        @else
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                                {{ __('siswa.loans.due_on', ['date' => $loan->due_date?->translatedFormat('d F Y') ?? '—']) }}
                                @if (! is_null($daysLeft))
                                    · {{ $daysLeft === 0 ? __('siswa.loans.due_today') : __('siswa.loans.days_left', ['count' => $daysLeft]) }}
                                @endif
                            </span>
                        @endif
                    </div>

                    @if ($window > 0)
                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] font-medium text-muted">
                                <span>{{ __('siswa.loans.period') }}</span>
                                <span>
                                    @if ($overdue)
                                        {{ __('siswa.loans.over_by', ['count' => $daysOverdue]) }}
                                    @elseif ($daysLeft === 0)
                                        {{ __('siswa.loans.due_today') }}
                                    @else
                                        {{ __('siswa.loans.remaining', ['count' => $daysLeft]) }}
                                    @endif
                                </span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-brand-50">
                                <div @class([
                                        'h-full rounded-full transition-all',
                                        'bg-rose-500' => $overdue,
                                        'bg-amber-500' => ! $overdue && $usedPercent >= 75,
                                        'bg-brand-500' => ! $overdue && $usedPercent < 75,
                                     ])
                                     style="width: {{ $usedPercent }}%"></div>
                            </div>
                        </div>
                    @endif

                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($loan->items as $item)
                            @php($book = $item->bookCopy?->book)
                            <li class="flex items-center gap-4 py-3.5">
                                <a href="{{ $book ? route('siswa.books.show', $book) : '#' }}" wire:navigate
                                   class="w-24 shrink-0 shadow-[0_12px_24px_-14px_rgba(19,78,74,0.6)] transition hover:-translate-y-0.5 sm:w-28">
                                    <x-siswa.cover :book="$book" class="aspect-[3/4] w-full rounded-lg" />
                                </a>

                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-sm font-semibold">{{ $book?->title ?? __('siswa.common.title_unknown') }}</p>
                                    <p class="mt-0.5 truncate text-xs text-muted">
                                        {{ $item->bookCopy?->inventory_number }}
                                        @if ($item->returned_at)
                                            · {{ __('siswa.loans.returned_on', ['date' => $item->returned_at->translatedFormat('d F Y')]) }}
                                        @endif
                                    </p>
                                </div>

                                @if ($book)
                                    <a href="{{ route('siswa.books.show', $book) }}" wire:navigate class="shrink-0 rounded-full border border-line px-3 py-1.5 text-xs font-medium text-brand-700 transition hover:border-brand-500">
                                        {{ __('siswa.common.detail') }}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <p class="mt-5 text-sm text-muted">
            {{ __('siswa.loans.footer') }}
        </p>
    @endif
</div>
