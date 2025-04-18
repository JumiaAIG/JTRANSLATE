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
        Schema::create('project_languages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('locale_id')->constrained('locales');
            $table->foreignId('inherit_locale_id')->nullable()->constrained('locales');

            $table->string('suffix_name')->default('');
            $table->string('suffix_code')->default('');

            $table->unique(['project_id', 'locale_id', 'suffix_code']);

            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('source_language_id')->after('description')->nullable()->constrained('project_languages')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign('projects_source_language_id_foreign');
            $table->dropColumn('source_language_id');
        });

        Schema::dropIfExists('project_languages');
    }
};
