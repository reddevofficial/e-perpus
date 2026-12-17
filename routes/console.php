<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Unprocessed scans must not hold the student's pending slot forever.
Schedule::command('library:expire-requests')
    ->everyMinute()
    ->withoutOverlapping();

// New students added to the attendance database get an E-Perpus account
// without a manual command. Login also provisions on demand, so a brand-new
// student can sign in immediately.
Schedule::command('library:sync-student-accounts')
    ->hourlyAt(15)
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// Daily snapshot of books past due. Writes to storage only; no external
// notifications are sent.
Schedule::command('library:overdue-summary')
    ->dailyAt('07:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// School books for the ISBN lookup in the book form. Writes one index file to
// storage; the lookup keeps working on the previous one when SIBI is down.
Schedule::command('library:sync-sibi-catalogue')
    ->weeklyOn(0, '02:30')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// The same for Pustaka Imam Syafi'i, whose shop cannot be searched by ISBN.
Schedule::command('library:sync-imam-syafii-catalogue')
    ->weeklyOn(0, '03:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
