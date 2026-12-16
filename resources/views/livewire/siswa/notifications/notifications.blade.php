<div>
    <x-siswa.page-header surface="bg-spine-lilac" :title="__('siswa.notifications.title')" :subtitle="__('siswa.notifications.subtitle')">
        @if ($notifications->isNotEmpty())
            {{ __('siswa.notifications.count', ['count' => $notifications->count()]) }}
        @endif
    </x-siswa.page-header>

    @if ($notifications->isEmpty())
        <x-siswa.empty-state
            class="mt-6"
            :title="__('siswa.notifications.empty_title')"
            :description="__('siswa.notifications.empty_desc')" />
    @else
        <x-siswa.reminder-list :reminders="$notifications" class="mt-6" />

        <p class="mt-4 max-w-[70ch] text-sm text-muted">{{ __('siswa.notifications.note') }}</p>
    @endif
</div>
