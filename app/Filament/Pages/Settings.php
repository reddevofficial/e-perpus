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

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Library Settings';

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
            'block_overdue' => $values['borrowing.block_when_overdue'] ?? config('library.borrowing.block_when_overdue'),
            'multiple_same_title' => $values['borrowing.allow_multiple_copies_same_book'] ?? config('library.borrowing.allow_multiple_copies_same_book'),
            'scanner_reset' => $values['scanner.auto_reset_seconds'] ?? config('library.scanner.auto_reset_seconds'),
            'scanner_duplicate' => $values['scanner.duplicate_window_seconds'] ?? config('library.scanner.duplicate_window_seconds'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Library identity')
                    ->description('Shown in the admin panel and on the tablet scanner.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('library_name')->label('Library name')->required()->maxLength(100),
                        TextInput::make('library_school')->label('School name')->required()->maxLength(150),
                        TextInput::make('library_tagline')->label('Tagline')->maxLength(150)->columnSpanFull(),
                    ]),
                Section::make('Borrowing rules')
                    ->columns(2)
                    ->schema([
                        TextInput::make('max_books')
                            ->label('Maximum copies per student')
                            ->numeric()->minValue(1)->maxValue(20)->required(),
                        TextInput::make('loan_days')
                            ->label('Loan duration (days)')
                            ->numeric()->minValue(1)->maxValue(90)->required(),
                        TextInput::make('max_pending')
                            ->label('Maximum pending requests per student')
                            ->numeric()->minValue(1)->maxValue(5)->required(),
                        Toggle::make('block_overdue')
                            ->label('Block new borrowing while a student has overdue books')
                            ->default(true),
                        Toggle::make('multiple_same_title')
                            ->label('Allow multiple copies of the same title in one loan')
                            ->default(false),
                    ]),
                Section::make('Scanner behaviour')
                    ->columns(2)
                    ->schema([
                        TextInput::make('scanner_reset')
                            ->label('Auto reset delay (seconds)')
                            ->numeric()->minValue(3)->maxValue(60)->required(),
                        TextInput::make('scanner_duplicate')
                            ->label('Duplicate read window (seconds)')
                            ->numeric()->minValue(1)->maxValue(60)->required(),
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
            'borrowing.block_when_overdue' => (bool) $data['block_overdue'],
            'borrowing.allow_multiple_copies_same_book' => (bool) $data['multiple_same_title'],
            'scanner.auto_reset_seconds' => (int) $data['scanner_reset'],
            'scanner.duplicate_window_seconds' => (int) $data['scanner_duplicate'],
        ];

        foreach ($map as $key => $value) {
            $settings->set($key, $value);
        }

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->body('New borrowing and scanner rules apply immediately.')
            ->send();
    }
}
