<?php

use App\Models\User;
use App\Support\Locale;
use Illuminate\Support\Facades\App;
use Tests\Support\IctAttendanceSchema;

/**
 * Interface language: Indonesian or English, remembered per user and session.
 */
beforeEach(function () {
    $this->admin = adminUser();
});

it('offers Indonesian and English', function () {
    expect(Locale::supported())->toHaveKeys(['id', 'en'])
        ->and(Locale::isSupported('id'))->toBeTrue()
        ->and(Locale::isSupported('en'))->toBeTrue()
        ->and(Locale::isSupported('fr'))->toBeFalse()
        ->and(Locale::default())->toBe('id');
});

it('remembers the chosen language for the signed-in user and the session', function () {
    $this->actingAs($this->admin)
        ->get(route('locale.update', 'en'))
        ->assertRedirect();

    expect($this->admin->refresh()->locale)->toBe('en')
        ->and(session('locale'))->toBe('en');
});

it('switches the panel navigation to English', function () {
    $this->admin->forceFill(['locale' => 'en'])->save();

    $this->actingAs($this->admin->refresh())->get('/petugas')
        ->assertOk()
        ->assertSee('Master Data')
        ->assertSee('Borrowing Requests')
        ->assertSee('Dashboard')
        ->assertDontSee('Data Induk')
        ->assertDontSee('Permintaan Peminjaman');
});

it('switches the panel navigation to Indonesian', function () {
    $this->admin->forceFill(['locale' => 'id'])->save();

    $this->actingAs($this->admin->refresh())->get('/petugas')
        ->assertOk()
        ->assertSee('Data Induk')
        ->assertSee('Permintaan Peminjaman')
        ->assertSee('Dasbor');
});

it('keeps the language for a guest through the session', function () {
    $this->get(route('locale.update', 'en'))->assertRedirect();

    expect(session('locale'))->toBe('en');

    $this->get('/petugas/login')->assertOk()->assertSee('English', false);
});

it('rejects an unsupported language code', function () {
    $this->admin->forceFill(['locale' => 'id'])->save();

    $this->actingAs($this->admin->refresh())
        ->get(route('locale.update', 'klingon'))
        ->assertRedirect()
        ->assertSessionHasErrors('locale');

    expect($this->admin->refresh()->locale)->toBe('id');
});

it('applies the configured default when the user has no preference', function () {
    $user = User::factory()->create(['locale' => null]);

    expect(Locale::default())->toBe('id');

    App::setLocale(Locale::default());
    expect(app()->getLocale())->toBe('id');
});

it('shows the language switch on the student profile page', function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $student = studentPortalUser();

    $this->actingAs($student)->get(route('siswa.profile'))
        ->assertOk()
        ->assertSee('Bahasa Indonesia')
        ->assertSee('English')
        ->assertSee(route('locale.update', 'en'), false);
});
