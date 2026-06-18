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
        Schema::create('translation_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('key_translation_id')->constrained('key_translations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('old_status')->nullable();
            $table->string('new_status')->nullable();
            $table->enum('action', ['created', 'updated', 'deleted', 'restored', 'status_changed']);
            $table->json('metadata')->nullable(); // Store additional context
            $table->timestamp('created_at');

            $table->index(['key_translation_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_history');
    }
};
