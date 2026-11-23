<div>
    <x-siswa.page-header
        icon="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V10a6 6 0 10-12 0v4.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"
        :title="__('siswa.notifications.title')"
        :subtitle="__('siswa.notifications.subtitle')">
        @if ($notifications->isNotEmpty())
            <span class="rounded-full bg-brand-100 px-3 py-1.5 text-sm font-semibold text-brand-700">
                {{ __('siswa.notifications.count', ['count' => $notifications->count()]) }}
            </span>
        @endif
    </x-siswa.page-header>

    @if ($notifications->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            icon="M5 13l4 4L19 7"
            :title="__('siswa.notifications.empty_title')"
            :description="__('siswa.notifications.empty_desc')" />
    @else
        <div class="mt-6 space-y-3">
            @foreach ($notifications as $notification)
                <a href="{{ $notification['url'] }}" wire:navigate
                   class="flex gap-4 rounded-2xl border border-line bg-white p-4 transition hover:border-brand-200 hover:shadow-sm">
                    <span @class([
                        'grid size-10 shrink-0 place-items-center rounded-xl',
                        'bg-rose-50 text-rose-600' => $notification['tone'] === 'danger',
                        'bg-amber-50 text-amber-600' => $notification['tone'] === 'warning',
                    ])>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                        </svg>
                    </span>

                    <div class="min-w-0">
                        <p class="text-sm font-semibold">{{ $notification['title'] }}</p>
                        <p class="mt-0.5 text-sm text-muted">{{ $notification['body'] }}</p>
                    </div>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-2 size-4 shrink-0 text-muted" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @endforeach
        </div>

        <p class="mt-4 text-xs text-muted">
            {{ __('siswa.notifications.note') }}
        </p>
    @endif
</div>
