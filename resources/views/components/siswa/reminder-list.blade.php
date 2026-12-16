@props(['reminders' => []])

{{-- Due-date reminders from StudentDashboardService::notifications(). --}}
<ul role="list" {{ $attributes->merge(['class' => 'flex flex-col gap-3']) }}>
    @foreach ($reminders as $reminder)
        <li>
            <a href="{{ $reminder['url'] }}" wire:navigate
               @class([
                   'group flex items-center gap-4 rounded-2xl p-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 sm:p-5',
                   'bg-blush' => $reminder['tone'] === 'danger',
                   'bg-spine-mustard' => $reminder['tone'] !== 'danger',
               ])>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-9 shrink-0" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                </svg>
                <span class="min-w-0 flex-1">
                    <span class="block text-lg leading-snug font-semibold">{{ $reminder['title'] }}</span>
                    <span class="mt-0.5 block">{{ $reminder['body'] }}</span>
                </span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-6 shrink-0 transition-transform duration-200 ease-out motion-safe:group-hover:translate-x-1" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </li>
    @endforeach
</ul>
