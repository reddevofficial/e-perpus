<?php

namespace App\Filament\Resources\Authors\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AuthorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('fields.name'))
                    ->required()
                    ->maxLength(150)
                    ->unique(ignoreRecord: true),
                Textarea::make('bio')
                    ->label(__('fields.bio'))
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
