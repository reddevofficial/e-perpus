<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Desk fallback for the card scanner.
 *
 * Staff scan or paste the UUID of the card into a field and continue exactly
 * like a direct scan. Only for pages that use the ScansStudentCards concern.
 */
class StudentCardAction
{
    public static function make(string $label, string $permission): Action
    {
        return Action::make('createFromCard')
            ->label($label)
            ->icon('heroicon-o-qr-code')
            ->extraAttributes(['class' => 'ep-create'])
            ->visible(fn () => Auth::user()?->can($permission) ?? false)
            ->modalHeading(__('fields.enter_student_card'))
            ->modalDescription(__('fields.hint_scan_or_paste_the_card_uuid'))
            ->modalSubmitActionLabel(__('fields.continue'))
            ->schema([
                TextInput::make('uuid')
                    ->label(__('fields.student_card_uuid'))
                    ->required()
                    ->maxLength(36)
                    ->regex('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i')
                    ->validationMessages([
                        'regex' => 'Kode QR tidak berisi UUID siswa yang valid.',
                    ])
                    ->placeholder('9f1b7a10-1111-4a1b-8c1a-000000000101')
                    ->helperText(__('fields.hint_printed_on_the_student_card_the_student_must_exist_and')),
            ])
            ->action(fn (array $data, Component $livewire) => $livewire->scan((string) $data['uuid']));
    }
}
