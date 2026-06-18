<?php

namespace App\Services\Webhook;

use App\Jobs\DeliverWebhookJob;
use App\Models\Project;
use App\Models\ProjectWebhook;
use App\Models\WebhookDelivery;

class WebhookService
{
    /**
     * Dispatch webhooks for an event
     *
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(Project $project, string $event, array $payload): void
    {
        $webhooks = $project->webhooks()
            ->where('is_active', true)
            ->withoutTrashed()
            ->get()
            ->filter(fn ($webhook) => $webhook->subscribedTo($event));

        foreach ($webhooks as $webhook) {
            $this->queueDelivery($webhook, $event, $payload);
        }
    }

    /**
     * Queue a webhook delivery
     *
     * @param  array<string, mixed>  $payload
     */
    private function queueDelivery(ProjectWebhook $webhook, string $event, array $payload): void
    {
        // Create delivery record
        $delivery = WebhookDelivery::create([
            'webhook_id' => $webhook->id,
            'event' => $event,
            'payload' => $payload,
            'status' => 'pending',
            'attempt_count' => 0,
        ]);

        // Queue the delivery job
        DeliverWebhookJob::dispatch($delivery);
    }

    /**
     * Build a standard payload for key events
     *
     * @return array<string, mixed>
     */
    public function buildKeyPayload(string $action, int $keyId, int $projectId, array $keyData = []): array
    {
        return [
            'event' => "key.{$action}",
            'timestamp' => now()->toIso8601String(),
            'project_id' => $projectId,
            'key' => array_merge(['id' => $keyId], $keyData),
        ];
    }

    /**
     * Build a standard payload for translation events
     *
     * @return array<string, mixed>
     */
    public function buildTranslationPayload(
        string $action,
        int $translationId,
        int $keyId,
        int $languageId,
        int $projectId,
        array $translationData = []
    ): array {
        return [
            'event' => "translation.{$action}",
            'timestamp' => now()->toIso8601String(),
            'project_id' => $projectId,
            'translation' => array_merge([
                'id' => $translationId,
                'key_id' => $keyId,
                'language_id' => $languageId,
            ], $translationData),
        ];
    }

    /**
     * Build a standard payload for language events
     *
     * @return array<string, mixed>
     */
    public function buildLanguagePayload(string $action, int $languageId, int $projectId, array $languageData = []): array
    {
        return [
            'event' => "language.{$action}",
            'timestamp' => now()->toIso8601String(),
            'project_id' => $projectId,
            'language' => array_merge(['id' => $languageId], $languageData),
        ];
    }

    /**
     * Build a standard payload for export events
     *
     * @return array<string, mixed>
     */
    public function buildExportPayload(int $projectId, string $format, array $languages, array $stats = []): array
    {
        return [
            'event' => 'export.completed',
            'timestamp' => now()->toIso8601String(),
            'project_id' => $projectId,
            'export' => [
                'format' => $format,
                'languages' => $languages,
                'stats' => $stats,
            ],
        ];
    }
}
