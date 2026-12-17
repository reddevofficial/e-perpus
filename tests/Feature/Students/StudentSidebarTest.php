<?php

use App\Services\Student\StudentAccountService;
use Tests\Support\IctAttendanceSchema;

/**
 * The student area's chrome: a grouped sidebar, the top bar and
 * slim themed scrollbars. Asserted against the built CSS plus the rendered layout, since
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

/**
 * @return list<array{0: string, 1: string}> aria-current value and label of each marked sidebar link
 */
function currentSidebarLinks(string $html): array
{
    return currentLinks($html, '//aside[@id="siswa-sidebar"]');
}

/**
 * @return list<array{0: string, 1: string}>
 */
function currentLinks(string $html, string $container): array
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$html);

    $links = (new DOMXPath($document))->query($container.'//a[@aria-current]');

    return array_map(
        fn (DOMElement $link): array => [$link->getAttribute('aria-current'), trim($link->textContent)],
        iterator_to_array($links, false),
    );
}

it('ships a slim teal scrollbar in the student stylesheet', function () {
    $css = builtCss('resources/css/app.css');

    expect($css)
        ->toContain('html{scrollbar-width:thin;scrollbar-color:#0d9488')
        ->toContain('::-webkit-scrollbar{width:7px;height:7px}')
        ->toContain('::-webkit-scrollbar-thumb{background-color:#0d9488')
        ->toContain('.siswa-nav');
});

it('groups the sidebar links and keeps the profile and logout reachable', function () {
    $this->get(route('siswa.dashboard'))
        ->assertOk()
        // The content offset must match the panel width.
        ->assertSee('w-80', false)
        ->assertSee('lg:pl-80', false)
        ->assertSee('siswa-nav', false)
        ->assertSeeInOrder([
            'Beranda', 'Jelajah buku', 'Notifikasi',
            'Bacaan saya', 'Buku saya', 'Riwayat baca', 'Riwayat kunjungan', 'Bookmark',
            'Profil & pengaturan', 'Keluar',
        ]);
});

it('marks only the current section in the sidebar', function (string $route, string $label) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect(currentSidebarLinks($html))->toBe([['page', $label]]);
})->with([
    ['siswa.dashboard', 'Beranda'],
    ['siswa.books', 'Jelajah buku'],
    ['siswa.bookmarks', 'Bookmark'],
]);

it('keeps the catalogue marked while a student reads a book page', function () {
    $html = $this->get(route('siswa.books.show', makeBookWithCopies()))->assertOk()->getContent();

    expect(currentSidebarLinks($html))->toBe([['true', 'Jelajah buku']]);
});

it('offers the top bar search everywhere except on the catalogue, which has its own', function () {
    $this->get(route('siswa.dashboard'))->assertOk()->assertSee('id="header-search"', false);

    $this->get(route('siswa.books'))
        ->assertOk()
        ->assertDontSee('id="header-search"', false)
        ->assertSee('wire:model.live.debounce.300ms="search"', false);
});

it('remembers the collapsed sidebar from the plain cookie the browser writes', function () {
    $this->get(route('siswa.dashboard'))->assertOk()->assertDontSee('data-collapsed="true"', false);

    $this->withUnencryptedCookie('siswa_sidebar', 'collapsed')
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('data-collapsed="true"', false)
        // The labels are only hidden visually, so every link keeps its name.
        ->assertSee('Jelajah buku');
});

it('shows how much of the loan limit is in use', function () {
    activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, 1);

    $this->get(route('siswa.books'))->assertOk()->assertSee('1 dari 3 buku dipinjam');
});

it('marks the current page in the mobile bottom bar', function (string $route, array $expected) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect(currentLinks($html, '//nav[@id="siswa-bottom-nav"]'))->toBe($expected);
})->with([
    ['siswa.dashboard', [['page', 'Beranda']]],
    ['siswa.books', [['page', 'Jelajah']]],
    ['siswa.loans', [['page', 'Buku saya']]],
    ['siswa.history', [['page', 'Riwayat']]],
    ['siswa.textbooks', []],
]);

it('rests the bottom bar marker on the tab of the current page', function (string $route, ?int $tab) {
    $html = $this->get(route($route))->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$html);
    $xpath = new DOMXPath($document);
    $items = iterator_to_array($xpath->query('//nav[@id="siswa-bottom-nav"]/ul/li/*'), false);
    $active = array_keys(array_filter($items, fn (DOMElement $item): bool => $item->hasAttribute('data-active')));

    expect($active)->toBe($tab === null ? [] : [$tab])
        ->and($xpath->query('//*[@data-carry="tab-marker" and @data-idle]')->length)->toBe($tab === null ? 1 : 0);
})->with([
    'first tab' => ['siswa.dashboard', 0],
    'last page in the bar' => ['siswa.history', 3],
    'page inside the menu' => ['siswa.profile', 4],
    'page in neither' => ['siswa.notifications', null],
]);

it('keeps the remaining pages and logout in the mobile menu sheet', function (string $route, string $label) {
    $html = $this->get(route($route))->assertOk()->getContent();
    $current = currentLinks($html, '//div[@id="siswa-menu"]');

    expect($current)->toHaveCount(1)
        ->and($current[0][0])->toBe('page')
        ->and($current[0][1])->toContain($label);
})->with([
    ['siswa.textbooks', 'Buku paket'],
    ['siswa.visits', 'Riwayat kunjungan'],
    ['siswa.bookmarks', 'Bookmark'],
    ['siswa.profile', 'Profil & pengaturan'],
]);
