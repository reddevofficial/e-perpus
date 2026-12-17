<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('student_uuid', 36);
            $table->string('student_name_snapshot', 150);
            $table->string('student_number_snapshot', 50)->nullable();
            $table->string('student_class_snapshot', 100)->nullable();
            $table->date('visit_date');
            $table->timestamp('visited_at');
            $table->foreignId('borrowing_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One visit per student per day, even when two desks scan at once.
            $table->unique(['student_uuid', 'visit_date']);
            $table->index('visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
