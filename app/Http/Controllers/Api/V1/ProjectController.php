<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * Get project information
     */
    public function show(Request $request, int $project): JsonResponse
    {
        $project = Project::with(['projectLanguages.locale', 'sourceLanguage.locale'])
            ->findOrFail($project);

        return response()->json([
            'data' => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'homepage' => $project->homepage,
                'source_language' => $project->sourceLanguage ? [
                    'id' => $project->sourceLanguage->id,
                    'code' => $project->sourceLanguage->locale_code,
                    'name' => $project->sourceLanguage->display_name,
                ] : null,
                'fallback_behavior' => $project->fallback_behavior,
                'missing_translation_behavior' => $project->missing_translation_behavior,
                'default_export_format' => $project->default_export_format,
                'created_at' => $project->created_at->toIso8601String(),
                'updated_at' => $project->updated_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Get project languages
     */
    public function languages(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);
        $languages = $project->projectLanguages()
            ->with('locale')
            ->withoutTrashed()
            ->get();

        return response()->json([
            'data' => $languages->map(fn ($lang) => [
                'id' => $lang->id,
                'code' => $lang->locale_code,
                'name' => $lang->display_name,
                'locale' => $lang->locale->locale,
                'is_rtl' => $lang->isRtl(),
                'is_source' => $lang->id === $project->source_language_id,
                'fallback_language_id' => $lang->fallback_project_language_id,
            ]),
        ]);
    }

    /**
     * Get project statistics
     */
    public function stats(Request $request, int $project): JsonResponse
    {
        $project = Project::with(['statistics.projectLanguage.locale'])
            ->findOrFail($project);

        $globalStats = $project->globalStatistic;
        $languageStats = $project->statistics()
            ->whereNotNull('project_language_id')
            ->with('projectLanguage.locale')
            ->get();

        return response()->json([
            'data' => [
                'global' => $globalStats ? [
                    'total_keys' => $globalStats->total_keys,
                    'translated_keys' => $globalStats->translated_keys,
                    'reviewed_keys' => $globalStats->reviewed_keys,
                    'published_keys' => $globalStats->published_keys,
                ] : null,
                'by_language' => $languageStats->map(fn ($stat) => [
                    'language_id' => $stat->project_language_id,
                    'language_code' => $stat->projectLanguage?->locale_code,
                    'language_name' => $stat->projectLanguage?->display_name,
                    'total_keys' => $stat->total_keys,
                    'translated_keys' => $stat->translated_keys,
                    'reviewed_keys' => $stat->reviewed_keys,
                    'published_keys' => $stat->published_keys,
                    'completion_percentage' => (float) $stat->completion_percentage,
                ]),
            ],
        ]);
    }
}
