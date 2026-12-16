@php
    use App\Filament\Resources\Books\BookResource;
    use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
@endphp

{{-- The student hero, shorter: staff come here for the figures underneath --}}
<section class="grid overflow-hidden rounded-2xl bg-brand-900 text-white md:grid-cols-[minmax(0,1fr)_auto]">
    <div class="flex min-w-0 flex-col">
        <div class="px-5 py-6 sm:px-8 md:pt-8">
            <h1 class="text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">{{ $greeting }}, {{ $name }}</h1>
            <p class="mt-2 text-lg leading-snug text-brand-100">{{ $status }}</p>

            <div class="mt-5 flex flex-wrap gap-3">
                @if (BorrowingRequestResource::canAccess())
                    <x-siswa.button variant="inverse" :navigate="false" :href="BorrowingRequestResource::getUrl('index')">{{ __('panel.nav.borrowing_requests') }}</x-siswa.button>
                @endif
                @if (BookResource::canAccess())
                    <x-siswa.button variant="inverse-outline" :navigate="false" :href="BookResource::getUrl('index')">{{ __('panel.nav.books') }}</x-siswa.button>
                @endif
            </div>
        </div>

        <x-siswa.hero-books class="min-h-16 grow max-md:hidden" />
    </div>

    <img src="{{ asset('images/book-house.svg') }}?v={{ filemtime(public_path('images/book-house.svg')) }}" width="779" height="575" alt="" decoding="async"
         class="h-72 w-auto self-end py-4 pr-6 max-md:hidden">
</section>
