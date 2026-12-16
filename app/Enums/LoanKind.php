<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * General loans share one limit per student. Textbook loans (buku paket) are
 * compulsory and limited by the textbooks of the student's class instead.
 */
enum LoanKind: string implements HasColor, HasLabel
{
    case General = 'general';
    case Textbook = 'textbook';

    public function getLabel(): string
    {
        return __('enum.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::General => 'gray',
            self::Textbook => 'primary',
        };
    }
}
