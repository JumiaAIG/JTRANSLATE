<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlossaryTermTranslation extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'glossary_term_id',
        'project_language_id',
        'translation',
        'notes',
        'created_by_id',
    ];

    /**
     * @return BelongsTo
     */
    public function glossaryTerm(): BelongsTo
    {
        return $this->belongsTo(GlossaryTerm::class);
    }

    /**
     * @return BelongsTo
     */
    public function projectLanguage(): BelongsTo
    {
        return $this->belongsTo(ProjectLanguages::class, 'project_language_id');
    }

    /**
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
