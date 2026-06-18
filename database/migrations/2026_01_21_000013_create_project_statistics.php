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
        Schema::create('project_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_language_id')->nullable()->constrained('project_languages')->cascadeOnDelete();
            $table->unsignedInteger('total_keys')->default(0);
            $table->unsignedInteger('translated_keys')->default(0);
            $table->unsignedInteger('reviewed_keys')->default(0);
            $table->unsignedInteger('published_keys')->default(0);
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->unsignedBigInteger('total_words')->default(0);
            $table->unsignedBigInteger('total_characters')->default(0);
            $table->timestamps();

            // One global stat per project + one per language
            $table->unique(['project_id', 'project_language_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_statistics');
    }
};
