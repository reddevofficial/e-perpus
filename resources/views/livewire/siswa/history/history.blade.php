<div>
    <x-siswa.page-header surface="bg-spine-sky" :title="__('siswa.history.title')" :subtitle="__('siswa.history.subtitle')">
        {{ __('siswa.history.total', ['count' => $totalLoans]) }}
    </x-siswa.page-header>

    @if ($loans->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.history.empty_title')"
            :description="__('siswa.history.empty_desc')" />
    @else
        {{-- The books on this page of the history, standing on a shelf --}}
        <x-siswa.shelf class="mt-8" :books="$loans->flatMap(fn ($loan) => $loan->items->map(fn ($item) => $item->book))->filter()->reject(fn ($book) => $book->trashed())->unique('id')" />

        {{-- A table from sm up; below that each row stacks and prints its own labels --}}
        <div class="mt-6 rounded-2xl border border-line bg-white px-4 sm:px-5">
            <table class="w-full text-left text-[15px] max-sm:block">
                <thead class="text-sm text-muted max-sm:sr-only">
                    <tr class="border-b border-line">
                        <th scope="col" class="py-3 pr-4 font-medium">{{ __('siswa.history.column_book') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('siswa.history.column_borrowed') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('siswa.history.column_returned') }}</th>
                        <th scope="col" class="py-3 pl-4 font-medium">{{ __('siswa.history.column_condition') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line max-sm:block">
                    @foreach ($loans as $loan)
                        @foreach ($loan->items as $item)
                            @php($book = $item->book)
                            <tr class="max-sm:flex max-sm:flex-col max-sm:gap-1 max-sm:py-4">
                                <td class="sm:py-3 sm:pr-4">
                                    <div class="flex items-center gap-4 max-sm:mb-2">
                                        <x-siswa.cover :book="$book" class="aspect-[3/4] w-14 shrink-0 rounded-md" />
                                        <div class="min-w-0">
                                            <p class="line-clamp-2 font-semibold">{{ $item->title ?? __('siswa.common.title_unknown') }}</p>
                                            <p class="mt-0.5 text-sm break-words text-muted">{{ $item->inventory_number }} · {{ $loan->loan_number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap tabular-nums max-sm:flex max-sm:justify-between sm:px-4 sm:py-3">
                                    <span class="text-muted sm:hidden">{{ __('siswa.history.column_borrowed') }}</span>
                                    {{ $loan->borrowed_at?->translatedFormat('d M Y') ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap tabular-nums max-sm:flex max-sm:justify-between sm:px-4 sm:py-3">
                                    <span class="text-muted sm:hidden">{{ __('siswa.history.column_returned') }}</span>
                                    {{ $item->returned_at?->translatedFormat('d M Y') ?? '—' }}
                                </td>
                                <td class="max-sm:flex max-sm:justify-between sm:py-3 sm:pl-4">
                                    <span class="text-muted sm:hidden">{{ __('siswa.history.column_condition') }}</span>
                                    <span @class([
                                        'font-medium',
                                        'text-amber-700' => $item->return_condition === \App\Enums\BookCondition::Fair,
                                        'text-rose-700' => $item->return_condition === \App\Enums\BookCondition::Damaged,
                                    ])>{{ $item->return_condition?->getLabel() ?? '—' }}</span>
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
