<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['icon', 'name', 'homepage', 'description', 'source_language_id'];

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
}
