{{--
    Interface-language links for the panel login screen.

    Guests have no user row yet, so the choice is kept in the session and applied
    by SetLocale on the next request.
--}}
<div class="mt-6 flex flex-wrap items-center justify-center gap-2 text-sm">
    <span class="text-gray-500 dark:text-gray-400">{{ __('panel.language') }}:</span>

    @foreach (\App\Support\Locale::supported() as $code => $label)
        @php($active = app()->getLocale() === $code)

        <a href="{{ route('locale.update', $code) }}"
           @if ($active) aria-current="true" @endif
           @class([
               'rounded-full px-3 py-1 font-medium transition',
               'bg-primary-600 text-white' => $active,
               'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10' => ! $active,
           ])>
            {{ $label }}
        </a>
    @endforeach
</div>
