<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\KeyTranslations;
use App\Models\Keys;
use App\Models\Project;
use App\Models\ProjectLanguages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TranslationController extends Controller
{
    /**
     * List translations for a project
     */
    public function index(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        $query = KeyTranslations::query()
            ->whereHas('key', function ($q) use ($project) {
                $q->where('project_id', $project->id)->withoutTrashed();
            })
            ->with(['key', 'language.locale'])
            ->withoutTrashed();

        // Filter by language
        if ($request->has('language_id')) {
            $query->where('project_language_id', $request->input('language_id'));
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by key
        if ($request->has('key_id')) {
            $query->where('key_id', $request->input('key_id'));
        }

        $perPage = min($request->input('per_page', 50), 100);
        $translations = $query->paginate($perPage);

        return response()->json([
            'data' => $translations->map(fn ($trans) => [
                'id' => $trans->id,
                'key_id' => $trans->key_id,
                'key' => $trans->key?->key,
                'language_id' => $trans->project_language_id,
                'language_code' => $trans->language?->locale_code,
                'translation' => $trans->translation,
                'status' => $trans->status,
                'is_machine_translated' => $trans->is_machine_translated,
                'updated_at' => $trans->updated_at->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $translations->currentPage(),
                'last_page' => $translations->lastPage(),
                'per_page' => $translations->perPage(),
                'total' => $translations->total(),
            ],
        ]);
    }

    /**
     * Create or update a translation
     */
    public function store(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        $validated = $request->validate([
            'key_id' => 'required|exists:keys,id',
            'language_id' => 'required|exists:project_languages,id',
            'translation' => 'required|string',
            'status' => 'nullable|in:draft,translated,reviewed,published',
            'is_machine_translated' => 'nullable|boolean',
        ]);

        // Verify key belongs to project
        $key = Keys::where('project_id', $project->id)->findOrFail($validated['key_id']);

        // Verify language belongs to project
        $language = ProjectLanguages::where('project_id', $project->id)->findOrFail($validated['language_id']);

        $translation = KeyTranslations::updateOrCreate(
            [
                'key_id' => $key->id,
                'project_language_id' => $language->id,
            ],
            [
                'translation' => $validated['translation'],
                'status' => $validated['status'] ?? 'draft',
                'is_machine_translated' => $validated['is_machine_translated'] ?? false,
                'last_modified_by_id' => Auth::id(),
            ]
        );

        return response()->json([
            'data' => [
                'id' => $translation->id,
                'key_id' => $translation->key_id,
                'language_id' => $translation->project_language_id,
                'translation' => $translation->translation,
                'status' => $translation->status,
                'is_machine_translated' => $translation->is_machine_translated,
                'updated_at' => $translation->updated_at->toIso8601String(),
            ],
            'message' => 'Translation saved successfully',
        ], $translation->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Bulk create or update translations
     */
    public function bulkStore(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        $validated = $request->validate([
            'translations' => 'required|array|max:100',
            'translations.*.key_id' => 'required|exists:keys,id',
            'translations.*.language_id' => 'required|exists:project_languages,id',
            'translations.*.translation' => 'required|string',
            'translations.*.status' => 'nullable|in:draft,translated,reviewed,published',
            'translations.*.is_machine_translated' => 'nullable|boolean',
        ]);

        $results = [];
        $errors = [];

        foreach ($validated['translations'] as $index => $translationData) {
            try {
                // Verify key belongs to project
                $key = Keys::where('project_id', $project->id)->find($translationData['key_id']);
                if (! $key) {
                    $errors[] = ['index' => $index, 'error' => 'Key not found in project'];

                    continue;
                }

                // Verify language belongs to project
                $language = ProjectLanguages::where('project_id', $project->id)->find($translationData['language_id']);
                if (! $language) {
                    $errors[] = ['index' => $index, 'error' => 'Language not found in project'];

                    continue;
                }

                $translation = KeyTranslations::updateOrCreate(
                    [
                        'key_id' => $key->id,
                        'project_language_id' => $language->id,
                    ],
                    [
                        'translation' => $translationData['translation'],
                        'status' => $translationData['status'] ?? 'draft',
                        'is_machine_translated' => $translationData['is_machine_translated'] ?? false,
                        'last_modified_by_id' => Auth::id(),
                    ]
                );

                $results[] = [
                    'id' => $translation->id,
                    'key_id' => $translation->key_id,
                    'language_id' => $translation->project_language_id,
                ];
            } catch (\Exception $e) {
                $errors[] = ['index' => $index, 'error' => $e->getMessage()];
            }
        }

        return response()->json([
            'data' => [
                'saved' => count($results),
                'failed' => count($errors),
                'results' => $results,
                'errors' => $errors,
            ],
            'message' => sprintf('Saved %d translations, %d failed', count($results), count($errors)),
        ]);
    }

    /**
     * Delete a translation
     */
    public function destroy(Request $request, int $project, int $translation): JsonResponse
    {
        $project = Project::findOrFail($project);

        $translation = KeyTranslations::whereHas('key', function ($q) use ($project) {
            $q->where('project_id', $project->id);
        })->findOrFail($translation);

        $translation->delete();

        return response()->json([
            'message' => 'Translation deleted successfully',
        ]);
    }
}
