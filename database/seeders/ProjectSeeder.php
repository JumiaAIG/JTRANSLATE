<?php

namespace Database\Seeders;

use App\Models\Locale;
use App\Models\Project;
use App\Models\ProjectLanguages;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some common locales
        $englishLocale = Locale::where('locale', 'en')->first();
        $frenchLocale = Locale::where('locale', 'fr')->first();
        $spanishLocale = Locale::where('locale', 'es')->first();
        $germanLocale = Locale::where('locale', 'de')->first();
        $portugueseLocale = Locale::where('locale', 'pt')->first();
        $arabicLocale = Locale::where('locale', 'ar')->first();
        $japaneseLocale = Locale::where('locale', 'ja')->first();
        $chineseLocale = Locale::where('locale', 'zh')->first();

        // Project 1: E-commerce Platform
        $ecommerce = Project::create([
            'name' => 'E-commerce Platform',
            'icon' => 'heroicon-o-shopping-cart',
            'homepage' => 'https://shop.example.com',
            'description' => 'Multi-language e-commerce platform translations for product listings, checkout flow, and customer communications.',
            'fallback_behavior' => 'inherit',
            'missing_translation_behavior' => 'show_key',
            'default_export_format' => 'json',
        ]);

        // Add languages to e-commerce project
        $enLang = ProjectLanguages::create([
            'project_id' => $ecommerce->id,
            'locale_id' => $englishLocale->id,
        ]);
        $ecommerce->update(['source_language_id' => $enLang->id]);

        ProjectLanguages::create([
            'project_id' => $ecommerce->id,
            'locale_id' => $frenchLocale->id,
            'inherit_locale_id' => $enLang->id,
        ]);

        ProjectLanguages::create([
            'project_id' => $ecommerce->id,
            'locale_id' => $spanishLocale->id,
            'inherit_locale_id' => $enLang->id,
        ]);

        ProjectLanguages::create([
            'project_id' => $ecommerce->id,
            'locale_id' => $germanLocale->id,
            'inherit_locale_id' => $enLang->id,
        ]);

        // Project 2: Mobile App
        $mobileApp = Project::create([
            'name' => 'Mobile App',
            'icon' => 'heroicon-o-device-phone-mobile',
            'homepage' => 'https://app.example.com',
            'description' => 'iOS and Android mobile application strings for user interface and notifications.',
            'fallback_behavior' => 'source_key',
            'missing_translation_behavior' => 'empty',
            'default_export_format' => 'json',
        ]);

        $enMobile = ProjectLanguages::create([
            'project_id' => $mobileApp->id,
            'locale_id' => $englishLocale->id,
        ]);
        $mobileApp->update(['source_language_id' => $enMobile->id]);

        ProjectLanguages::create([
            'project_id' => $mobileApp->id,
            'locale_id' => $japaneseLocale->id,
            'inherit_locale_id' => $enMobile->id,
        ]);

        ProjectLanguages::create([
            'project_id' => $mobileApp->id,
            'locale_id' => $chineseLocale->id,
            'inherit_locale_id' => $enMobile->id,
        ]);

        // Project 3: Marketing Website
        $website = Project::create([
            'name' => 'Marketing Website',
            'icon' => 'heroicon-o-globe-alt',
            'homepage' => 'https://www.example.com',
            'description' => 'Corporate website content including landing pages, blog posts, and marketing materials.',
            'fallback_behavior' => 'inherit',
            'missing_translation_behavior' => 'show_key',
            'default_export_format' => 'php',
        ]);

        $enWebsite = ProjectLanguages::create([
            'project_id' => $website->id,
            'locale_id' => $englishLocale->id,
        ]);
        $website->update(['source_language_id' => $enWebsite->id]);

        ProjectLanguages::create([
            'project_id' => $website->id,
            'locale_id' => $frenchLocale->id,
            'inherit_locale_id' => $enWebsite->id,
        ]);

        // Portuguese with Brazil variant
        $ptLang = ProjectLanguages::create([
            'project_id' => $website->id,
            'locale_id' => $portugueseLocale->id,
            'inherit_locale_id' => $enWebsite->id,
        ]);

        ProjectLanguages::create([
            'project_id' => $website->id,
            'locale_id' => $portugueseLocale->id,
            'inherit_locale_id' => $ptLang->id,
            'suffix_name' => 'Brazil',
            'suffix_code' => 'BR',
        ]);

        // Arabic (RTL language)
        ProjectLanguages::create([
            'project_id' => $website->id,
            'locale_id' => $arabicLocale->id,
            'inherit_locale_id' => $enWebsite->id,
            'is_rtl' => true,
        ]);

        $this->command->info('Created 3 sample projects with languages.');
    }
}
