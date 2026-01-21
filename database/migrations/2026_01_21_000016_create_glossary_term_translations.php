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
        Schema::create('glossary_term_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('glossary_term_id')->constrained('glossary_terms')->cascadeOnDelete();
            $table->foreignId('project_language_id')->constrained('project_languages')->cascadeOnDelete();
            $table->string('translation');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['glossary_term_id', 'project_language_id'], 'glossary_term_lang_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('glossary_term_translations');
    }
};
