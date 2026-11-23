<div>
    <x-siswa.page-header
        icon="M5 20V9m7 11V4m7 16v-7"
        :title="__('siswa.progress.title')"
        :subtitle="__('siswa.progress.subtitle')" />

    <div class="mt-5 grid grid-cols-3 gap-3 sm:gap-4">
        @foreach ([
            ['label' => __('siswa.progress.started'), 'value' => $summary['started']],
            ['label' => __('siswa.progress.finished'), 'value' => $summary['finished']],
            ['label' => __('siswa.progress.average'), 'value' => $summary['average'].'%'],
        ] as $item)
            <div class="rounded-2xl border border-line bg-white px-4 py-3.5">
                <p class="text-xl font-semibold tracking-tight">{{ $item['value'] }}</p>
                <p class="text-xs text-muted">{{ $item['label'] }}</p>
            </div>
        @endforeach
    </div>

    @if ($rows->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            icon="M5 20V9m7 11V4m7 16v-7"
            :title="__('siswa.progress.empty_title')"
            :description="__('siswa.progress.empty_desc')"
            :action-label="__('siswa.progress.pick_book')"
            :action-href="route('siswa.books')" />
    @else
        <div class="mt-6 space-y-3">
            @foreach ($rows as $row)
                <article class="flex gap-4 rounded-2xl border border-line bg-white p-4">
                    <a href="{{ route('siswa.books.show', $row->book) }}" wire:navigate class="w-16 shrink-0">
                        <x-siswa.cover :book="$row->book" class="aspect-[3/4] w-16" />
                    </a>

                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('siswa.books.show', $row->book) }}" wire:navigate class="line-clamp-1 text-sm font-semibold hover:text-brand-700">
                                    {{ $row->book?->title ?? __('siswa.common.title_unknown') }}
                                </a>
                                <p class="line-clamp-1 text-xs text-muted">{{ $row->book?->author?->name ?? __('siswa.common.author_unknown') }}</p>
                            </div>

                            <span class="shrink-0 text-xs font-semibold text-brand-700">{{ $row->progress }}%</span>
                        </div>

                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-brand-50">
                            <div class="h-full rounded-full {{ $row->progress >= 100 ? 'bg-brand-700' : 'bg-brand-500' }}" style="width: {{ $row->progress }}%"></div>
                        </div>

                        <div class="mt-2 flex items-center justify-between">
                            <p class="text-[11px] text-muted">{{ __('siswa.progress.last_read', ['date' => $row->last_read_at?->translatedFormat('d M Y') ?? '—']) }}</p>
                            <a href="{{ route('siswa.books.show', $row->book) }}" wire:navigate class="text-xs font-medium text-brand-700 hover:underline">
                                {{ $row->progress >= 100 ? __('siswa.progress.reread') : __('siswa.progress.continue') }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
