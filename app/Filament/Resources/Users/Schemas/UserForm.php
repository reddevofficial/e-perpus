<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('fields.account'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('fields.name'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label(__('fields.email_address'))
                            ->email()
                            ->required(fn ($record) => ! $record?->isStudent())
                            ->unique(ignoreRecord: true)
                            ->helperText(__('fields.hint_staff_accounts_only_students_sign_in_with_their_nipd_an')),
                        TextInput::make('password')
                            ->label(__('fields.password'))
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn ($state) => filled($state))
                            ->helperText(fn (string $operation) => $operation === 'edit'
                                ? 'Kosongkan untuk mempertahankan password saat ini.'
                                : null)
                            ->columnSpan(1),
                        Select::make('roles')
                            ->label(__('fields.roles'))
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->required()
                            ->helperText(__('fields.hint_administrator_full_access_librarian_circulation_and_col')),
                        Toggle::make('is_active')
                            ->label(__('fields.can_sign_in'))
                            ->default(true)
                            ->required(),
                    ]),
            ]);
    }
}
