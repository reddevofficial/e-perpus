@props(['books' => []])

{{-- The student's own shelf: every book they have returned stands on it. --}}
<div {{ $attributes }}>
    <div class="flex items-end gap-1 overflow-x-auto px-3 pt-4">
        @forelse ($books as $book)
            <x-siswa.spine :book="$book" />
        @empty
            @foreach ([10, 11, 9.5, 10.5, 9] as $height)
                <span class="w-11 shrink-0 rounded-t-sm border-2 border-b-0 border-dashed border-muted/50" style="height: {{ $height }}rem" aria-hidden="true"></span>
            @endforeach
            <p class="max-w-xs min-w-48 self-center pl-5 text-muted">{{ __('siswa.dashboard.shelf_empty') }}</p>
        @endforelse
    </div>
    <div class="h-3 rounded-sm bg-shelf" aria-hidden="true"></div>
</div>
