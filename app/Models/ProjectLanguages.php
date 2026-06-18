<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectLanguages extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'locale_id',
        'inherit_locale_id',
        'suffix_name',
        'suffix_code',
        'is_rtl',
        'fallback_project_language_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_rtl' => 'boolean',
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
    public function locale(): BelongsTo
    {
        return $this->belongsTo(Locale::class);
    }

    /**
     * @return BelongsTo
     */
    public function inheritLocale(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'inherit_locale_id');
    }

    /**
     * @return BelongsTo
     */
    public function fallbackLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'fallback_project_language_id');
    }

    /**
     * @return HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(KeyTranslations::class, 'project_language_id');
    }

    /**
     * @return HasOne
     */
    public function statistic(): HasOne
    {
        return $this->hasOne(ProjectStatistic::class, 'project_language_id');
    }

    /**
     * Get the display name for this language
     *
     * @return string
     */
    public function getDisplayNameAttribute(): string
    {
        $locale = $this->locale;

        if ($this->suffix_code !== '') {
            return "{$locale->name} ({$this->suffix_name}) - {$locale->locale}_{$this->suffix_code}";
        }

        return "{$locale->name} - {$locale->locale}";
    }

    /**
     * Get the locale code (e.g., en, pt_BR)
     *
     * @return string
     */
    public function getLocaleCodeAttribute(): string
    {
        if ($this->suffix_code !== '') {
            return "{$this->locale->locale}_{$this->suffix_code}";
        }

        return $this->locale->locale;
    }

    /**
     * Determine if this language should use RTL direction
     *
     * @return bool
     */
    public function isRtl(): bool
    {
        // Use explicit setting if set, otherwise fall back to locale default
        return $this->is_rtl || ($this->locale && $this->locale->is_rtl);
    }

    /**
     * Get the fallback chain for this language
     *
     * @return array<int>
     */
    public function getFallbackChain(): array
    {
        $chain = [];
        $current = $this->fallbackLanguage;
        $visited = [$this->id];

        while ($current && ! in_array($current->id, $visited)) {
            $chain[] = $current->id;
            $visited[] = $current->id;
            $current = $current->fallbackLanguage;
        }

        return $chain;
    }
}
