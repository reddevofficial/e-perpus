<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('fields.name'))
                    ->description(fn (User $record): ?string => filled($record->nipd) ? __('fields.nipd').' '.$record->nipd : null)
                    ->searchable(['name', 'nipd'])
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('fields.email_address'))
                    ->searchable()
                    ->placeholder(__('fields.nipd_login'))
                    ->copyable(),
                TextColumn::make('roles.name')
                    ->badge()
                    ->label(__('fields.roles')),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('fields.active')),
                TextColumn::make('last_login_at')
                    ->label(__('fields.last_sign_in'))
                    ->dateTime()
                    ->placeholder(__('fields.never'))
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('fields.created_at'))
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder(__('fields.search_users'))
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->label(__('fields.role')),
                SelectFilter::make('is_active')
                    ->options([1 => __('fields.active'), 0 => __('fields.inactive')])
                    ->label(__('fields.status')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                CreateAction::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
