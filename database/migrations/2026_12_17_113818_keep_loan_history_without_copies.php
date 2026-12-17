<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A loan record remembers which book it was about by itself, so a copy can be
 * deleted for good without touching the history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_copy_id')->nullable()->change();
        });

        Schema::table('loan_items', function (Blueprint $table): void {
            // No foreign key: the number keeps telling titles apart after the book is gone.
            $table->unsignedBigInteger('book_id')->nullable()->after('book_copy_id')->index();
            $table->string('book_title_snapshot')->nullable()->after('book_id');
            $table->string('inventory_number_snapshot', 50)->nullable()->after('book_title_snapshot');
        });

        $copy = fn (string $column) => DB::table('book_copies')
            ->select($column)
            ->whereColumn('book_copies.id', 'loan_items.book_copy_id');

        DB::table('loan_items')->update([
            'book_id' => $copy('book_copies.book_id'),
            'inventory_number_snapshot' => $copy('book_copies.inventory_number'),
            'book_title_snapshot' => $copy('books.title')->join('books', 'books.id', '=', 'book_copies.book_id'),
        ]);
    }

    /** `book_copy_id` stays nullable: records of deleted copies have none. */
    public function down(): void
    {
        Schema::table('loan_items', function (Blueprint $table): void {
            $table->dropIndex(['book_id']);
            $table->dropColumn(['book_id', 'book_title_snapshot', 'inventory_number_snapshot']);
        });
    }
};
