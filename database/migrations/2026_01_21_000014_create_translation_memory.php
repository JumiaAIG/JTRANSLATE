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
        Schema::create('translation_memory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('source_language_id')->constrained('project_languages')->cascadeOnDelete();
            $table->foreignId('target_language_id')->constrained('project_languages')->cascadeOnDelete();
            $table->text('source_text');
            $table->string('source_hash', 64); // SHA-256 of normalized source text
            $table->text('target_text');
            $table->unsignedInteger('usage_count')->default(1);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Index for fast lookup by source hash
            $table->index(['project_id', 'source_language_id', 'target_language_id', 'source_hash'], 'tm_lookup_index');
            $table->unique(['project_id', 'source_hash', 'target_language_id'], 'tm_unique_entry');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_memory');
    }
};
