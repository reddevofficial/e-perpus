<?php

namespace App\Filament\Pages;

use App\Services\Settings\SettingsService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Pengaturan Perpustakaan';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.view') ?? false;
    }

    public function mount(SettingsService $settings): void
    {
        $values = $settings->all();

        $this->form->fill([
            'library_name' => $values['library.name'] ?? config('library.name'),
            'library_school' => $values['library.school'] ?? config('library.school'),
            'library_tagline' => $values['library.tagline'] ?? config('library.tagline'),
            'max_books' => $values['borrowing.max_books_per_student'] ?? config('library.borrowing.max_books_per_student'),
            'loan_days' => $values['borrowing.loan_duration_days'] ?? config('library.borrowing.loan_duration_days'),
            'max_pending' => $values['borrowing.max_pending_requests'] ?? config('library.borrowing.max_pending_requests'),
            'pending_ttl' => $values['borrowing.pending_request_ttl_minutes'] ?? config('library.borrowing.pending_request_ttl_minutes'),
            'block_overdue' => $values['borrowing.block_when_overdue'] ?? config('library.borrowing.block_when_overdue'),
            'multiple_same_title' => $values['borrowing.allow_multiple_copies_same_book'] ?? config('library.borrowing.allow_multiple_copies_same_book'),
            'scanner_scans' => $values['scanner.scans_per_minute'] ?? config('library.scanner.scans_per_minute'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('fields.library_identity'))
                    ->description(__('fields.hint_shown_in_the_admin_panel'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('library_name')->label(__('fields.library_name'))->required()->maxLength(100),
                        TextInput::make('library_school')->label(__('fields.school_name'))->required()->maxLength(150),
                        TextInput::make('library_tagline')->label(__('fields.tagline'))->maxLength(150)->columnSpanFull(),
                    ]),
                Section::make(__('fields.borrowing_rules'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('max_books')
                            ->label(__('fields.maximum_copies_per_student'))
                            ->numeric()->minValue(1)->maxValue(20)->required(),
                        TextInput::make('loan_days')
                            ->label(__('fields.loan_duration_days'))
                            ->numeric()->minValue(1)->maxValue(90)->required(),
                        TextInput::make('max_pending')
                            ->label(__('fields.maximum_pending_requests_per_student'))
                            ->numeric()->minValue(1)->maxValue(5)->required(),
                        TextInput::make('pending_ttl')
                            ->label(__('fields.pending_request_lifetime_minutes'))
                            ->numeric()->minValue(0)->maxValue(1440)->required()
                            ->helperText(__('fields.hint_unprocessed_scans_older_than_this_are_cancelled_automat')),
                        Toggle::make('block_overdue')
                            ->label(__('fields.block_new_borrowing_while_a_student_has_overdue_books'))
                            ->default(false),
                        Toggle::make('multiple_same_title')
                            ->label(__('fields.allow_multiple_copies_of_the_same_title_in_one_loan'))
                            ->default(false),
                    ]),
                Section::make(__('fields.card_scanning'))
                    ->description(__('fields.hint_card_scans_received_on_the_borrowing_requests_page'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('scanner_scans')
                            ->label(__('fields.maximum_scans_per_minute'))
                            ->helperText(__('fields.hint_protects_the_desk_from_a_scanner_stuck_on_repeat'))
                            ->numeric()->minValue(1)->maxValue(120)->required(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $data = $this->form->getState();

        $map = [
            'library.name' => (string) $data['library_name'],
            'library.school' => (string) $data['library_school'],
            'library.tagline' => (string) ($data['library_tagline'] ?? ''),
            'borrowing.max_books_per_student' => (int) $data['max_books'],
            'borrowing.loan_duration_days' => (int) $data['loan_days'],
            'borrowing.max_pending_requests' => (int) $data['max_pending'],
            'borrowing.pending_request_ttl_minutes' => (int) $data['pending_ttl'],
            'borrowing.block_when_overdue' => (bool) $data['block_overdue'],
            'borrowing.allow_multiple_copies_same_book' => (bool) $data['multiple_same_title'],
            'scanner.scans_per_minute' => (int) $data['scanner_scans'],
        ];

        foreach ($map as $key => $value) {
            $settings->set($key, $value);
        }

        Notification::make()
            ->success()
            ->title('Pengaturan disimpan')
            ->body('Aturan peminjaman dan pemindaian baru langsung berlaku.')
            ->send();
    }
}
