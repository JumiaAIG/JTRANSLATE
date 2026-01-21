<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportConfiguration extends Model
{
    /**
     * Supported export formats
     */
    public const FORMATS = [
        'json' => 'JSON',
        'php' => 'PHP Array',
        'xml' => 'XML',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'name',
        'format',
        'options',
        'language_ids',
        'label_ids',
        'status_filter',
        'include_empty',
        'is_default',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'options' => 'array',
        'language_ids' => 'array',
        'label_ids' => 'array',
        'status_filter' => 'array',
        'include_empty' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * @return BelongsTo
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
