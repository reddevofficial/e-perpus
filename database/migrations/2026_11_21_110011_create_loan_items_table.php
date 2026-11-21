<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_return_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->timestamps();

            $table->index('loan_id');
            $table->index('book_copy_id');
            $table->index('book_return_id');
        });

        // One open loan item per physical copy. MariaDB/MySQL do not support
        // partial indexes, so a stored generated column + unique index is used
        // to guarantee at the database level that a copy can never be borrowed
        // twice at the same time.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE loan_items ADD COLUMN open_copy_id BIGINT UNSIGNED '
                .'AS (CASE WHEN returned_at IS NULL THEN book_copy_id ELSE NULL END) STORED'
            );
            DB::statement('ALTER TABLE loan_items ADD UNIQUE INDEX loan_items_open_copy_unique (open_copy_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};
