<?php

use App\Filament\Widgets\LibraryStats;
use Filament\Support\Colors\Color;
use Livewire\Livewire;

/**
 * The staff panel borrows the student portal's look: same Teal–Ink palette,
 * same self-hosted Instrument Sans font, same rounded surfaces.
 */
beforeEach(function () {
    $this->admin = adminUser();
});

it('loads the custom panel theme instead of the default one', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('build/assets/theme-', false);
});

it('signs staff in on the same page layout as the students', function () {
    $this->get('/petugas/login')
        ->assertOk()
        ->assertSee('ep-login', false)
        ->assertSee('images/login-bookshelf-1200.webp', false)
        ->assertSee(__('panel.login.title'))
        ->assertSee(route('siswa.login'), false);
});

it('draws the staff avatar itself instead of asking an outside service', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertDontSee('ui-avatars.com', false);
});

it('shows the SMKN 2 Banjarmasin crest as the panel brand logo and favicon', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('images/smkn-2-logo-192.png', false)
        ->assertSee('images/favicon.png', false);
});

it('serves the shared Instrument Sans font inside the panel', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('instrument-sans', false)
        ->assertSee('@font-face', false)
        ->assertSee("--font-family: 'Instrument Sans'", false);
});

it('uses the teal primary colour of the frontend', function () {
    $this->actingAs($this->admin)->get('/petugas')
        ->assertOk()
        ->assertSee('--primary-600:'.Color::Teal[600], false);
});

it('ships the teal-ink surface rules in the built theme', function () {
    $manifestPath = public_path('build/manifest.json');

    if (! file_exists($manifestPath)) {
        $this->markTestSkipped('No Vite build present; run `npm run build` first.');
    }

    $manifest = json_decode(file_get_contents($manifestPath), true);
    $file = $manifest['resources/css/filament/admin/theme.css']['file'] ?? null;

    expect($file)->not->toBeNull();

    $css = file_get_contents(public_path('build/'.$file));

    expect($css)
        ->toContain('--ep-canvas:#f7fafa')
        ->toContain('--ep-ink:#0f2a28')
        ->toContain('--ep-brand-700:#0f766e')
        ->toContain('.fi-sidebar-item.fi-active')
        ->toContain('.fi-ta-header-cell')
        ->toContain('.fi-input-wrp:focus-within');
});

it('paints dark mode black-green instead of flat green', function () {
    $manifestPath = public_path('build/manifest.json');

    if (! file_exists($manifestPath)) {
        $this->markTestSkipped('No Vite build present; run `npm run build` first.');
    }

    $manifest = json_decode(file_get_contents($manifestPath), true);
    $css = file_get_contents(public_path('build/'.$manifest['resources/css/filament/admin/theme.css']['file']));

    // Near-black, faintly green surfaces for canvas / sidebar / cards, with the
    // teal kept for accents only.
    expect($css)
        ->toContain('--ep-canvas-dark:#060b0a')
        ->toContain('--ep-surface-dark:#0b1211')
        ->toContain('--ep-raised-dark:#101817')
        ->toContain('.dark .fi-wi-stats-overview-stat')
        ->toContain('.dark .fi-modal-window')
        ->not->toContain('#0a2b28')
        ->not->toContain('#0d2f2c');
});

it('leaves the stats-overview wrapper borderless', function () {
    $manifestPath = public_path('build/manifest.json');

    if (! file_exists($manifestPath)) {
        $this->markTestSkipped('No Vite build present; run `npm run build` first.');
    }

    $manifest = json_decode(file_get_contents($manifestPath), true);
    $css = file_get_contents(public_path('build/'.$manifest['resources/css/filament/admin/theme.css']['file']));

    // Only *contained* sections may become cards; the stats-overview widget
    // renders inside `.fi-section-not-contained`, so its six cards stay free of
    // any wrapping box.
    expect($css)
        ->toContain('.fi-section:not(.fi-section-not-contained)')
        ->toContain('.fi-wi-stats-overview-stat,.fi-dropdown-panel');

    $widget = Livewire::actingAs($this->admin)
        ->test(LibraryStats::class)
        ->html();

    expect($widget)->toContain('fi-section-not-contained');
});
