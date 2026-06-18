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
        Schema::table('key_translations', function (Blueprint $table) {
            $table->enum('status', ['draft', 'translated', 'reviewed', 'published'])
                ->default('draft')
                ->after('translation');
            $table->foreignId('last_modified_by_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_machine_translated')->default(false)->after('last_modified_by_id');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('key_translations', function (Blueprint $table) {
            $table->dropForeign(['last_modified_by_id']);
            $table->dropColumn(['status', 'last_modified_by_id', 'is_machine_translated', 'deleted_at']);
        });
    }
};
