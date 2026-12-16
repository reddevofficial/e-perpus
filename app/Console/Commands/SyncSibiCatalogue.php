<?php

namespace App\Console\Commands;

use App\Services\Catalogue\SibiCatalogue;
use Illuminate\Console\Command;
use Throwable;

/**
 * Refreshes the local index of school books used by the ISBN lookup in the book
 * form. Writes one file to private storage; the database is not touched.
 */
class SyncSibiCatalogue extends Command
{
    protected $signature = 'library:sync-sibi-catalogue';

    protected $description = 'Refresh the index of school books (SIBI) used by the ISBN lookup';

    public function handle(SibiCatalogue $catalogue): int
    {
        try {
            $this->info("SIBI index refreshed: {$catalogue->refresh()} books.");
        } catch (Throwable $e) {
            report($e);
            $this->error("SIBI could not be read, the previous index is kept: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
