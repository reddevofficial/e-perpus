<?php

namespace App\Console\Commands;

use App\Services\Catalogue\ImamSyafiiCatalogue;
use Illuminate\Console\Command;
use Throwable;

/**
 * Refreshes the local index of Pustaka Imam Syafi'i books used by the ISBN
 * lookup in the book form. Writes one file to private storage; the database is
 * not touched.
 */
class SyncImamSyafiiCatalogue extends Command
{
    protected $signature = 'library:sync-imam-syafii-catalogue';

    protected $description = "Refresh the index of Pustaka Imam Syafi'i books used by the ISBN lookup";

    public function handle(ImamSyafiiCatalogue $catalogue): int
    {
        try {
            $this->info("Pustaka Imam Syafi'i index refreshed: {$catalogue->refresh()} books.");
        } catch (Throwable $e) {
            report($e);
            $this->error("Pustaka Imam Syafi'i could not be read, the previous index is kept: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
