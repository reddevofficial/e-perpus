<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the reading progress students used to enter per book. The feature is
 * gone, so nothing reads or writes this table any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reading_progress');
    }

    public function down(): void
    {
        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->uuid('student_uuid');
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['student_uuid', 'book_id']);
            $table->index('student_uuid');
        });
    }
};
