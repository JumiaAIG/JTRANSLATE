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
        Schema::create('export_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->string('format', 20); // json, php, xml
            $table->json('options')->nullable(); // Format-specific options
            $table->json('language_ids')->nullable(); // Filter specific languages, null = all
            $table->json('label_ids')->nullable(); // Filter specific labels, null = all
            $table->json('status_filter')->nullable(); // Filter by translation status
            $table->boolean('include_empty')->default(false); // Include untranslated keys
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['project_id', 'is_default']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('export_configurations');
    }
};
