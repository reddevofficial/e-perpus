<?php

use App\Filament\Widgets\LibraryStats;
use Livewire\Livewire;

/**
 * The staff dashboard cards carry the colour in the *background*; the numbers
 * stay in the panel's neutral text colour.
 */
beforeEach(function () {
    $this->admin = adminUser();
});

it('gives each dashboard stat card its own background colour', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('ep-stat--emerald', false)
        ->assertSee('ep-stat--sky', false)
        ->assertSee('ep-stat--amber', false)
        ->assertSee('ep-stat--violet', false)
        ->assertSee('ep-stat--indigo', false)
        ->assertSee('ep-stat--rose', false);
});

it('ships the card colour rules with the panel', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('.fi-wi-stats-overview-stat.ep-stat', false)
        ->assertSee('background-image: linear-gradient', false)
        ->assertSee('.dark .fi-wi-stats-overview-stat.ep-stat--rose', false);
});

it('no longer colours the stat text through Filament colours', function () {
    Livewire::actingAs($this->admin)->test(LibraryStats::class)
        ->assertOk()
        ->assertSeeHtml('ep-stat ep-stat--emerald')
        ->assertSeeHtml('ep-stat ep-stat--rose');
});
