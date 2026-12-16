@props([
    'date' => null,
    'tone' => 'calm',
])

{{-- The date-due slip pasted inside a library book, stamped slightly askew. --}}
<div @class([
        'w-20 shrink-0 -rotate-3 overflow-hidden rounded-md border-2 border-ink text-center text-ink',
        'bg-blush' => $tone === 'late',
        'bg-spine-mustard' => $tone === 'soon',
        'bg-spine-mint' => $tone === 'calm',
     ]) aria-hidden="true">
    <p class="bg-ink py-0.5 text-xs font-semibold text-white">{{ __('siswa.loans.slip') }}</p>
    <p class="pt-1 text-3xl leading-none font-semibold tabular-nums">{{ $date?->format('d') ?? '—' }}</p>
    <p class="pt-0.5 pb-1.5 text-sm font-medium">{{ $date?->translatedFormat('M Y') }}</p>
</div>
