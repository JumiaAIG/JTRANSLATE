<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Keys;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KeyController extends Controller
{
    /**
     * List all keys for a project
     */
    public function index(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        $query = $project->keys()
            ->withoutTrashed()
            ->with('labels');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by label
        if ($request->has('label_id')) {
            $query->whereHas('labels', function ($q) use ($request) {
                $q->where('key_labels.id', $request->input('label_id'));
            });
        }

        // Search by key
        if ($request->has('search')) {
            $query->where('key', 'like', '%' . $request->input('search') . '%');
        }

        $perPage = min($request->input('per_page', 50), 100);
        $keys = $query->paginate($perPage);

        return response()->json([
            'data' => $keys->map(fn ($key) => [
                'id' => $key->id,
                'key' => $key->key,
                'instructions' => $key->instructions,
                'status' => $key->status,
                'labels' => $key->labels->map(fn ($label) => [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                ]),
                'created_at' => $key->created_at->toIso8601String(),
                'updated_at' => $key->updated_at->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $keys->currentPage(),
                'last_page' => $keys->lastPage(),
                'per_page' => $keys->perPage(),
                'total' => $keys->total(),
            ],
        ]);
    }

    /**
     * Get a single key
     */
    public function show(Request $request, int $project, int $key): JsonResponse
    {
        $project = Project::findOrFail($project);
        $key = $project->keys()->withoutTrashed()->with(['labels', 'translations.language.locale'])->findOrFail($key);

        return response()->json([
            'data' => [
                'id' => $key->id,
                'key' => $key->key,
                'instructions' => $key->instructions,
                'status' => $key->status,
                'labels' => $key->labels->map(fn ($label) => [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                ]),
                'translations' => $key->translations->map(fn ($trans) => [
                    'id' => $trans->id,
                    'language_id' => $trans->project_language_id,
                    'language_code' => $trans->language?->locale_code,
                    'translation' => $trans->translation,
                    'status' => $trans->status,
                    'is_machine_translated' => $trans->is_machine_translated,
                ]),
                'created_at' => $key->created_at->toIso8601String(),
                'updated_at' => $key->updated_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Create a new key
     */
    public function store(Request $request, int $project): JsonResponse
    {
        $project = Project::findOrFail($project);

        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('keys')->where('project_id', $project->id),
            ],
            'instructions' => 'nullable|string',
            'status' => 'nullable|in:active,deprecated,archived',
            'labels' => 'nullable|array',
            'labels.*' => 'exists:key_labels,id',
        ]);

        $key = Keys::create([
            'project_id' => $project->id,
            'key' => $validated['key'],
            'instructions' => $validated['instructions'] ?? null,
            'status' => $validated['status'] ?? 'active',
            'created_by_id' => Auth::id(),
        ]);

        if (! empty($validated['labels'])) {
            $key->labels()->sync($validated['labels']);
        }

        $key->load('labels');

        return response()->json([
            'data' => [
                'id' => $key->id,
                'key' => $key->key,
                'instructions' => $key->instructions,
                'status' => $key->status,
                'labels' => $key->labels->map(fn ($label) => [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                ]),
                'created_at' => $key->created_at->toIso8601String(),
            ],
            'message' => 'Key created successfully',
        ], 201);
    }

    /**
     * Update a key
     */
    public function update(Request $request, int $project, int $key): JsonResponse
    {
        $project = Project::findOrFail($project);
        $key = $project->keys()->withoutTrashed()->findOrFail($key);

        $validated = $request->validate([
            'key' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('keys')->where('project_id', $project->id)->ignore($key->id),
            ],
            'instructions' => 'nullable|string',
            'status' => 'nullable|in:active,deprecated,archived',
            'labels' => 'nullable|array',
            'labels.*' => 'exists:key_labels,id',
        ]);

        $key->update([
            'key' => $validated['key'] ?? $key->key,
            'instructions' => $validated['instructions'] ?? $key->instructions,
            'status' => $validated['status'] ?? $key->status,
        ]);

        if (isset($validated['labels'])) {
            $key->labels()->sync($validated['labels']);
        }

        $key->load('labels');

        return response()->json([
            'data' => [
                'id' => $key->id,
                'key' => $key->key,
                'instructions' => $key->instructions,
                'status' => $key->status,
                'labels' => $key->labels->map(fn ($label) => [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                ]),
                'updated_at' => $key->updated_at->toIso8601String(),
            ],
            'message' => 'Key updated successfully',
        ]);
    }

    /**
     * Delete a key
     */
    public function destroy(Request $request, int $project, int $key): JsonResponse
    {
        $project = Project::findOrFail($project);
        $key = $project->keys()->withoutTrashed()->findOrFail($key);

        $key->delete();

        return response()->json([
            'message' => 'Key deleted successfully',
        ]);
    }
}
