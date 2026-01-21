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
        Schema::create('key_label_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('key_id')->constrained('keys')->cascadeOnDelete();
            $table->foreignId('key_label_id')->constrained('key_labels')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['key_id', 'key_label_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('key_label_assignments');
    }
};
