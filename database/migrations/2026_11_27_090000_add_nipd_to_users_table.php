<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Students now sign in with their NIPD (Nomor Induk Peserta Didik) instead of
 * an email address. The NIPD is copied from the attendance database when the
 * account is provisioned, and stays null for staff accounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nipd', 30)->nullable()->unique()->after('student_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nipd']);
            $table->dropColumn('nipd');
        });
    }
};
