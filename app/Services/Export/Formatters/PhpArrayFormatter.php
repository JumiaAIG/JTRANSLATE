<?php

namespace App\Services\Export\Formatters;

use App\Services\Export\ExportResult;

class PhpArrayFormatter implements FormatterInterface
{
    public function format(array $translations, array $options = []): ExportResult
    {
        // Support nested structure
        if ($options['nested'] ?? false) {
            $translations = $this->toNestedArray($translations);
        }

        $export = var_export($translations, true);

        // Make the export more readable
        $export = preg_replace('/^(\s+)/m', '$1$1', $export); // Double indentation
        $export = str_replace("array (\n", "[\n", $export);
        $export = str_replace(')', ']', $export);
        $export = preg_replace('/=>\s+\[/', '=> [', $export);

        $content = "<?php\n\nreturn {$export};\n";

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
        return 'php';
    }

    public function getContentType(): string
    {
        return 'application/x-php';
    }

    public function getExtension(): string
    {
        return 'php';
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
