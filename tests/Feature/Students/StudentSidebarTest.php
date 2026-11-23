<?php

use App\Services\Student\StudentAccountService;
use Tests\Support\IctAttendanceSchema;

/**
 * The student area's chrome: a soft, larger-typed sidebar and slim themed
 * scrollbars. Asserted against the built CSS plus the rendered layout, since
 * there are no screenshots in this environment.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $this->actingAs(app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID));
});

function builtCss(string $entry): string
{
    $manifestPath = public_path('build/manifest.json');

    if (! file_exists($manifestPath)) {
        test()->markTestSkipped('No Vite build present; run `npm run build` first.');
    }

    $manifest = json_decode(file_get_contents($manifestPath), true);

    return file_get_contents(public_path('build/'.$manifest[$entry]['file']));
}

it('ships a slim teal scrollbar in the student stylesheet', function () {
    $css = builtCss('resources/css/app.css');

    expect($css)
        ->toContain('html{scrollbar-width:thin;scrollbar-color:#0d9488')
        ->toContain('::-webkit-scrollbar{width:7px;height:7px}')
        ->toContain('::-webkit-scrollbar-thumb{background-color:#0d9488')
        ->toContain('.siswa-nav');
});

it('gives the student sidebar a wider, softer panel with larger type', function () {
    $response = $this->get(route('siswa.dashboard'))->assertOk();

    $response
        // Wider panel, so the bigger labels still fit.
        ->assertSee('w-72', false)
        ->assertSee('lg:pl-72', false)
        // Not a flat white slab: gradient surface plus a soft glow.
        ->assertSee('bg-gradient-to-b from-white via-white to-brand-50/70', false)
        // Larger nav type with an icon tile per item.
        ->assertSee('text-[15px]', false)
        ->assertSee('siswa-nav', false)
        ->assertSee('Profil &amp; pengaturan', escape: false);
});
