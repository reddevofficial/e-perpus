<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The same monogram as the student area. Drawn here instead of by Filament's
 * default provider, which sends the initials to ui-avatars.com.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initials = Str::of(Filament::getNameForDefaultAvatar($record))
            ->squish()
            ->explode(' ')
            ->map(fn (string $part): string => (string) preg_replace('/[^\pL\pN]/u', '', Str::substr($part, 0, 1)))
            ->filter()
            ->take(2)
            ->implode('');

        $letters = e(Str::upper($initials === '' ? '?' : $initials));

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#ccfbf1"/>'
            .'<text x="20" y="25.5" text-anchor="middle" font-family="Instrument Sans,system-ui,sans-serif" font-size="15" font-weight="600" fill="#0f766e">'
            .$letters.'</text></svg>',
        );
    }
}
