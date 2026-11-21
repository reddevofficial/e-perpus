<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('title', 255);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('publisher_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->string('language', 10)->default('id');
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('title');
            $table->index(['category_id', 'title']);
            $table->index('publication_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
