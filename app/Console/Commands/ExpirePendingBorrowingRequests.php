<?php

namespace App\Console\Commands;

use App\Services\Borrowing\BorrowingRequestService;
use Illuminate\Console\Command;

/**
 * Releases pending borrowing requests that were scanned but never processed.
 *
 * A pending request holds a unique `pending_key` (the student UUID), so a stale
 * request would block that student from scanning again. The scheduler runs this
 * every minute; the scanner and the settings screen use the same lifetime.
 */
class ExpirePendingBorrowingRequests extends Command
{
    protected $signature = 'library:expire-requests
                            {--minutes= : Override the configured pending request lifetime}';

    protected $description = 'Cancel pending borrowing requests that were not processed within their lifetime';

    public function handle(BorrowingRequestService $requests): int
    {
        $override = $this->option('minutes');
        $ttl = $override !== null ? max(0, (int) $override) : $requests->ttlMinutes();

        if ($ttl <= 0) {
            $this->info('Automatic expiry is disabled (lifetime 0 minutes). Nothing to do.');

            return self::SUCCESS;
        }

        $expired = $requests->expireStale($ttl);

        $this->info($expired === 0
            ? "No pending requests older than {$ttl} minutes."
            : "Cancelled {$expired} expired borrowing request(s).");

        return self::SUCCESS;
    }
}
