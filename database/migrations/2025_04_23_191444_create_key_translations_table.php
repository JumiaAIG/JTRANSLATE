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
        Schema::create('key_translations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('key_id')->constrained('keys')->onDelete('cascade');
            $table->foreignId('project_language_id')->constrained('project_languages');
            $table->text('translation');
            //$table->enum('status');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('key_translations');
    }
};
