<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GlossaryTerm extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'term',
        'definition',
        'context',
        'is_forbidden',
        'case_sensitive',
        'created_by_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_forbidden' => 'boolean',
        'case_sensitive' => 'boolean',
    ];

    /**
     * Check if a text contains this term
     *
     * @param string $text
     * @return bool
     */
    public function existsIn(string $text): bool
    {
        if ($this->case_sensitive) {
            return str_contains($text, $this->term);
        }

        return str_contains(strtolower($text), strtolower($this->term));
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
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(GlossaryTermTranslation::class);
    }
}
