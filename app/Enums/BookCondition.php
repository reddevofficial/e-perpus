<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookCondition: string implements HasColor, HasLabel
{
    case Good = 'good';
    case Fair = 'fair';
    case Damaged = 'damaged';

    public function getLabel(): string
    {
        return match ($this) {
            self::Good => 'Good',
            self::Fair => 'Fair',
            self::Damaged => 'Damaged',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::Fair => 'warning',
            self::Damaged => 'danger',
        };
    }

    /** Damaged copies are moved to maintenance instead of being re-shelved. */
    public function requiresMaintenance(): bool
    {
        return $this === self::Damaged;
    }
}
