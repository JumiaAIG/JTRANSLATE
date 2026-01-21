<?php

namespace App\Services\Export\Formatters;

use App\Services\Export\ExportResult;

class JsonFormatter implements FormatterInterface
{
    public function format(array $translations, array $options = []): ExportResult
    {
        $prettyPrint = $options['pretty'] ?? true;
        $flags = JSON_UNESCAPED_UNICODE;

        if ($prettyPrint) {
            $flags |= JSON_PRETTY_PRINT;
        }

        // Support nested structure (dot notation to nested array)
        if ($options['nested'] ?? false) {
            $translations = $this->toNestedArray($translations);
        }

        $content = json_encode($translations, $flags);

        return new ExportResult(
            content: $content,
            contentType: $this->getContentType(),
            extension: $this->getExtension(),
            keyCount: count($translations),
            translationCount: count(array_filter($translations, fn ($v) => ! empty($v))),
        );
    }

    public function getFormat(): string
    {
        return 'json';
    }

    public function getContentType(): string
    {
        return 'application/json';
    }

    public function getExtension(): string
    {
        return 'json';
    }

    /**
     * Convert dot notation keys to nested array
     */
    private function toNestedArray(array $translations): array
    {
        $result = [];

        foreach ($translations as $key => $value) {
            $parts = explode('.', $key);
            $current = &$result;

            foreach ($parts as $i => $part) {
                if ($i === count($parts) - 1) {
                    $current[$part] = $value;
                } else {
                    if (! isset($current[$part]) || ! is_array($current[$part])) {
                        $current[$part] = [];
                    }
                    $current = &$current[$part];
                }
            }
        }

        return $result;
    }
}
