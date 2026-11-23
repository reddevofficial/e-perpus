<?php

use App\Models\Book;
use App\Services\Student\StudentAccountService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\Support\IctAttendanceSchema;

/**
 * Cover art is the heaviest thing the student area paints, so every below-the-fold
 * image is natively lazy and decoded off the main thread, while the two hero
 * covers stay eager with a high fetch priority.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $book = makeBookWithCopies(2, ['title' => 'Filosofi Teras']);
    DB::table('books')->where('id', $book->id)->update(['cover_image' => 'covers/filosofi-teras.jpg']);

    $this->student = app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID);
    $this->actingAs($this->student);
});

it('lazily loads the covers in the catalogue', function () {
    $this->get(route('siswa.books'))
        ->assertOk()
        ->assertSee('covers/filosofi-teras.jpg', false)
        ->assertSee('loading="lazy"', false)
        ->assertSee('decoding="async"', false)
        ->assertDontSee('loading="eager"', false);
});

it('keeps the book detail cover eager and high priority', function () {
    $book = Book::firstOrFail();

    $this->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('loading="eager"', false)
        ->assertSee('fetchpriority="high"', false);
});

it('lazily loads the student photo and decodes it asynchronously', function () {
    $html = Blade::render(
        '<x-siswa.avatar :name="$name" :photo="$photo" />',
        ['name' => 'Ahcmad Shuu', 'photo' => '/storage/students/foto.jpg'],
    );

    expect($html)
        ->toContain('loading="lazy"')
        ->toContain('decoding="async"')
        ->toContain('referrerpolicy="no-referrer"');
});

it('never leaks image attributes into the page as text', function () {
    // Regression: `decoding="async"` once escaped its <img …> tag in the sidebar
    // header and printed as literal text under the school logo.
    $html = $this->get(route('siswa.dashboard'))->assertOk()->getContent();

    preg_match_all('/<img\b[^>]*>/i', $html, $tags);

    expect($tags[0])->not->toBeEmpty();

    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('decoding="async"');
    }

    $withoutImgTags = preg_replace('/<img\b[^>]*>/i', '', $html);

    expect($withoutImgTags)
        ->not->toContain('decoding=')
        ->not->toContain('fetchpriority=')
        ->not->toContain('referrerpolicy=');
});
