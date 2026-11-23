<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student bookmarks (favourites) for the /siswa dashboard.
 *
 * Keyed by attendance UUID like every other student-facing record, so it works
 * without copying students into E-Perpus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->uuid('student_uuid');
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_uuid', 'book_id']);
            $table->index('student_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
