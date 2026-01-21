<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExportConfiguration;
use App\Models\Project;
use App\Models\ProjectLanguages;
use App\Services\Export\ExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private ExportService $exportService;

    public function __construct(ExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    /**
     * List available export options
     */
    public function options(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        return response()->json([
            'data' => [
                'available_formats' => $this->exportService->getAvailableFormats(),
                'default_format' => $project->default_export_format,
                'languages' => $project->projectLanguages()
                    ->with('locale')
                    ->withoutTrashed()
                    ->get()
                    ->map(fn ($lang) => [
                        'id' => $lang->id,
                        'code' => $lang->locale_code,
                        'name' => $lang->display_name,
                    ]),
                'configurations' => $project->exportConfigurations->map(fn ($config) => [
                    'id' => $config->id,
                    'name' => $config->name,
                    'format' => $config->format,
                    'is_default' => $config->is_default,
                ]),
            ],
        ]);
    }

    /**
     * Export a single language
     */
    public function exportLanguage(Request $request, int $project, string $locale, string $format): StreamedResponse
    {
        $project = Project::findOrFail($project);

        // Find language by locale code
        $language = $this->findLanguageByLocale($project, $locale);

        if (! $language) {
            abort(404, "Language '{$locale}' not found in project");
        }

        // Parse options from query params
        $statusFilter = $request->has('status')
            ? explode(',', $request->input('status'))
            : null;
        $labelIds = $request->has('labels')
            ? array_map('intval', explode(',', $request->input('labels')))
            : null;
        $includeEmpty = $request->boolean('include_empty', false);
        $nested = $request->boolean('nested', false);

        $result = $this->exportService->exportLanguage(
            $project,
            $language,
            $format,
            $labelIds,
            $statusFilter,
            $includeEmpty,
            ['nested' => $nested]
        );

        $filename = $result->getFilename($language->locale_code, $project->name);

        return response()->streamDownload(function () use ($result) {
            echo $result->content;
        }, $filename, [
            'Content-Type' => $result->contentType,
            'X-Key-Count' => $result->keyCount,
            'X-Translation-Count' => $result->translationCount,
        ]);
    }

    /**
     * Export all languages as ZIP
     */
    public function exportAll(Request $request, int $project, string $format): BinaryFileResponse
    {
        $project = Project::findOrFail($project);

        // Parse options from query params
        $statusFilter = $request->has('status')
            ? explode(',', $request->input('status'))
            : null;
        $labelIds = $request->has('labels')
            ? array_map('intval', explode(',', $request->input('labels')))
            : null;
        $languageIds = $request->has('languages')
            ? array_map('intval', explode(',', $request->input('languages')))
            : null;
        $includeEmpty = $request->boolean('include_empty', false);
        $nested = $request->boolean('nested', false);

        $zipPath = $this->exportService->exportAll(
            $project,
            $format,
            $languageIds,
            $labelIds,
            $statusFilter,
            $includeEmpty,
            ['nested' => $nested]
        );

        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $project->name) . '_translations.zip';

        return response()
            ->download($zipPath, $filename, [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Find language by locale code
     */
    private function findLanguageByLocale(Project $project, string $locale): ?ProjectLanguages
    {
        // Try exact match first (e.g., "en" or "pt_BR")
        return $project->projectLanguages()
            ->withoutTrashed()
            ->with('locale')
            ->get()
            ->first(function ($language) use ($locale) {
                return $language->locale_code === $locale
                    || $language->locale->locale === $locale;
            });
    }
}
