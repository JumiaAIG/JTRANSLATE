<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('project_languages', function (Blueprint $table) {
            $table->boolean('is_rtl')->default(false)->after('suffix_code');
            // Add explicit fallback to another project language (different from inherit_locale_id which references locales)
            $table->foreignId('fallback_project_language_id')
                ->nullable()
                ->after('is_rtl')
                ->constrained('project_languages')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_languages', function (Blueprint $table) {
            $table->dropForeign(['fallback_project_language_id']);
            $table->dropColumn(['is_rtl', 'fallback_project_language_id']);
        });
    }
};
