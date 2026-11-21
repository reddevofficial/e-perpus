<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowing_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->string('student_uuid', 36);
            $table->string('student_name_snapshot', 150);
            $table->string('student_number_snapshot', 50)->nullable();
            $table->string('student_class_snapshot', 100)->nullable();
            $table->string('status', 20)->default('pending');

            // Nullable "active key": equals student_uuid while the request is
            // pending, NULL once processed. The unique index gives database
            // level protection against duplicate pending requests, because
            // MariaDB/MySQL allow multiple NULL values in a unique index.
            $table->string('pending_key', 36)->nullable()->unique();

            $table->timestamp('requested_at');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('scanner_device_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('student_uuid');
            $table->index(['status', 'requested_at']);
            $table->index(['student_uuid', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowing_requests');
    }
};
