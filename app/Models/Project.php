<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    /**
     * Fallback behavior options
     */
    public const FALLBACK_BEHAVIORS = [
        'inherit' => 'Use inherited language',
        'source_key' => 'Use source language value',
        'empty' => 'Return empty string',
        'null' => 'Return null',
    ];

    /**
     * Missing translation behavior options
     */
    public const MISSING_TRANSLATION_BEHAVIORS = [
        'show_key' => 'Show the translation key',
        'empty' => 'Return empty string',
        'null' => 'Return null',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'icon',
        'name',
        'homepage',
        'description',
        'source_language_id',
        'fallback_behavior',
        'missing_translation_behavior',
        'default_export_format',
    ];

    /**
     * @return HasMany
     */
    public function projectLanguages(): HasMany
    {
        return $this->hasMany(ProjectLanguages::class);
    }

    /**
     * @return HasMany
     */
    public function keys(): HasMany
    {
        return $this->hasMany(Keys::class);
    }

    /**
     * @return BelongsTo
     */
    public function sourceLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'source_language_id');
    }

    /**
     * @return HasMany
     */
    public function labels(): HasMany
    {
        return $this->hasMany(KeyLabel::class);
    }

    /**
     * @return HasMany
     */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ProjectApiKey::class);
    }

    /**
     * @return HasMany
     */
    public function webhooks(): HasMany
    {
        return $this->hasMany(ProjectWebhook::class);
    }

    /**
     * @return HasMany
     */
    public function statistics(): HasMany
    {
        return $this->hasMany(ProjectStatistic::class);
    }

    /**
     * @return HasOne
     */
    public function globalStatistic(): HasOne
    {
        return $this->hasOne(ProjectStatistic::class)->whereNull('project_language_id');
    }

    /**
     * @return HasMany
     */
    public function exportConfigurations(): HasMany
    {
        return $this->hasMany(ExportConfiguration::class);
    }

    /**
     * @return HasMany
     */
    public function translationMemories(): HasMany
    {
        return $this->hasMany(TranslationMemory::class);
    }

    /**
     * @return HasMany
     */
    public function glossaryTerms(): HasMany
    {
        return $this->hasMany(GlossaryTerm::class);
    }
}
