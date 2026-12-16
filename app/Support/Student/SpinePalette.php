<?php

namespace App\Support\Student;

/**
 * Book-spine colours of the student area, taken from the shelf illustration.
 * The same id always gets the same colour, so a book without a cover looks the
 * same in the catalogue, on the dashboard and on the student's own shelf.
 */
final class SpinePalette
{
    /**
     * Full class names, so Tailwind finds them. Every pair is at least 4.5:1.
     *
     * @var list<string>
     */
    private const SPINES = [
        'bg-spine-maroon text-white',
        'bg-spine-mustard text-ink',
        'bg-spine-navy text-white',
        'bg-spine-mint text-ink',
        'bg-spine-coral text-white',
        'bg-spine-cream text-ink',
        'bg-spine-forest text-white',
    ];

    public static function for(?int $id): string
    {
        return self::SPINES[abs((int) $id) % count(self::SPINES)];
    }
}
