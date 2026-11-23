<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reading progress per student and book, feeding the “Continue reading”
 * section of the student dashboard.
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('reading_progress');
    }
};
