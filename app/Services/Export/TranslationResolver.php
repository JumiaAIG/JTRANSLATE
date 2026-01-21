<?php

namespace App\Services\Export;

use App\Models\KeyTranslations;
use App\Models\Project;
use App\Models\ProjectLanguages;
use Illuminate\Support\Collection;

class TranslationResolver
{
    /**
     * Resolve translations for a language with fallback handling
     *
     * @param  Collection<int, \App\Models\Keys>  $keys
     * @param  array<string>|null  $statusFilter
     * @return array<string, string>
     */
    public function resolveTranslations(
        Project $project,
        ProjectLanguages $language,
        Collection $keys,
        ?array $statusFilter = null,
        bool $includeEmpty = false
    ): array {
        $translations = [];
        $fallbackChain = $this->buildFallbackChain($project, $language);

        foreach ($keys as $key) {
            $value = $this->resolveTranslationValue(
                $key->id,
                $language->id,
                $fallbackChain,
                $project->fallback_behavior,
                $statusFilter
            );

            // Apply missing translation behavior if no value found
            if ($value === null) {
                $value = match ($project->missing_translation_behavior) {
                    'show_key' => $key->key,
                    'empty' => '',
                    'null' => null,
                    default => $key->key,
                };
            }

            // Include in result based on settings
            if ($value !== null || $includeEmpty) {
                $translations[$key->key] = $value ?? '';
            }
        }

        return $translations;
    }

    /**
     * Build the fallback chain for a language
     *
     * @return array<int>
     */
    private function buildFallbackChain(Project $project, ProjectLanguages $language): array
    {
        $chain = [];

        // Add explicit fallback language if set
        if ($language->fallback_project_language_id) {
            $chain = array_merge($chain, $this->getLanguageFallbackChain($language));
        }

        // Add source language as final fallback (if configured)
        if ($project->fallback_behavior === 'source_key' && $project->source_language_id) {
            if (! in_array($project->source_language_id, $chain)) {
                $chain[] = $project->source_language_id;
            }
        }

        return $chain;
    }

    /**
     * Get the fallback chain for a specific language
     *
     * @return array<int>
     */
    private function getLanguageFallbackChain(ProjectLanguages $language): array
    {
        return $language->getFallbackChain();
    }

    /**
     * Resolve the translation value with fallback
     *
     * @param  array<int>  $fallbackChain
     * @param  array<string>|null  $statusFilter
     */
    private function resolveTranslationValue(
        int $keyId,
        int $languageId,
        array $fallbackChain,
        string $fallbackBehavior,
        ?array $statusFilter
    ): ?string {
        // Try direct translation first
        $translation = $this->findTranslation($keyId, $languageId, $statusFilter);

        if ($translation !== null && $translation !== '') {
            return $translation;
        }

        // If inherit behavior, try fallback chain
        if ($fallbackBehavior === 'inherit') {
            foreach ($fallbackChain as $fallbackLanguageId) {
                $fallbackTranslation = $this->findTranslation($keyId, $fallbackLanguageId, $statusFilter);

                if ($fallbackTranslation !== null && $fallbackTranslation !== '') {
                    return $fallbackTranslation;
                }
            }
        }

        // Apply fallback behavior
        return match ($fallbackBehavior) {
            'empty' => '',
            'null' => null,
            default => null,
        };
    }

    /**
     * Find a translation for a key and language
     *
     * @param  array<string>|null  $statusFilter
     */
    private function findTranslation(int $keyId, int $languageId, ?array $statusFilter): ?string
    {
        $query = KeyTranslations::where('key_id', $keyId)
            ->where('project_language_id', $languageId)
            ->whereNull('deleted_at');

        if ($statusFilter) {
            $query->whereIn('status', $statusFilter);
        }

        $translation = $query->first();

        return $translation?->translation;
    }
}
