<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Deleting moves a record to the trash; only from there it can be deleted for
 * good. A model says when either is not allowed yet by overriding a blocker,
 * which holds for every way to delete: one record, a selection or code.
 */
trait HasTrash
{
    use SoftDeletes;

    public static function bootHasTrash(): void
    {
        static::deleting(fn (self $record): ?bool => $record->isForceDeleting() || $record->trashBlocker() === null ? null : false);

        // Before `deleting`, where other traits already clean up after the record.
        static::forceDeleting(fn (self $record): ?bool => $record->purgeBlocker() === null ? null : false);

        static::restoring(fn (self $record): ?bool => $record->restoreBlocker() === null ? null : false);
    }

    /** Why this record cannot go to the trash now, or null when it can. */
    public function trashBlocker(): ?string
    {
        return null;
    }

    /** Why this record cannot be deleted for good now, or null when it can. */
    public function purgeBlocker(): ?string
    {
        return null;
    }

    /** Why this record cannot leave the trash now, or null when it can. */
    public function restoreBlocker(): ?string
    {
        return null;
    }
}
