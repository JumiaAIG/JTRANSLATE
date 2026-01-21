<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Keys extends Model
{
    use SoftDeletes;

    /**
     * Key status options
     */
    public const STATUSES = [
        'active' => 'Active',
        'deprecated' => 'Deprecated',
        'archived' => 'Archived',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'key',
        'instructions',
        'status',
        'created_by_id',
    ];

    /**
     * @return BelongsTo
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(KeyTranslations::class, 'key_id');
    }

    /**
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsToMany
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(KeyLabel::class, 'key_label_assignments', 'key_id', 'key_label_id')
            ->withTimestamps();
    }

    /**
     * Get translation for a specific language
     *
     * @param int $projectLanguageId
     * @return KeyTranslations|null
     */
    public function getTranslationFor(int $projectLanguageId): ?KeyTranslations
    {
        return $this->translations()->where('project_language_id', $projectLanguageId)->first();
    }
}
