<?php

use Illuminate\Support\Facades\Route;

/**
 * Branded, bilingual error pages. Laravel renders resources/views/errors/{status}
 * for HTTP exceptions and errors/minimal for anything without its own file.
 */
it('renders the branded 404 page for an unknown address', function () {
    $response = $this->get('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee('404')
        ->assertSee('smkn-2-logo.png', false)
        ->assertSee('Ke beranda');

    // Guests are pointed at the student sign-in, never the staff panel.
    expect($response->getContent())->toContain(route('siswa.login'));
});

it('renders the branded page for every shipped status code', function (int $status, string $title) {
    Route::middleware('web')->get('/_errors/'.$status, fn () => abort($status, 'boom'));

    $this->get('/_errors/'.$status)
        ->assertStatus($status)
        ->assertSee($title)
        ->assertSee((string) $status);
})->with([
    [401, 'Perlu masuk terlebih dahulu'],
    [403, 'Anda tidak punya akses'],
    [404, 'Halaman tidak ditemukan'],
    [419, 'Sesi Anda sudah berakhir'],
    [429, 'Terlalu banyak permintaan'],
    [500, 'Ada gangguan di server'],
    [503, 'Sedang dalam perawatan'],
]);

it('renders the 500 page instead of a stack trace when debug is off', function () {
    Route::middleware('web')->get('/_errors/server', function () {
        throw new RuntimeException('database is on fire');
    });

    config(['app.debug' => false]);

    $this->get('/_errors/server')
        ->assertStatus(500)
        ->assertSee('Ada gangguan di server')
        ->assertDontSee('database is on fire')
        ->assertDontSee('Whoops', false);
});

it('translates the error pages', function () {
    $this->get(route('locale.update', 'en'))->assertRedirect();

    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('Go to start page')
        ->assertDontSee('Halaman tidak ditemukan');
});

it('keeps both error translation files in sync', function () {
    $en = require lang_path('en/errors.php');
    $id = require lang_path('id/errors.php');

    expect(array_keys($en))->toBe(array_keys($id))
        ->and(array_keys($en['title']))->toBe(array_keys($id['title']))
        ->and(array_keys($en['message']))->toBe(array_keys($id['message']))
        ->and(array_keys($en['action']))->toBe(array_keys($id['action']));
});
