<div>
    <x-siswa.page-header surface="bg-spine-mustard" :title="__('siswa.loans.title')" :subtitle="__('siswa.loans.subtitle')">
        <span>{{ __('siswa.loans.limit', ['on' => $onLoan, 'limit' => $limit]) }}</span>
        @if ($overdueCount > 0)
            <span class="rounded-md bg-spine-maroon px-2.5 py-1 text-white">{{ __('siswa.loans.overdue_count', ['count' => $overdueCount]) }}</span>
        @endif
    </x-siswa.page-header>

    @if ($loans->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.loans.empty_title')"
            :description="__('siswa.loans.empty_desc')"
            :action-label="__('siswa.nav.books')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-6 flex flex-col gap-4">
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

                <article @class(['rounded-2xl border bg-white p-4 sm:p-5', 'border-line' => ! $overdue, 'border-rose-300' => $overdue])>
                    {{-- The due date leads: it is what a student opens this page for --}}
                    <div class="flex items-center gap-4 sm:gap-6">
                        <x-siswa.due-slip :date="$loan->due_date" :tone="$overdue ? 'late' : (! is_null($daysLeft) && $daysLeft <= 3 ? 'soon' : 'calm')" />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                <h2 class="text-lg font-semibold tracking-tight">{{ __('siswa.loans.due_on', ['date' => $loan->due_date?->translatedFormat('d F Y') ?? '—']) }}</h2>

                                @if ($overdue)
                                    <p class="font-semibold text-rose-700">{{ __('siswa.loans.late_days', ['count' => $daysOverdue]) }}</p>
                                @elseif (! is_null($daysLeft))
                                    <p @class(['font-medium first-letter:uppercase', 'text-amber-700' => $daysLeft <= 3, 'text-muted' => $daysLeft > 3])>
                                        {{ $daysLeft === 0 ? __('siswa.loans.due_today') : __('siswa.loans.days_left', ['count' => $daysLeft]) }}
                                    </p>
                                @endif
                            </div>

                            @if ($window > 0)
                                <x-siswa.progress-bar :percent="$usedPercent" :tone="$overdue ? 'danger' : ($daysLeft <= 3 ? 'warning' : 'brand')" class="mt-3" />
                            @endif

                            <p class="mt-2 text-sm text-muted">
                                {{ __('siswa.loans.borrowed_on', ['date' => $loan->borrowed_at?->translatedFormat('d F Y') ?? '—']) }} · {{ $loan->loan_number }}
                            </p>
                        </div>
                    </div>

                    <ul role="list" class="mt-5 divide-y divide-line border-t border-line">
                        @foreach ($loan->items as $item)
                            @php($book = $item->book)
                            <li class="flex items-center gap-4 py-4 last:pb-0">
                                <x-siswa.cover :book="$book" class="aspect-[3/4] w-18 shrink-0 rounded-lg" />

                                <div class="min-w-0 flex-1">
                                    @if ($book?->trashed())
                                        <p class="line-clamp-2 font-semibold">{{ $book->title }}</p>
                                    @elseif ($book)
                                        <a href="{{ route('siswa.books.show', $book) }}" wire:navigate
                                           class="line-clamp-2 rounded font-semibold underline-offset-4 hover:text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">{{ $book->title }}</a>
                                    @else
                                        <p class="font-semibold">{{ $item->title ?? __('siswa.common.title_unknown') }}</p>
                                    @endif
                                    <p class="mt-0.5 text-sm break-words text-muted">
                                        {{ $item->inventory_number }}
                                        @if ($item->returned_at)
                                            · {{ __('siswa.loans.returned_on', ['date' => $item->returned_at->translatedFormat('d F Y')]) }}
                                        @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <p class="mt-5 max-w-[70ch] text-[15px] text-muted">{{ __('siswa.loans.footer') }}</p>
    @endif
</div>
