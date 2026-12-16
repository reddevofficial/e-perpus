@props([
    'paginator' => null,
    'label' => null,
])

@php
    $pageName = $paginator?->getPageName() ?? 'page';
    $current = $paginator?->currentPage() ?? 1;
    $last = $paginator?->lastPage() ?? 1;

    // 1 … current-1 current current+1 … last
    $pages = [];
    for ($page = 1; $page <= $last; $page++) {
        if ($page === 1 || $page === $last || abs($page - $current) <= 1) {
            $pages[] = $page;
        }
    }
@endphp

@if ($paginator && $paginator->hasPages())
    <nav aria-label="{{ __('siswa.pagination.nav') }}"
         {{ $attributes->merge(['class' => 'mt-8 flex flex-col gap-2 rounded-2xl border border-line bg-white px-4 py-2 sm:flex-row sm:items-center sm:justify-between']) }}>
        <p class="text-sm text-muted">
            {{ __('siswa.pagination.showing') }}
            <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
            {{ __('siswa.pagination.of') }} <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
            {{ $label ?? __('siswa.pagination.items') }}
        </p>

        <div class="flex items-center justify-between gap-2 sm:justify-end">
            <p class="text-sm text-muted sm:hidden">{{ __('siswa.pagination.page_of', ['current' => $current, 'last' => $last]) }}</p>

            <div class="flex items-center gap-1">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('siswa.pagination.previous') }}"
                          class="grid size-11 cursor-not-allowed place-items-center rounded-xl text-muted/50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 6l-6 6 6 6" />
                        </svg>
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $pageName }}')" wire:loading.attr="disabled"
                            aria-label="{{ __('siswa.pagination.previous') }}"
                            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="grid size-11 place-items-center rounded-xl text-muted transition-colors hover:bg-line/50 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700 disabled:opacity-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 6l-6 6 6 6" />
                        </svg>
                    </button>
                @endif

                {{-- Page numbers --}}
                <div class="hidden items-center gap-1 sm:flex">
                    @php $previous = null; @endphp

                    @foreach ($pages as $page)
                        @if (! is_null($previous) && $page - $previous > 1)
                            <span class="grid size-11 place-items-center text-sm text-muted" aria-hidden="true">…</span>
                        @endif

                        @if ($page === $current)
                            <span aria-current="page"
                                  class="grid size-11 place-items-center rounded-xl bg-brand-700 text-sm font-semibold text-white">
                                {{ $page }}
                            </span>
                        @else
                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" wire:loading.attr="disabled"
                                    aria-label="{{ __('siswa.pagination.page', ['page' => $page]) }}"
                                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="grid size-11 place-items-center rounded-xl text-sm font-medium text-muted transition-colors hover:bg-line/50 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700 disabled:opacity-50">
                                {{ $page }}
                            </button>
                        @endif

                        @php $previous = $page; @endphp
                    @endforeach
                </div>

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $pageName }}')" wire:loading.attr="disabled"
                            aria-label="{{ __('siswa.pagination.next') }}"
                            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="grid size-11 place-items-center rounded-xl text-muted transition-colors hover:bg-line/50 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700 disabled:opacity-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
                        </svg>
                    </button>
                @else
                    <span aria-disabled="true" aria-label="{{ __('siswa.pagination.next') }}"
                          class="grid size-11 cursor-not-allowed place-items-center rounded-xl text-muted/50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
