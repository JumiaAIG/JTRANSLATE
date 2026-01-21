<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectStatistic extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'project_language_id',
        'total_keys',
        'translated_keys',
        'reviewed_keys',
        'published_keys',
        'completion_percentage',
        'total_words',
        'total_characters',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'completion_percentage' => 'decimal:2',
    ];

    /**
     * @return BelongsTo
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo
     */
    public function projectLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'project_language_id');
    }

    /**
     * Recalculate statistics for a project
     *
     * @param Project $project
     * @return void
     */
    public static function recalculateForProject(Project $project): void
    {
        $totalKeys = $project->keys()->withoutTrashed()->count();

        // Update or create global project statistics
        static::updateOrCreate(
            ['project_id' => $project->id, 'project_language_id' => null],
            [
                'total_keys' => $totalKeys,
                'translated_keys' => $project->keys()->withoutTrashed()
                    ->whereHas('translations', fn ($q) => $q->whereIn('status', ['translated', 'reviewed', 'published']))
                    ->count(),
                'reviewed_keys' => $project->keys()->withoutTrashed()
                    ->whereHas('translations', fn ($q) => $q->whereIn('status', ['reviewed', 'published']))
                    ->count(),
                'published_keys' => $project->keys()->withoutTrashed()
                    ->whereHas('translations', fn ($q) => $q->where('status', 'published'))
                    ->count(),
            ]
        );

        // Update statistics per language
        foreach ($project->projectLanguages as $language) {
            $translatedCount = KeyTranslations::where('project_language_id', $language->id)
                ->whereIn('status', ['translated', 'reviewed', 'published'])
                ->count();

            $reviewedCount = KeyTranslations::where('project_language_id', $language->id)
                ->whereIn('status', ['reviewed', 'published'])
                ->count();

            $publishedCount = KeyTranslations::where('project_language_id', $language->id)
                ->where('status', 'published')
                ->count();

            $completionPercentage = $totalKeys > 0
                ? round(($translatedCount / $totalKeys) * 100, 2)
                : 0;

            static::updateOrCreate(
                ['project_id' => $project->id, 'project_language_id' => $language->id],
                [
                    'total_keys' => $totalKeys,
                    'translated_keys' => $translatedCount,
                    'reviewed_keys' => $reviewedCount,
                    'published_keys' => $publishedCount,
                    'completion_percentage' => $completionPercentage,
                ]
            );
        }
    }
}
