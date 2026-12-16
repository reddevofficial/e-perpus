<div>
    <x-siswa.page-header surface="bg-spine-sky" :title="__('siswa.textbooks.title')" :subtitle="__('siswa.textbooks.subtitle')">
        @if ($total > 0)
            <span>{{ __('siswa.textbooks.held_of', ['count' => $held, 'total' => $total]) }}</span>
        @endif
        @if ($className)
            <span>{{ __('siswa.textbooks.class', ['class' => $className]) }}</span>
        @endif
    </x-siswa.page-header>

    @if ($className === null)
        <p class="mt-5 max-w-[70ch] text-[15px] text-muted">{{ __('siswa.textbooks.class_unknown') }}</p>
    @endif

    @if ($total === 0)
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.textbooks.empty_title')"
            :description="__('siswa.textbooks.empty_desc')"
            :action-label="__('siswa.nav.books')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-8 flex flex-col gap-10">
            @foreach ($groups as $status => $rows)
                <section wire:key="textbooks-{{ $status }}">
                    <x-siswa.section-heading :title="__('siswa.textbooks.'.$status)" :subtitle="__('siswa.textbooks.'.$status.'_sub')" />

                    <ul role="list" class="divide-y divide-line rounded-2xl border border-line bg-white px-4 sm:px-5">
                        @foreach ($rows as ['book' => $book, 'item' => $item])
                            @php
                                $late = $status === 'held' && $item->loan->isOverdue();
                                $daysLeft = $status === 'held' ? (int) today()->diffInDays($item->loan->due_date, false) : null;
                            @endphp
                            <li class="flex items-center gap-4 py-4">
                                <x-siswa.cover :book="$book" class="aspect-[3/4] w-16 shrink-0 rounded-md" />

                                <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-6 gap-y-1">
                                    <div class="min-w-0">
                                        @if ($book->trashed())
                                            <p class="line-clamp-2 font-semibold">{{ $book->title }}</p>
                                        @else
                                            <a href="{{ route('siswa.books.show', $book) }}" wire:navigate
                                               class="line-clamp-2 rounded font-semibold underline-offset-4 hover:text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">{{ $book->title }}</a>
                                        @endif

                                        <p class="mt-0.5 text-sm break-words text-muted">
                                            @if ($status === 'held')
                                                {{ $item->bookCopy->inventory_number }} · {{ __('siswa.loans.due_on', ['date' => $item->loan->due_date->translatedFormat('d F Y')]) }}
                                            @elseif ($status === 'returned')
                                                {{ $item->bookCopy->inventory_number }} · {{ __('siswa.loans.returned_on', ['date' => $item->returned_at->translatedFormat('d F Y')]) }}
                                            @else
                                                {{ $book->author?->name ?? __('siswa.common.author_unknown') }}
                                            @endif
                                        </p>
                                    </div>

                                    @if ($late)
                                        <p class="font-semibold text-rose-700">{{ __('siswa.loans.late_days', ['count' => $item->loan->daysOverdue()]) }}</p>
                                    @elseif ($daysLeft !== null && $daysLeft <= 14)
                                        <p class="font-medium text-amber-700 first-letter:uppercase">
                                            {{ $daysLeft === 0 ? __('siswa.loans.due_today') : __('siswa.loans.days_left', ['count' => $daysLeft]) }}
                                        </p>
                                    @elseif ($status === 'missing')
                                        <p @class(['font-medium', 'text-brand-700' => $book->available_copies_count > 0, 'text-muted' => $book->available_copies_count < 1])>
                                            {{ $book->available_copies_count > 0 ? __('siswa.textbooks.ready') : __('siswa.textbooks.out_of_stock') }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <p class="mt-6 max-w-[70ch] text-[15px] text-muted">{{ __('siswa.textbooks.footer') }}</p>
    @endif
</div>
