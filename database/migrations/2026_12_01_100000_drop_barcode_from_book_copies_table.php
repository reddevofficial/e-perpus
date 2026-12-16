<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Physical copies are identified by their nomor induk buku only.
 *
 * The separate barcode column is no longer shown, entered or scanned, so it is
 * dropped together with the scanners that read it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropUnique(['barcode']);
            $table->dropColumn('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->string('barcode', 64)->nullable()->unique()->after('inventory_number');
        });
    }
};
