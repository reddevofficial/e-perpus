<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('fields.category_name'))
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->live(onBlur: true),
                TextInput::make('slug')
                    ->label(__('fields.slug'))
                    ->maxLength(120)
                    ->unique(ignoreRecord: true)
                    ->helperText(__('fields.hint_leave_blank_to_generate_automatically_from_the_name')),
                Textarea::make('description')
                    ->label(__('fields.description'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
