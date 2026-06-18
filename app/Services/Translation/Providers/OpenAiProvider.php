<?php

namespace App\Services\Translation\Providers;

use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiProvider implements TranslationProviderInterface
{
    private IntegrationSettings $settings;

    public function __construct(?IntegrationSettings $settings = null)
    {
        $this->settings = $settings ?? app(IntegrationSettings::class);
    }

    public function getName(): string
    {
        return 'OpenAI GPT';
    }

    public function isAvailable(): bool
    {
        return $this->settings->openai_active && ! empty($this->settings->openai_key);
    }

    public function translate(string $text, string $sourceLocale, string $targetLocale, array $context = []): string
    {
        if (! $this->isAvailable()) {
            throw new \Exception('OpenAI provider is not configured or disabled.');
        }

        $systemPrompt = $this->buildSystemPrompt($sourceLocale, $targetLocale, $context);
        $userPrompt = $this->buildUserPrompt($text, $context);

        try {
            $response = Http::withToken($this->settings->openai_key)
                ->timeout(30)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 4096,
                ]);

            if (! $response->successful()) {
                Log::error('OpenAI API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('OpenAI API request failed: ' . $response->status());
            }

            $result = $response->json();

            return trim($result['choices'][0]['message']['content'] ?? '');
        } catch (\Exception $e) {
            Log::error('OpenAI translation error', [
                'error' => $e->getMessage(),
                'source_locale' => $sourceLocale,
                'target_locale' => $targetLocale,
            ]);
            throw $e;
        }
    }

    public function translateBatch(array $texts, string $sourceLocale, string $targetLocale, array $context = []): array
    {
        if (! $this->isAvailable()) {
            throw new \Exception('OpenAI provider is not configured or disabled.');
        }

        if (empty($texts)) {
            return [];
        }

        $systemPrompt = $this->buildSystemPrompt($sourceLocale, $targetLocale, $context);
        $userPrompt = $this->buildBatchUserPrompt($texts, $context);

        try {
            $response = Http::withToken($this->settings->openai_key)
                ->timeout(60)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 8192,
                ]);

            if (! $response->successful()) {
                Log::error('OpenAI batch API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('OpenAI API request failed: ' . $response->status());
            }

            $result = $response->json();
            $content = $result['choices'][0]['message']['content'] ?? '';

            return $this->parseBatchResponse($content, count($texts));
        } catch (\Exception $e) {
            Log::error('OpenAI batch translation error', [
                'error' => $e->getMessage(),
                'source_locale' => $sourceLocale,
                'target_locale' => $targetLocale,
                'count' => count($texts),
            ]);
            throw $e;
        }
    }

    private function buildSystemPrompt(string $sourceLocale, string $targetLocale, array $context): string
    {
        $prompt = "You are a professional translator. Translate the following text from {$sourceLocale} to {$targetLocale}. ";
        $prompt .= 'Preserve all formatting, placeholders (like {variable}), and HTML tags exactly as they appear. ';
        $prompt .= 'Only return the translated text, no explanations or additional text.';

        if (! empty($context['instructions'])) {
            $prompt .= "\n\nTranslation instructions: " . $context['instructions'];
        }

        if (! empty($context['glossary'])) {
            $prompt .= "\n\nTerminology to use:";
            foreach ($context['glossary'] as $term => $translation) {
                $prompt .= "\n- \"{$term}\" should be translated as \"{$translation}\"";
            }
        }

        return $prompt;
    }

    private function buildUserPrompt(string $text, array $context): string
    {
        return $text;
    }

    private function buildBatchUserPrompt(array $texts, array $context): string
    {
        $prompt = "Translate each of the following texts. Return ONLY the translations, one per line, in the same order. Do not include numbers or prefixes.\n\n";

        foreach ($texts as $i => $text) {
            $prompt .= "[{$i}] {$text}\n";
        }

        return $prompt;
    }

    private function parseBatchResponse(string $content, int $expectedCount): array
    {
        $lines = array_filter(array_map('trim', explode("\n", $content)));

        // Remove any numbered prefixes
        $results = array_map(function ($line) {
            return preg_replace('/^\[\d+\]\s*/', '', $line);
        }, $lines);

        // Pad or trim to expected count
        while (count($results) < $expectedCount) {
            $results[] = '';
        }

        return array_slice(array_values($results), 0, $expectedCount);
    }
}
