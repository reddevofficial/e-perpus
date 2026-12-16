<?php

use App\Filament\Pages\Students\StudentDirectory;
use App\Models\Attendance\AttendanceStudent;
use App\Models\User;
use App\Services\Student\StudentLookupService;
use App\Support\Roles;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Read-only student directory (Master Data > Students).
 *
 * Identity rows come from the attendance schema shape; borrowing figures come
 * from E-Perpus' own tables. The live school database is never touched.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    IctAttendanceSchema::addStudentInClass(
        '4f1b7a10-1111-4a1b-8c1a-000000000104',
        'Dewi Anggraini',
        '0051234564',
        'X',
        'AKL',
        '2',
    );
});

it('shows the read-only student directory to a librarian', function () {
    $this->actingAs(librarianUser())
        ->get(StudentDirectory::getUrl())
        ->assertOk()
        ->assertSee(__('panel.nav.students'))
        ->assertSee('Ayu Lestari')
        ->assertSee('Dewi Anggraini')
        ->assertSee('XI TKI 1')
        ->assertSee('X AKL 2')
        ->assertSee(__('fields.attendance_status'))
        ->assertSee(__('fields.date_of_birth'))
        ->assertSee('15 Mar 2010')
        ->assertSee('tidak disalin');
});

it('denies the directory to users without the students.view permission', function () {
    $user = User::factory()->create();
    $user->assignRole(Roles::Librarian);
    $user->revokePermissionTo('students.view');

    $this->actingAs($user)
        ->get(StudentDirectory::getUrl())
        ->assertForbidden();
});

it('never lists soft-deleted students in the directory query', function () {
    $uuids = app(StudentLookupService::class)->query()->pluck('uuid')->all();

    expect($uuids)->toContain(IctAttendanceSchema::ACTIVE_UUID)
        ->and($uuids)->toContain(IctAttendanceSchema::INACTIVE_UUID)
        ->and($uuids)->not->toContain(IctAttendanceSchema::DELETED_UUID);
});

it('filters the directory by name, student number and card UUID', function () {
    $service = app(StudentLookupService::class);

    expect($service->applySearch($service->query(), 'Ayu')->pluck('uuid')->all())
        ->toBe([IctAttendanceSchema::ACTIVE_UUID]);

    expect($service->applySearch($service->query(), '0051234564')->pluck('uuid')->all())
        ->toBe(['4f1b7a10-1111-4a1b-8c1a-000000000104']);

    expect($service->applySearch($service->query(), 'c1a-000000000104')->count())->toBe(1);
});

it('filters the directory by composed class name', function () {
    $service = app(StudentLookupService::class);

    expect($service->classOptions())->toHaveKeys(['XI TKI 1', 'X AKL 2']);

    expect($service->applyClassFilter($service->query(), 'X AKL 2')->pluck('uuid')->all())
        ->toBe(['4f1b7a10-1111-4a1b-8c1a-000000000104']);
});

it('filters the directory by attendance status', function () {
    $service = app(StudentLookupService::class);

    expect($service->applyActiveFilter($service->query(), true)->pluck('uuid')->all())
        ->toEqualCanonicalizing([IctAttendanceSchema::ACTIVE_UUID, '4f1b7a10-1111-4a1b-8c1a-000000000104']);

    expect($service->applyActiveFilter($service->query(), false)->pluck('uuid')->all())
        ->toBe([IctAttendanceSchema::INACTIVE_UUID]);
});

it('loads a single directory row for the detail modal', function () {
    $service = app(StudentLookupService::class);

    expect($service->findRow(IctAttendanceSchema::ACTIVE_UUID))
        ->not->toBeNull()
        ->and($service->findRow(IctAttendanceSchema::ACTIVE_UUID)->name)->toBe('Ayu Lestari')
        ->and($service->findRow(IctAttendanceSchema::ACTIVE_UUID)->class)->toBe('XI TKI 1')
        ->and($service->isRowActive($service->findRow(IctAttendanceSchema::INACTIVE_UUID)))->toBeFalse()
        ->and($service->findRow('not-a-uuid'))->toBeNull();
});

it('reports E-Perpus borrowing figures for one student in the detail modal', function () {
    $this->actingAs(adminUser());

    $loan = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);

    $detail = Livewire::test(StudentDirectory::class)->instance()->detail(IctAttendanceSchema::ACTIVE_UUID);

    expect($detail['total'])->toBe(1)
        ->and($detail['active'])->toBe(1)
        ->and($detail['overdue'])->toBe(0)
        ->and($detail['pending_requests'])->toBe(0)
        ->and($detail['recent']->pluck('uuid')->all())->toBe([$loan->uuid]);
});

it('marks the attendance student model as read-only', function () {
    $student = app(StudentLookupService::class)->query()->firstOrFail();

    expect($student)->toBeInstanceOf(AttendanceStudent::class);

    expect(fn () => $student->save())->toThrow(LogicException::class)
        ->and(fn () => $student->delete())->toThrow(LogicException::class);
});

it('never writes to the attendance database from the directory', function () {
    $before = DB::connection('absensi')->table('murid')->count();

    $this->actingAs(adminUser())->get(StudentDirectory::getUrl())->assertOk();

    expect(DB::connection('absensi')->table('murid')->count())->toBe($before);
});

it('opens the detail modal with identity and borrowing figures', function () {
    $this->actingAs(adminUser());

    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);

    $student = app(StudentLookupService::class)->query()
        ->where('uuid', IctAttendanceSchema::ACTIVE_UUID)
        ->firstOrFail();

    Livewire::test(StudentDirectory::class)
        ->mountAction(TestAction::make('view')->table($student))
        ->assertSuccessful()
        ->assertMountedActionModalSee('Ayu Lestari')
        ->assertMountedActionModalSee('XI TKI 1')
        ->assertMountedActionModalSee('Identitas (database absensi)')
        ->assertMountedActionModalSee('Peminjaman di E-Perpus');
});
