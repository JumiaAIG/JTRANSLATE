<?php

namespace App\Services\Translation\Providers;

interface TranslationProviderInterface
{
    /**
     * Get the provider name
     */
    public function getName(): string;

    /**
     * Check if the provider is configured and available
     */
    public function isAvailable(): bool;

    /**
     * Translate text from source language to target language
     *
     * @param  string  $text  The text to translate
     * @param  string  $sourceLocale  Source language code (e.g., 'en')
     * @param  string  $targetLocale  Target language code (e.g., 'fr')
     * @param  array<string, mixed>  $context  Additional context (e.g., instructions, glossary terms)
     * @return string The translated text
     *
     * @throws \Exception If translation fails
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale, array $context = []): string;

    /**
     * Translate multiple texts in batch
     *
     * @param  array<string>  $texts  Array of texts to translate
     * @param  string  $sourceLocale  Source language code
     * @param  string  $targetLocale  Target language code
     * @param  array<string, mixed>  $context  Additional context
     * @return array<string> Array of translated texts
     *
     * @throws \Exception If translation fails
     */
    public function translateBatch(array $texts, string $sourceLocale, string $targetLocale, array $context = []): array;
}
