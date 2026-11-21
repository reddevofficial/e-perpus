<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Human readable reference numbers for circulation documents.
 *
 * A date prefix supports daily searching while a ULID suffix guarantees
 * uniqueness without a dedicated sequence table. Collisions are practically
 * impossible and are still protected by unique database indexes.
 */
final class ReferenceNumber
{
    public static function make(string $prefix): string
    {
        return sprintf(
            '%s-%s-%s',
            strtoupper($prefix),
            now()->format('Ymd'),
            substr(strtoupper((string) Str::ulid()), -10),
        );
    }

    public static function request(): string
    {
        return self::make('REQ');
    }

    public static function loan(): string
    {
        return self::make('LN');
    }
}
