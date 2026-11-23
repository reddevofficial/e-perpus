<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Interface-language catalogue.
 *
 * The panel and the student portal can be used in Indonesian or English. The
 * list lives in `config('library.locales')` so adding a third language is a
 * config line, not a code change. Everything that accepts a locale from the
 * outside (route, session, user preference) must pass through `isSupported()`
 * so a stale or hand-crafted value can never reach `App::setLocale()`.
 */
class Locale
{
    /** @return array<string, string> code => label */
    public static function supported(): array
    {
        return config('library.locales', ['id' => 'Bahasa Indonesia']);
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(static::supported());
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && array_key_exists($locale, static::supported());
    }

    public static function default(): string
    {
        $configured = config('library.default_locale');

        return static::isSupported($configured) ? $configured : (static::codes()[0] ?? 'en');
    }

    public static function current(): string
    {
        return App::getLocale();
    }

    public static function label(?string $locale = null): string
    {
        $locale ??= static::current();

        return static::supported()[$locale] ?? $locale;
    }

    public static function apply(string $locale): void
    {
        if (! static::isSupported($locale)) {
            return;
        }

        App::setLocale($locale);
    }
}
