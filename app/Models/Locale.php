<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Locale extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'native_name',
        'locale',
        'is_rtl',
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
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get RTL locales
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function rtlLocales(): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('is_rtl', true)->get();
    }
}
