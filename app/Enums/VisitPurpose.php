<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum VisitPurpose: string implements HasColor, HasIcon, HasLabel
{
    case Visit = 'visit';
    case Borrow = 'borrow';

    public function getLabel(): string
    {
        return __('enum.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Visit => 'info',
            self::Borrow => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Visit => 'heroicon-o-user',
            self::Borrow => 'heroicon-o-book-open',
        };
    }
}
