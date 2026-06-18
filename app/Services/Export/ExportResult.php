<?php

namespace App\Services\Export;

class ExportResult
{
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly string $extension,
        public readonly int $keyCount = 0,
        public readonly int $translationCount = 0,
    ) {}

    /**
     * Get suggested filename
     */
    public function getFilename(string $localeCode, string $projectName = 'translations'): string
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $projectName);

        return "{$safeName}_{$localeCode}.{$this->extension}";
    }
}
