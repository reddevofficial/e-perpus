<?php

use App\Enums\VisitPurpose;
use App\Filament\Resources\Visits\Pages\ListVisits;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\User;
use App\Models\Visit;
use Livewire\Livewire;

beforeEach(function () {
    // Mid month, so yesterday is always in the same month.
    $this->travelTo(now()->setDate(2026, 12, 17)->setTime(10, 0));
    $this->actingAs(librarianUser());

    $this->today = Visit::factory()->create();
    $this->yesterday = Visit::factory()->on(now()->subDay())->create();
    $this->lastMonth = Visit::factory()->on(now()->subMonth())->create();
});

it('shows the visitors of today first', function () {
    Livewire::test(ListVisits::class)
        ->assertCanSeeTableRecords([$this->today])
        ->assertCanNotSeeTableRecords([$this->yesterday, $this->lastMonth])
        ->assertSee(['Jam datang', '10:00', 'Berkunjung']);
});

it('filters on the current month', function () {
    Livewire::test(ListVisits::class)
        ->filterTable('period', ['period' => 'month'])
        ->assertCanSeeTableRecords([$this->today, $this->yesterday])
        ->assertCanNotSeeTableRecords([$this->lastMonth]);
});

it('filters on a date range including both ends', function () {
    Livewire::test(ListVisits::class)
        ->filterTable('period', ['period' => 'range', 'from' => '2026-11-17', 'until' => '2026-12-16'])
        ->assertCanSeeTableRecords([$this->lastMonth, $this->yesterday])
        ->assertCanNotSeeTableRecords([$this->today])
        ->filterTable('period', ['period' => 'range', 'from' => '2026-12-16', 'until' => null])
        ->assertCanSeeTableRecords([$this->yesterday, $this->today])
        ->assertCanNotSeeTableRecords([$this->lastMonth]);
});

it('shows every visit without a period', function () {
    Livewire::test(ListVisits::class)
        ->filterTable('period', ['period' => null])
        ->assertCanSeeTableRecords([$this->today, $this->yesterday, $this->lastMonth]);
});

it('filters on the purpose', function () {
    $borrower = Visit::factory()->borrowing()->create();

    Livewire::test(ListVisits::class)
        ->filterTable('purpose', VisitPurpose::Borrow->value)
        ->assertCanSeeTableRecords([$borrower])
        ->assertCanNotSeeTableRecords([$this->today])
        ->filterTable('purpose', VisitPurpose::Visit->value)
        ->assertCanSeeTableRecords([$this->today])
        ->assertCanNotSeeTableRecords([$borrower]);
});

it('is open to library staff and loads the scanner listener', function () {
    $this->get(VisitResource::getUrl('index'))->assertOk()->assertSee('scan-card', false);

    $this->actingAs(adminUser())->get(VisitResource::getUrl('index'))->assertOk();
});

it('is closed to accounts without the permission', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]))
        ->get(VisitResource::getUrl('index'))
        ->assertForbidden();
});
