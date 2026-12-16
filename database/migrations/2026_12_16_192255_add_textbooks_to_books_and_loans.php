<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku paket: compulsory textbooks a student borrows next to the general
 * loans, with a limit of their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->boolean('is_textbook')->default(false)->after('language')->index();
            // Classes that must borrow it, as the start of the class name ("X",
            // "XI PPLG"). NULL means every class.
            $table->json('textbook_classes')->nullable()->after('is_textbook');
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->string('kind', 20)->default('general')->after('loan_number');
            $table->index(['student_uuid', 'kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->dropIndex(['student_uuid', 'kind', 'status']);
            $table->dropColumn('kind');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex(['is_textbook']);
            $table->dropColumn(['is_textbook', 'textbook_classes']);
        });
    }
};
