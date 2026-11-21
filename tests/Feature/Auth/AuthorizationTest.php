<?php

use App\Models\User;
use Filament\Facades\Filament;

it('redirects guests away from the admin panel', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('allows an active administrator to enter the admin panel', function () {
    $admin = adminUser();

    expect($admin->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();

    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('denies admin panel access to a user without a library role', function () {
    $user = User::factory()->create(['is_active' => true]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('denies admin panel access to inactive staff', function () {
    $admin = adminUser(['is_active' => false]);

    expect($admin->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    $this->actingAs($admin)->get('/admin')->assertForbidden();
});

it('lets librarians run circulation but not system administration', function () {
    $librarian = librarianUser();

    $this->actingAs($librarian)->get('/admin/borrowing-requests')->assertOk();
    $this->actingAs($librarian)->get('/admin/loans')->assertOk();
    $this->actingAs($librarian)->get('/admin/books')->assertOk();

    $this->actingAs($librarian)->get('/admin/users')->assertForbidden();
    $this->actingAs($librarian)->get('/admin/settings')->assertForbidden();
    $this->actingAs($librarian)->get('/admin/activity-logs')->assertOk();
});

it('lets administrators manage users and settings', function () {
    $admin = adminUser();

    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/settings')->assertOk();
    $this->actingAs($admin)->get('/admin/scanner-devices')->assertOk();
});

it('keeps the scanner page public for pairing but protects scans', function () {
    $this->get('/scanner')->assertOk()->assertSee('Pair this tablet');

    $this->postJson('/scanner/scan', ['uuid' => 'not-a-uuid'])->assertStatus(419);
});
