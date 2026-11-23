<?php

use App\Models\User;
use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Student photo on /siswa/profil.
 *
 * Two sources are supported, in this order:
 *  1. `murid.image_path` (already read through the read-only connection) plus
 *     `absensi.photo_base_url` — no HTTP call;
 *  2. the attendance website's read-only library API (Sanctum token).
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
    Cache::flush();

    config([
        'absensi.photo_base_url' => null,
        'absensi.api.enabled' => false,
        'absensi.api.base_url' => 'https://absensi.example.test/api/v1/library',
        'absensi.api.token' => null,
        'absensi.api.timeout' => 2,
    ]);
});

function studentWithPhoto(?string $path): User
{
    DB::connection('absensi')->table('murid')
        ->where('uuid', IctAttendanceSchema::ACTIVE_UUID)
        ->update(['image_path' => $path]);

    Cache::flush();

    return app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
}

it('builds the photo url from the attendance path without any http call', function () {
    Http::fake();
    config(['absensi.photo_base_url' => 'https://absensi.example.test']);

    $user = studentWithPhoto('murid/xi-tki/siswa-1234.png');

    $html = Livewire::actingAs($user)->test('siswa.profile')
        ->assertOk()
        ->assertSee('https://absensi.example.test/storage/murid/xi-tki/siswa-1234.png', false)
        ->assertSee('alt="Foto Ayu Lestari"', false)
        ->html();

    expect($html)->toContain('object-cover');
    Http::assertNothingSent();
});

it('keeps a full absolute url from the attendance path as-is', function () {
    Http::fake();
    config(['absensi.photo_base_url' => 'https://absensi.example.test']);

    $user = studentWithPhoto('https://cdn.example.test/foto/1234.jpg');

    Livewire::actingAs($user)->test('siswa.profile')
        ->assertSee('https://cdn.example.test/foto/1234.jpg', false);
});

it('falls back to the initials monogram when no photo exists', function () {
    Http::fake();
    config(['absensi.photo_base_url' => 'https://absensi.example.test']);

    $user = studentWithPhoto(null);

    $html = Livewire::actingAs($user)->test('siswa.profile')
        ->assertOk()
        ->assertSee('Ayu Lestari')
        ->assertDontSee('/storage/', false)
        ->html();

    expect($html)->toContain('>AL</span>');
});

it('uses the attendance api when no base url is configured', function () {
    config([
        'absensi.api.enabled' => true,
        'absensi.api.token' => 'test-token-with-library-read',
    ]);

    Http::fake([
        'absensi.example.test/api/v1/library/students/*' => Http::response([
            'success' => true,
            'data' => ['photo_url' => 'https://absensi.example.test/storage/murid/api-foto.jpg'],
        ]),
    ]);

    $user = studentWithPhoto(null);

    Livewire::actingAs($user)->test('siswa.profile')
        ->assertSee('https://absensi.example.test/storage/murid/api-foto.jpg', false);

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token-with-library-read')
        && str_contains($request->url(), '/students/'.IctAttendanceSchema::ACTIVE_UUID));
});

it('caches the api answer so the profile does not call the api twice', function () {
    config([
        'absensi.api.enabled' => true,
        'absensi.api.token' => 'test-token-with-library-read',
        'absensi.api.cache_ttl' => 600,
    ]);

    Http::fake([
        'absensi.example.test/api/v1/library/students/*' => Http::response([
            'success' => true,
            'data' => ['photo_url' => 'https://absensi.example.test/storage/murid/api-foto.jpg'],
        ]),
    ]);

    $user = studentWithPhoto(null);

    Livewire::actingAs($user)->test('siswa.profile');
    Livewire::actingAs($user)->test('siswa.profile');

    Http::assertSentCount(1);
});

it('survives an api failure and shows the monogram instead', function () {
    config([
        'absensi.api.enabled' => true,
        'absensi.api.token' => 'test-token-with-library-read',
    ]);

    Http::fake([
        'absensi.example.test/*' => fn () => throw new ConnectionException('timeout'),
    ]);

    $user = studentWithPhoto(null);

    Livewire::actingAs($user)->test('siswa.profile')
        ->assertOk()
        ->assertSee('Ayu Lestari')
        ->assertDontSee('Foto Ayu Lestari');
});

it('rejects unsafe photo urls from the api', function () {
    config([
        'absensi.api.enabled' => true,
        'absensi.api.token' => 'test-token-with-library-read',
    ]);

    Http::fake([
        'absensi.example.test/api/v1/library/students/*' => Http::response([
            'success' => true,
            'data' => ['photo_url' => 'javascript:alert(1)'],
        ]),
    ]);

    $user = studentWithPhoto(null);

    Livewire::actingAs($user)->test('siswa.profile')
        ->assertOk()
        ->assertDontSee('javascript:alert', false);
});

it('never exposes the api token in the page', function () {
    config([
        'absensi.api.enabled' => true,
        'absensi.api.token' => 'secret-library-token-value',
    ]);

    Http::fake(['absensi.example.test/*' => Http::response(['success' => true, 'data' => ['photo_url' => null]])]);

    $user = studentWithPhoto(null);

    Livewire::actingAs($user)->test('siswa.profile')
        ->assertDontSee('secret-library-token-value');
});

it('stays inert when nothing is configured', function () {
    Http::fake();

    $user = studentWithPhoto('murid/xi-tki/siswa-1234.png');

    $service = app(StudentPhotoService::class);

    expect($service->enabled())->toBeFalse()
        ->and($service->urlFor(IctAttendanceSchema::ACTIVE_UUID, '0051234501', 'murid/xi-tki/siswa-1234.png'))->toBeNull();

    Http::assertNothingSent();
});

it('shows the photo in the header chip and hides the student card', function () {
    config(['absensi.photo_base_url' => 'https://absensi.example.test']);
    $user = studentWithPhoto('murid/xi-tki/siswa-1234.png');

    $this->actingAs($user)
        ->get(route('siswa.profile'))
        ->assertOk()
        ->assertSee('Buka profil')
        ->assertSee('https://absensi.example.test/storage/murid/xi-tki/siswa-1234.png', false)
        ->assertDontSee('Kartu pelajar')
        ->assertDontSee('student_uuid', false);
});

it('falls back to initials in the header when there is no photo', function () {
    config(['absensi.photo_base_url' => 'https://absensi.example.test']);
    $user = studentWithPhoto(null);

    $this->actingAs($user)
        ->get(route('siswa.profile'))
        ->assertOk()
        ->assertSee('Buka profil')
        ->assertSee('Ayu Lestari')
        ->assertDontSee('/storage/', false);
});
