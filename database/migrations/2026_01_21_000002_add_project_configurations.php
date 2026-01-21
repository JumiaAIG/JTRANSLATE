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
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('fallback_behavior', ['inherit', 'source_key', 'empty', 'null'])
                ->default('inherit')
                ->after('source_language_id');
            $table->enum('missing_translation_behavior', ['show_key', 'empty', 'null'])
                ->default('show_key')
                ->after('fallback_behavior');
            $table->string('default_export_format', 20)
                ->default('json')
                ->after('missing_translation_behavior');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'fallback_behavior',
                'missing_translation_behavior',
                'default_export_format',
            ]);
        });
    }
};
