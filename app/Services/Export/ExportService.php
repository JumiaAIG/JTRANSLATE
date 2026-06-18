<?php

namespace App\Services\Export;

use App\Models\Keys;
use App\Models\Project;
use App\Models\ProjectLanguages;
use App\Services\Export\Formatters\FormatterInterface;
use App\Services\Export\Formatters\JsonFormatter;
use App\Services\Export\Formatters\PhpArrayFormatter;
use App\Services\Export\Formatters\XmlFormatter;
use Illuminate\Support\Collection;
use ZipArchive;

class ExportService
{
    private TranslationResolver $resolver;

    /** @var array<string, FormatterInterface> */
    private array $formatters = [];

    public function __construct(?TranslationResolver $resolver = null)
    {
        $this->resolver = $resolver ?? new TranslationResolver;

        // Register default formatters
        $this->registerFormatter(new JsonFormatter);
        $this->registerFormatter(new PhpArrayFormatter);
        $this->registerFormatter(new XmlFormatter);
    }

    /**
     * Register a formatter
     */
    public function registerFormatter(FormatterInterface $formatter): void
    {
        $this->formatters[$formatter->getFormat()] = $formatter;
    }

    /**
     * Get available formats
     *
     * @return array<string>
     */
    public function getAvailableFormats(): array
    {
        return array_keys($this->formatters);
    }

    /**
     * Export translations for a single language
     *
     * @param  array<int>|null  $labelIds
     * @param  array<string>|null  $statusFilter
     * @param  array<string, mixed>  $formatOptions
     */
    public function exportLanguage(
        Project $project,
        ProjectLanguages $language,
        string $format = 'json',
        ?array $labelIds = null,
        ?array $statusFilter = null,
        bool $includeEmpty = false,
        array $formatOptions = []
    ): ExportResult {
        $formatter = $this->getFormatter($format);
        $keys = $this->getKeys($project, $labelIds);

        $translations = $this->resolver->resolveTranslations(
            $project,
            $language,
            $keys,
            $statusFilter,
            $includeEmpty
        );

        return $formatter->format($translations, $formatOptions);
    }

    /**
     * Export translations for multiple languages as a ZIP file
     *
     * @param  array<int>|null  $languageIds
     * @param  array<int>|null  $labelIds
     * @param  array<string>|null  $statusFilter
     * @param  array<string, mixed>  $formatOptions
     */
    public function exportAll(
        Project $project,
        string $format = 'json',
        ?array $languageIds = null,
        ?array $labelIds = null,
        ?array $statusFilter = null,
        bool $includeEmpty = false,
        array $formatOptions = []
    ): string {
        $formatter = $this->getFormatter($format);
        $keys = $this->getKeys($project, $labelIds);

        $languagesQuery = $project->projectLanguages()->with('locale');
        if ($languageIds) {
            $languagesQuery->whereIn('id', $languageIds);
        }
        $languages = $languagesQuery->get();

        // Create a temporary ZIP file
        $tempFile = tempnam(sys_get_temp_dir(), 'jtranslate_export_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($languages as $language) {
            $translations = $this->resolver->resolveTranslations(
                $project,
                $language,
                $keys,
                $statusFilter,
                $includeEmpty
            );

            $result = $formatter->format($translations, $formatOptions);
            $filename = $result->getFilename($language->locale_code, $project->name);

            $zip->addFromString($filename, $result->content);
        }

        $zip->close();

        return $tempFile;
    }

    /**
     * Get the formatter for a format
     *
     * @throws \InvalidArgumentException
     */
    private function getFormatter(string $format): FormatterInterface
    {
        if (! isset($this->formatters[$format])) {
            throw new \InvalidArgumentException(
                "Unknown export format: {$format}. Available formats: " . implode(', ', $this->getAvailableFormats())
            );
        }

        return $this->formatters[$format];
    }

    /**
     * Get keys for export
     *
     * @param  array<int>|null  $labelIds
     * @return Collection<int, Keys>
     */
    private function getKeys(Project $project, ?array $labelIds): Collection
    {
        $query = $project->keys()
            ->where('status', 'active')
            ->withoutTrashed();

        if ($labelIds) {
            $query->whereHas('labels', function ($q) use ($labelIds) {
                $q->whereIn('key_labels.id', $labelIds);
            });
        }

        return $query->get();
    }
}
