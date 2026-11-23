<?php

use App\Models\User;
use Filament\Facades\Filament;

it('redirects guests away from the admin panel', function () {
    $this->get('/petugas')->assertRedirect('/petugas/login');
});

it('allows an active administrator to enter the admin panel', function () {
    $admin = adminUser();

    expect($admin->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();

    $this->actingAs($admin)->get('/petugas')->assertOk();
});

it('serves the staff panel from /petugas instead of /admin', function () {
    expect(route('filament.admin.auth.login'))->toContain('/petugas/login');

    $this->get('/admin')->assertNotFound();
    $this->get('/admin/login')->assertNotFound();
});

it('denies admin panel access to a user without a library role', function () {
    $user = User::factory()->create(['is_active' => true]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    $this->actingAs($user)->get('/petugas')->assertForbidden();
});

it('denies admin panel access to inactive staff', function () {
    $admin = adminUser(['is_active' => false]);

    expect($admin->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    $this->actingAs($admin)->get('/petugas')->assertForbidden();
});

it('lets librarians run circulation but not system administration', function () {
    $librarian = librarianUser();

    $this->actingAs($librarian)->get('/petugas/borrowing-requests')->assertOk();
    $this->actingAs($librarian)->get('/petugas/loans')->assertOk();
    $this->actingAs($librarian)->get('/petugas/books')->assertOk();

    $this->actingAs($librarian)->get('/petugas/users')->assertForbidden();
    $this->actingAs($librarian)->get('/petugas/settings')->assertForbidden();
    $this->actingAs($librarian)->get('/petugas/activity-logs')->assertOk();
});

it('lets administrators manage users and settings', function () {
    $admin = adminUser();

    $this->actingAs($admin)->get('/petugas/users')->assertOk();
    $this->actingAs($admin)->get('/petugas/settings')->assertOk();
});

it('scanning happens on the protected request list, not a public page', function () {
    $this->get('/scanner')->assertNotFound();
    $this->get('/scanner/hardware')->assertNotFound();

    $this->get('/petugas/borrowing-requests')->assertRedirect(route('filament.admin.auth.login'));
});
