<?php

namespace App\Services\Export\Formatters;

use App\Services\Export\ExportResult;

interface FormatterInterface
{
    /**
     * Format translations array into output string
     *
     * @param  array<string, string>  $translations  Key-value pairs of translations
     * @param  array<string, mixed>  $options  Format-specific options
     */
    public function format(array $translations, array $options = []): ExportResult;

    /**
     * Get the format identifier
     */
    public function getFormat(): string;

    /**
     * Get the content type for HTTP response
     */
    public function getContentType(): string;

    /**
     * Get the file extension
     */
    public function getExtension(): string;
}
