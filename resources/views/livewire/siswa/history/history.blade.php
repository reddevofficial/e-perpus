<div>
    <x-siswa.page-header
        icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
        :title="__('siswa.history.title')"
        :subtitle="__('siswa.history.subtitle')">
        <span class="rounded-full border border-line bg-white px-3 py-1.5 text-sm font-medium text-muted">
            {{ __('siswa.history.total', ['count' => $totalLoans]) }}
        </span>
    </x-siswa.page-header>

    @if ($loans->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
            :title="__('siswa.history.empty_title')"
            :description="__('siswa.history.empty_desc')" />
    @else
        <div class="mt-6 overflow-hidden rounded-2xl border border-line bg-white">
            <table class="w-full min-w-[36rem] text-sm">
                <thead class="border-b border-line bg-brand-50/50 text-left text-[11px] tracking-wide text-muted uppercase">
                    <tr>
                        <th class="px-4 py-3 font-semibold">{{ __('siswa.history.column_book') }}</th>
                        <th class="px-4 py-3 font-semibold">{{ __('siswa.history.column_borrowed') }}</th>
                        <th class="px-4 py-3 font-semibold">{{ __('siswa.history.column_returned') }}</th>
                        <th class="px-4 py-3 font-semibold">{{ __('siswa.history.column_condition') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($loans as $loan)
                        @foreach ($loan->items as $item)
                            @php($book = $item->bookCopy?->book)
                            <tr class="align-middle">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-4">
                                        <x-siswa.cover :book="$book" class="aspect-[3/4] w-20 shrink-0 rounded-lg shadow-[0_12px_24px_-14px_rgba(19,78,74,0.6)] sm:w-24" />
                                        <div class="min-w-0">
                                            <p class="line-clamp-2 font-semibold">{{ $book?->title ?? __('siswa.common.title_unknown') }}</p>
                                            <p class="mt-0.5 truncate text-xs text-muted">
                                                {{ $item->bookCopy?->inventory_number }} · {{ $loan->loan_number }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $loan->borrowed_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3 text-muted">{{ $item->returned_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->return_condition)
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-[11px] font-medium',
                                            'bg-brand-50 text-brand-700' => $item->return_condition === \App\Enums\BookCondition::Good,
                                            'bg-amber-50 text-amber-700' => $item->return_condition === \App\Enums\BookCondition::Fair,
                                            'bg-rose-50 text-rose-700' => $item->return_condition === \App\Enums\BookCondition::Damaged,
                                        ])>
                                            {{ $item->return_condition->getLabel() }}
                                        </span>
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-siswa.pagination :paginator="$loans" :label="__('siswa.common.loans')" />
    @endif
</div>
