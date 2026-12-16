<?php

namespace App\Filament\Pages\Students;

use App\Enums\BorrowingRequestStatus;
use App\Enums\LoanStatus;
use App\Models\Attendance\AttendanceStudent;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Services\Reporting\OverdueSummaryService;
use App\Services\Student\StudentLookupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/**
 * Read-only student directory.
 *
 * The listed identity comes straight from the ICT Project attendance database
 * (config/absensi.php mapping) and is never copied into E-Perpus. Borrowing
 * figures shown in the detail modal come from E-Perpus' own loan tables.
 */
class StudentDirectory extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.students.directory';

    protected ?string $subheading = 'Daftar hanya-baca, dibaca langsung dari database absensi sekolah (ICT Project).';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationGroup(): ?string
    {
        return __('panel.groups.master_data');
    }

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('panel.nav.students');
    }

    protected static ?string $title = 'Data Siswa';

    protected static ?string $slug = 'students';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('students.view') ?? false;
    }

    public function table(Table $table): Table
    {
        $service = app(StudentLookupService::class);

        return $table
            ->query(fn () => $service->query()->orderBy('name'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('fields.student'))
                    ->weight('medium')
                    ->description(fn (AttendanceStudent $record) => collect([
                        $record->student_number,
                        $record->class,
                    ])->filter()->implode(' · ') ?: '—'),
                TextColumn::make('student_number')
                    ->label(__('fields.student_number'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('class')
                    ->label(__('fields.class'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('birth_date')
                    ->label(__('fields.date_of_birth'))
                    ->date('d M Y')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('is_active')
                    ->label(__('fields.attendance_status'))
                    ->state(fn (AttendanceStudent $record) => $service->isRowActive($record) ? 'active' : 'inactive')
                    ->formatStateUsing(fn (string $state) => $state === 'active' ? __('fields.active') : __('fields.inactive'))
                    ->badge()
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('uuid')
                    ->label(__('fields.card_uuid'))
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->fontFamily('mono'),
            ])
            ->filters([
                Filter::make('search')
                    ->label(__('fields.search'))
                    ->form([
                        TextInput::make('term')
                            ->label(__('fields.name_student_number_or_card_uuid'))
                            ->placeholder(__('fields.type_to_search')),
                    ])
                    ->query(fn ($query, array $data) => $service->applySearch($query, (string) ($data['term'] ?? '')))
                    ->indicateUsing(fn (array $data) => filled($data['term'] ?? null)
                        ? 'Cari: '.$data['term']
                        : null),
                SelectFilter::make('class')
                    ->label(__('fields.class'))
                    ->searchable()
                    ->options(fn () => $service->classOptions())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $service->applyClassFilter($query, (string) $data['value'])
                        : $query),
                SelectFilter::make('status')
                    ->label(__('fields.attendance_status'))
                    ->options([
                        'active' => __('fields.active'),
                        'inactive' => __('fields.inactive'),
                    ])
                    ->visible(fn () => $service->hasActiveColumn())
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'active' => $service->applyActiveFilter($query, true),
                        'inactive' => $service->applyActiveFilter($query, false),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(__('fields.detail'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (AttendanceStudent $record) => $record->name)
                    ->modalDescription(__('fields.hint_identity_is_read_live_from_the_attendance_database_borr'))
                    ->modalContent(fn (AttendanceStudent $record) => view('filament.pages.students.detail', [
                        'student' => $record,
                        'isActive' => $service->isRowActive($record),
                        'detail' => $this->detail($record->uuid),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('fields.close'))
                    ->modalWidth('3xl'),
            ])
            ->emptyStateHeading(__('fields.hint_no_students_found'))
            ->emptyStateDescription(fn () => $service->isAvailable()
                ? 'Tidak ada siswa yang cocok dengan pencarian atau filter saat ini.'
                : 'Database absensi tidak dapat dihubungi saat ini. Periksa pengaturan koneksi absensi.')
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->striped();
    }

    /**
     * E-Perpus side borrowing figures for one student.
     *
     * @return array{total: int, active: int, overdue: int, pending_requests: int, recent: Collection<int, Loan>}
     */
    public function detail(string $uuid): array
    {
        return [
            'total' => Loan::query()->where('student_uuid', $uuid)->count(),
            'active' => Loan::query()
                ->where('student_uuid', $uuid)
                ->where('status', LoanStatus::Active)
                ->count(),
            'overdue' => app(OverdueSummaryService::class)
                ->queryForStudent($uuid)
                ->count(),
            'pending_requests' => BorrowingRequest::query()
                ->where('student_uuid', $uuid)
                ->where('status', BorrowingRequestStatus::Pending)
                ->count(),
            'recent' => Loan::query()
                ->where('student_uuid', $uuid)
                ->withCount('items')
                ->orderByDesc('borrowed_at')
                ->limit(10)
                ->get(),
        ];
    }
}
