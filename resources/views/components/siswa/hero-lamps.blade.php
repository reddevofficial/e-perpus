{{-- Reading lamps and open books hung above the greeting. Takes only the height left over in its column:
     the strings run off the top edge, and with too little room nothing is drawn. --}}
<div {{ $attributes->merge(['class' => 'min-h-0 grow basis-0 overflow-hidden [container-type:size]']) }} aria-hidden="true">
    <div class="hidden h-full items-end justify-between px-8 [@container(height>=3.5rem)]:flex">
        @foreach ([['lamp', 'mb-2'], ['book', 'mb-6', 'fill-spine-coral'], ['lamp', 'mb-4'], ['book', 'mb-1', 'fill-spine-mint'], ['lamp', 'mb-6'], ['book', 'mb-3', 'fill-spine-mustard'], ['lamp', 'mb-1']] as $hanging)
            <div class="flex shrink-0 origin-top flex-col items-center motion-safe:animate-dangle {{ $hanging[1] }}" style="--i: {{ $loop->index }}">
                <span class="h-80 w-0.5 bg-brand-200/40"></span>
                @if ($hanging[0] === 'lamp')
                    <svg viewBox="0 0 44 30" class="h-7.5 w-11">
                        <path class="fill-spine-cream" d="M14 20h16v3l-4 6h-8l-4-6z" />
                        <path class="fill-spine-mustard" d="M18 0h8v5l18 15H0L18 5z" />
                    </svg>
                @else
                    <svg viewBox="0 0 48 28" class="h-7 w-12">
                        <path class="{{ $hanging[2] }}" d="M24 7L2 1 0 19l24 9 24-9L46 1z" />
                        <path class="fill-white" d="M24 6L5 0 3 15l21 9z" />
                        <path class="fill-brand-100" d="M24 6l19-6 2 15-21 9z" />
                    </svg>
                @endif
            </div>
        @endforeach
    </div>
</div>
