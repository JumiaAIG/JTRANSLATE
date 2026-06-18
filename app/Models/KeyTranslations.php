<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KeyTranslations extends Model
{
    use SoftDeletes;

    /**
     * Translation status workflow
     */
    public const STATUSES = [
        'draft' => 'Draft',
        'translated' => 'Translated',
        'reviewed' => 'Reviewed',
        'published' => 'Published',
    ];

    /**
     * Status badge colors for Filament
     */
    public const STATUS_COLORS = [
        'draft' => 'gray',
        'translated' => 'info',
        'reviewed' => 'warning',
        'published' => 'success',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key_id',
        'project_language_id',
        'translation',
        'status',
        'last_modified_by_id',
        'is_machine_translated',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_machine_translated' => 'boolean',
    ];

    /**
     * @return BelongsTo
     */
    public function key(): BelongsTo
    {
        return $this->belongsTo(Keys::class);
    }

    /**
     * @return BelongsTo
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'project_language_id');
    }

    /**
     * @return BelongsTo
     */
    public function lastModifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_modified_by_id');
    }

    /**
     * @return HasMany
     */
    public function history(): HasMany
    {
        return $this->hasMany(TranslationHistory::class, 'key_translation_id')
            ->orderByDesc('created_at');
    }

    /**
     * Check if translation is empty or not set
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty(trim($this->translation ?? ''));
    }

    /**
     * Get word count
     *
     * @return int
     */
    public function getWordCount(): int
    {
        return str_word_count($this->translation ?? '');
    }

    /**
     * Get character count
     *
     * @return int
     */
    public function getCharacterCount(): int
    {
        return mb_strlen($this->translation ?? '');
    }
}
