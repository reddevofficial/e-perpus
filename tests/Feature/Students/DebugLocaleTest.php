<?php

use Tests\Support\IctAttendanceSchema;

it('debugs locale on student pages', function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
    makeBookWithCopies(2);

    $user = studentPortalUser();
    $this->actingAs($user);

    foreach (['id', 'en'] as $locale) {
        $this->get(route('locale.update', $locale));
        $html = $this->get(route('siswa.loans'))->getContent();
        dump([
            'locale' => $locale,
            'html_lang' => str_contains($html, '<html lang="'.$locale.'"'),
            'has_buku_saya' => str_contains($html, 'Buku saya'),
            'has_my_books' => str_contains($html, 'My books'),
            'session' => session('locale'),
        ]);
    }
    expect(true)->toBeTrue();
});
