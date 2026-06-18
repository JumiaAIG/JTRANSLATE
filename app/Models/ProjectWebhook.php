<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProjectWebhook extends Model
{
    use SoftDeletes;

    /**
     * Available webhook events
     */
    public const EVENTS = [
        'key.created',
        'key.updated',
        'key.deleted',
        'translation.created',
        'translation.updated',
        'translation.deleted',
        'language.added',
        'language.removed',
        'export.completed',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'name',
        'url',
        'secret',
        'events',
        'is_active',
        'created_by_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Generate a new webhook secret
     *
     * @return string
     */
    public static function generateSecret(): string
    {
        return Str::random(64);
    }

    /**
     * Generate HMAC signature for payload
     *
     * @param string $payload
     * @return string
     */
    public function generateSignature(string $payload): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $this->secret);
    }

    /**
     * Check if webhook is subscribed to an event
     *
     * @param string $event
     * @return bool
     */
    public function subscribedTo(string $event): bool
    {
        return in_array($event, $this->events ?? []);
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
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class, 'webhook_id');
    }
}
