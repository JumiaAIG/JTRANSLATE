<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * RTL locale codes
     */
    private array $rtlLocales = [
        'ar',    // Arabic
        'ar_AE', // Arabic (United Arab Emirates)
        'ar_BH', // Arabic (Bahrain)
        'ar_DZ', // Arabic (Algeria)
        'ar_EG', // Arabic (Egypt)
        'ar_IQ', // Arabic (Iraq)
        'ar_JO', // Arabic (Jordan)
        'ar_KW', // Arabic (Kuwait)
        'ar_LB', // Arabic (Lebanon)
        'ar_LY', // Arabic (Libya)
        'ar_MA', // Arabic (Morocco)
        'ar_OM', // Arabic (Oman)
        'ar_QA', // Arabic (Qatar)
        'ar_SA', // Arabic (Saudi Arabia)
        'ar_SD', // Arabic (Sudan)
        'ar_SY', // Arabic (Syria)
        'ar_TN', // Arabic (Tunisia)
        'ar_YE', // Arabic (Yemen)
        'arc',   // Aramaic
        'arz',   // Egyptian Arabic
        'az_Arab', // Azerbaijani (Arabic script)
        'dv',    // Divehi/Maldivian
        'fa',    // Persian/Farsi
        'fa_AF', // Dari
        'fa_IR', // Persian (Iran)
        'he',    // Hebrew
        'he_IL', // Hebrew (Israel)
        'ku',    // Kurdish
        'ku_Arab', // Kurdish (Arabic script)
        'nqo',   // N'Ko
        'ps',    // Pashto
        'ps_AF', // Pashto (Afghanistan)
        'sd',    // Sindhi
        'syr',   // Syriac
        'ug',    // Uyghur
        'ur',    // Urdu
        'ur_IN', // Urdu (India)
        'ur_PK', // Urdu (Pakistan)
        'yi',    // Yiddish
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update RTL flag for matching locales
        foreach ($this->rtlLocales as $locale) {
            DB::table('locales')
                ->where('locale', $locale)
                ->orWhere('locale', 'LIKE', $locale . '_%')
                ->update(['is_rtl' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('locales')->update(['is_rtl' => false]);
    }
};
