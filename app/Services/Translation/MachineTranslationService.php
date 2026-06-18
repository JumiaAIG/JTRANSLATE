<?php

namespace App\Services\Translation;

use App\Models\GlossaryTerm;
use App\Models\KeyTranslations;
use App\Models\Keys;
use App\Models\Project;
use App\Models\ProjectLanguages;
use App\Services\Translation\Providers\OpenAiProvider;
use App\Services\Translation\Providers\TranslationProviderInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MachineTranslationService
{
    /** @var array<string, TranslationProviderInterface> */
    private array $providers = [];

    private ?string $defaultProvider = null;

    public function __construct()
    {
        // Register default providers
        $this->registerProvider(new OpenAiProvider);
    }

    /**
     * Register a translation provider
     */
    public function registerProvider(TranslationProviderInterface $provider): void
    {
        $name = strtolower($provider->getName());
        $this->providers[$name] = $provider;

        // Set as default if first available provider
        if ($this->defaultProvider === null && $provider->isAvailable()) {
            $this->defaultProvider = $name;
        }
    }

    /**
     * Get available providers
     *
     * @return array<string, bool>
     */
    public function getAvailableProviders(): array
    {
        $result = [];
        foreach ($this->providers as $name => $provider) {
            $result[$name] = $provider->isAvailable();
        }

        return $result;
    }

    /**
     * Translate a single key to a target language
     */
    public function translateKey(
        Keys $key,
        ProjectLanguages $targetLanguage,
        ?string $providerName = null
    ): ?KeyTranslations {
        $project = $key->project;
        $sourceLanguage = $project->sourceLanguage;

        if (! $sourceLanguage) {
            Log::warning('Cannot translate: no source language set', ['project_id' => $project->id]);

            return null;
        }

        // Get source translation
        $sourceTranslation = $key->getTranslationFor($sourceLanguage->id);
        if (! $sourceTranslation || $sourceTranslation->isEmpty()) {
            Log::warning('Cannot translate: no source translation', ['key_id' => $key->id]);

            return null;
        }

        // Get provider
        $provider = $this->getProvider($providerName);
        if (! $provider || ! $provider->isAvailable()) {
            Log::warning('Cannot translate: no provider available');

            return null;
        }

        try {
            // Build context with glossary terms
            $context = $this->buildContext($project, $key, $targetLanguage);

            // Translate
            $translatedText = $provider->translate(
                $sourceTranslation->translation,
                $sourceLanguage->locale->locale,
                $targetLanguage->locale->locale,
                $context
            );

            // Save translation
            return KeyTranslations::updateOrCreate(
                [
                    'key_id' => $key->id,
                    'project_language_id' => $targetLanguage->id,
                ],
                [
                    'translation' => $translatedText,
                    'status' => 'draft',
                    'is_machine_translated' => true,
                    'last_modified_by_id' => Auth::id(),
                ]
            );
        } catch (\Exception $e) {
            Log::error('Machine translation failed', [
                'key_id' => $key->id,
                'target_language_id' => $targetLanguage->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Translate multiple keys in batch
     *
     * @return array<int, KeyTranslations|null>
     */
    public function translateBatch(
        Collection $keys,
        ProjectLanguages $targetLanguage,
        ?string $providerName = null
    ): array {
        if ($keys->isEmpty()) {
            return [];
        }

        $project = $keys->first()->project;
        $sourceLanguage = $project->sourceLanguage;

        if (! $sourceLanguage) {
            Log::warning('Cannot translate batch: no source language set');

            return [];
        }

        $provider = $this->getProvider($providerName);
        if (! $provider || ! $provider->isAvailable()) {
            Log::warning('Cannot translate batch: no provider available');

            return [];
        }

        $results = [];
        $textsToTranslate = [];
        $keyMap = [];

        // Collect texts to translate
        foreach ($keys as $key) {
            $sourceTranslation = $key->getTranslationFor($sourceLanguage->id);
            if ($sourceTranslation && ! $sourceTranslation->isEmpty()) {
                $textsToTranslate[] = $sourceTranslation->translation;
                $keyMap[] = $key;
            }
        }

        if (empty($textsToTranslate)) {
            return [];
        }

        try {
            $context = $this->buildContext($project, null, $targetLanguage);

            $translations = $provider->translateBatch(
                $textsToTranslate,
                $sourceLanguage->locale->locale,
                $targetLanguage->locale->locale,
                $context
            );

            foreach ($translations as $i => $translatedText) {
                $key = $keyMap[$i];

                $results[$key->id] = KeyTranslations::updateOrCreate(
                    [
                        'key_id' => $key->id,
                        'project_language_id' => $targetLanguage->id,
                    ],
                    [
                        'translation' => $translatedText,
                        'status' => 'draft',
                        'is_machine_translated' => true,
                        'last_modified_by_id' => Auth::id(),
                    ]
                );
            }
        } catch (\Exception $e) {
            Log::error('Batch machine translation failed', [
                'count' => count($textsToTranslate),
                'target_language_id' => $targetLanguage->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $results;
    }

    /**
     * Get a suggestion for a translation (without saving)
     */
    public function getSuggestion(
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
        ?string $providerName = null,
        array $context = []
    ): ?string {
        $provider = $this->getProvider($providerName);
        if (! $provider || ! $provider->isAvailable()) {
            return null;
        }

        try {
            return $provider->translate($sourceText, $sourceLocale, $targetLocale, $context);
        } catch (\Exception $e) {
            Log::error('Translation suggestion failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get a provider by name
     */
    private function getProvider(?string $name): ?TranslationProviderInterface
    {
        if ($name === null) {
            $name = $this->defaultProvider;
        }

        if ($name === null) {
            return null;
        }

        return $this->providers[strtolower($name)] ?? null;
    }

    /**
     * Build context for translation
     *
     * @return array<string, mixed>
     */
    private function buildContext(Project $project, ?Keys $key, ProjectLanguages $targetLanguage): array
    {
        $context = [];

        // Add key instructions
        if ($key && $key->instructions) {
            $context['instructions'] = strip_tags($key->instructions);
        }

        // Add glossary terms
        $glossaryTerms = GlossaryTerm::where('project_id', $project->id)
            ->where('is_forbidden', false)
            ->with(['translations' => function ($query) use ($targetLanguage) {
                $query->where('project_language_id', $targetLanguage->id);
            }])
            ->get();

        $glossary = [];
        foreach ($glossaryTerms as $term) {
            $translation = $term->translations->first();
            if ($translation) {
                $glossary[$term->term] = $translation->translation;
            }
        }

        if (! empty($glossary)) {
            $context['glossary'] = $glossary;
        }

        return $context;
    }
}
