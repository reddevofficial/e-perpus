<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Students sign in with their NIPD, so their account no longer needs an email
 * address: the column becomes nullable and every student row is cleared. Staff
 * accounts still require an email (enforced in the admin form) because Filament
 * authenticates them with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        DB::table('users')
            ->whereNotNull('student_uuid')
            ->update(['email' => null]);
    }

    public function down(): void
    {
        // Restoring data is impossible (student emails are intentionally gone);
        // only the column constraint is reverted.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
