<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_number', 40)->unique();
            $table->foreignId('borrowing_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_uuid', 36);
            $table->string('student_name_snapshot', 150);
            $table->string('student_number_snapshot', 50)->nullable();
            $table->string('student_class_snapshot', 100)->nullable();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('borrowed_at');
            $table->date('due_date');
            $table->timestamp('returned_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['student_uuid', 'status']);
            $table->index(['status', 'due_date']);
            $table->index('borrowed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
