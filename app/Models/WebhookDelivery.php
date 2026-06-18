<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookDelivery extends Model
{
    /**
     * Retry intervals in seconds
     */
    public const RETRY_INTERVALS = [
        1 => 60,     // 1 minute
        2 => 300,    // 5 minutes
        3 => 900,    // 15 minutes
    ];

    /**
     * Maximum number of retry attempts
     */
    public const MAX_ATTEMPTS = 3;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'webhook_id',
        'event',
        'payload',
        'status',
        'http_status',
        'response',
        'error_message',
        'attempt_count',
        'next_retry_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'payload' => 'array',
        'next_retry_at' => 'datetime',
    ];

    /**
     * Mark delivery as successful
     *
     * @param int $httpStatus
     * @param string|null $response
     * @return void
     */
    public function markSuccess(int $httpStatus, ?string $response = null): void
    {
        $this->update([
            'status' => 'success',
            'http_status' => $httpStatus,
            'response' => $response,
            'error_message' => null,
            'next_retry_at' => null,
        ]);
    }

    /**
     * Mark delivery as failed and schedule retry if applicable
     *
     * @param string $errorMessage
     * @param int|null $httpStatus
     * @param string|null $response
     * @return void
     */
    public function markFailed(string $errorMessage, ?int $httpStatus = null, ?string $response = null): void
    {
        $nextAttempt = $this->attempt_count + 1;
        $canRetry = $nextAttempt <= self::MAX_ATTEMPTS;

        $this->update([
            'status' => $canRetry ? 'pending' : 'failed',
            'http_status' => $httpStatus,
            'response' => $response,
            'error_message' => $errorMessage,
            'attempt_count' => $nextAttempt,
            'next_retry_at' => $canRetry
                ? now()->addSeconds(self::RETRY_INTERVALS[$nextAttempt] ?? 900)
                : null,
        ]);
    }

    /**
     * Check if delivery can be retried
     *
     * @return bool
     */
    public function canRetry(): bool
    {
        return $this->attempt_count < self::MAX_ATTEMPTS;
    }

    /**
     * @return BelongsTo
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(ProjectWebhook::class, 'webhook_id');
    }
}
