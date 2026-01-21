<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1; // We handle retries manually

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 30;

    public function __construct(
        private WebhookDelivery $delivery
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $delivery = $this->delivery;
        $webhook = $delivery->webhook;

        if (! $webhook || $webhook->trashed() || ! $webhook->is_active) {
            $delivery->markFailed('Webhook is inactive or deleted');

            return;
        }

        try {
            // Prepare payload
            $payload = json_encode($delivery->payload);
            $signature = $webhook->generateSignature($payload);

            // Send the webhook
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'JTranslate-Webhook/1.0',
                    'X-Webhook-Signature' => $signature,
                    'X-Webhook-Event' => $delivery->event,
                    'X-Webhook-Delivery' => (string) $delivery->id,
                ])
                ->withBody($payload, 'application/json')
                ->post($webhook->url);

            if ($response->successful()) {
                $delivery->markSuccess($response->status(), $response->body());
                Log::info('Webhook delivered successfully', [
                    'delivery_id' => $delivery->id,
                    'webhook_id' => $webhook->id,
                    'event' => $delivery->event,
                    'status' => $response->status(),
                ]);
            } else {
                $delivery->markFailed(
                    "HTTP error: {$response->status()}",
                    $response->status(),
                    $response->body()
                );
                Log::warning('Webhook delivery failed', [
                    'delivery_id' => $delivery->id,
                    'webhook_id' => $webhook->id,
                    'event' => $delivery->event,
                    'status' => $response->status(),
                ]);

                // Schedule retry if applicable
                $this->scheduleRetry();
            }
        } catch (\Exception $e) {
            $delivery->markFailed($e->getMessage());
            Log::error('Webhook delivery exception', [
                'delivery_id' => $delivery->id,
                'webhook_id' => $webhook->id,
                'event' => $delivery->event,
                'error' => $e->getMessage(),
            ]);

            // Schedule retry if applicable
            $this->scheduleRetry();
        }
    }

    /**
     * Schedule a retry if the delivery can be retried
     */
    private function scheduleRetry(): void
    {
        $delivery = $this->delivery->fresh();

        if ($delivery && $delivery->canRetry() && $delivery->next_retry_at) {
            static::dispatch($delivery)
                ->delay($delivery->next_retry_at);

            Log::info('Webhook retry scheduled', [
                'delivery_id' => $delivery->id,
                'attempt' => $delivery->attempt_count,
                'retry_at' => $delivery->next_retry_at->toIso8601String(),
            ]);
        }
    }
}
