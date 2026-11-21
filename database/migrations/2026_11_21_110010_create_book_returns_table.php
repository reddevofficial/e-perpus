<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->restrictOnDelete();
            $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('returned_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['loan_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_returns');
    }
};
