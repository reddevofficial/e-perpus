<div>
    <x-siswa.page-header surface="bg-spine-mint" :title="__('siswa.visits.title')" :subtitle="__('siswa.visits.subtitle')">
        <span>{{ __('siswa.visits.total', ['count' => $total]) }}</span>
        <span>{{ __('siswa.visits.this_month', ['count' => $thisMonth]) }}</span>
    </x-siswa.page-header>

    @if ($visits->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.visits.empty_title')"
            :description="__('siswa.visits.empty_desc')" />
    @else
        {{-- A table from sm up; below that each row stacks and prints its own labels --}}
        <div class="mt-6 rounded-2xl border border-line bg-white px-4 sm:px-5">
            <table class="w-full text-left text-[15px] max-sm:block">
                <thead class="text-sm text-muted max-sm:sr-only">
                    <tr class="border-b border-line">
                        <th scope="col" class="py-3 pr-4 font-medium">{{ __('siswa.visits.column_date') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('siswa.visits.column_time') }}</th>
                        <th scope="col" class="py-3 pl-4 font-medium">{{ __('siswa.visits.column_purpose') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line max-sm:block">
                    @foreach ($visits as $visit)
                        <tr wire:key="visit-{{ $visit->getKey() }}" class="max-sm:flex max-sm:flex-col max-sm:gap-1 max-sm:py-4">
                            <td class="font-semibold sm:py-3 sm:pr-4">{{ $visit->visit_date->translatedFormat('l, d F Y') }}</td>
                            <td class="whitespace-nowrap tabular-nums max-sm:flex max-sm:justify-between sm:px-4 sm:py-3">
                                <span class="text-muted sm:hidden">{{ __('siswa.visits.column_time') }}</span>
                                {{ $visit->visited_at->format('H:i') }}
                            </td>
                            <td class="max-sm:flex max-sm:justify-between sm:py-3 sm:pl-4">
                                <span class="text-muted sm:hidden">{{ __('siswa.visits.column_purpose') }}</span>
                                <span @class(['font-medium', 'text-brand-700' => $visit->purpose === \App\Enums\VisitPurpose::Borrow])>{{ $visit->purpose->getLabel() }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-siswa.pagination :paginator="$visits" :label="__('siswa.visits.items')" />
    @endif
</div>
