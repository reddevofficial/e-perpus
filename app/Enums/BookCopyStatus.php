<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum BookCopyStatus: string implements HasColor, HasIcon, HasLabel
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Lost = 'lost';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Maintenance => 'Maintenance',
            self::Lost => 'Lost',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Borrowed => 'warning',
            self::Maintenance => 'info',
            self::Lost => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Available => 'heroicon-o-check-circle',
            self::Borrowed => 'heroicon-o-arrow-right-circle',
            self::Maintenance => 'heroicon-o-wrench-screwdriver',
            self::Lost => 'heroicon-o-exclamation-triangle',
        };
    }

    /** Copies that staff may hand out. */
    public function isBorrowable(): bool
    {
        return $this === self::Available;
    }
}
