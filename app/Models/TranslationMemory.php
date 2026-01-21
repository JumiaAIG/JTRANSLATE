<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranslationMemory extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'translation_memory';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'source_language_id',
        'target_language_id',
        'source_text',
        'source_hash',
        'target_text',
        'usage_count',
        'is_verified',
        'created_by_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_verified' => 'boolean',
    ];

    /**
     * Generate source hash for lookup
     *
     * @param string $text
     * @return string
     */
    public static function generateHash(string $text): string
    {
        // Normalize text: lowercase, trim, collapse whitespace
        $normalized = preg_replace('/\s+/', ' ', strtolower(trim($text)));

        return hash('sha256', $normalized);
    }

    /**
     * Find matching translations from memory
     *
     * @param int $projectId
     * @param int $sourceLanguageId
     * @param int $targetLanguageId
     * @param string $sourceText
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function findMatches(
        int $projectId,
        int $sourceLanguageId,
        int $targetLanguageId,
        string $sourceText,
        int $limit = 5
    ): \Illuminate\Database\Eloquent\Collection {
        $hash = static::generateHash($sourceText);

        return static::where('project_id', $projectId)
            ->where('source_language_id', $sourceLanguageId)
            ->where('target_language_id', $targetLanguageId)
            ->where('source_hash', $hash)
            ->orderByDesc('is_verified')
            ->orderByDesc('usage_count')
            ->limit($limit)
            ->get();
    }

    /**
     * Add or update translation memory entry
     *
     * @param int $projectId
     * @param int $sourceLanguageId
     * @param int $targetLanguageId
     * @param string $sourceText
     * @param string $targetText
     * @param int|null $userId
     * @return static
     */
    public static function addEntry(
        int $projectId,
        int $sourceLanguageId,
        int $targetLanguageId,
        string $sourceText,
        string $targetText,
        ?int $userId = null
    ): static {
        $hash = static::generateHash($sourceText);

        $entry = static::where('project_id', $projectId)
            ->where('source_hash', $hash)
            ->where('target_language_id', $targetLanguageId)
            ->first();

        if ($entry) {
            $entry->increment('usage_count');
            $entry->update(['target_text' => $targetText]);

            return $entry;
        }

        return static::create([
            'project_id' => $projectId,
            'source_language_id' => $sourceLanguageId,
            'target_language_id' => $targetLanguageId,
            'source_text' => $sourceText,
            'source_hash' => $hash,
            'target_text' => $targetText,
            'created_by_id' => $userId,
        ]);
    }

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
    public function sourceLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'source_language_id');
    }

    /**
     * @return BelongsTo
     */
    public function targetLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'target_language_id');
    }

    /**
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
