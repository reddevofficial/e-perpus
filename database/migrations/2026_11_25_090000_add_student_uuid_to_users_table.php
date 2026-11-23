<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Attendance student UUID for student accounts. Staff accounts keep
            // this NULL; the unique index guarantees one account per student.
            $table->uuid('student_uuid')->nullable()->unique()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_uuid']);
            $table->dropColumn('student_uuid');
        });
    }
};
