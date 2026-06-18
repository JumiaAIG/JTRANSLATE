<?php

namespace App\Observers;

use App\Models\KeyTranslations;
use App\Models\TranslationHistory;
use App\Models\TranslationMemory;
use Illuminate\Support\Facades\Auth;

class KeyTranslationObserver
{
    /**
     * Handle the KeyTranslations "created" event.
     */
    public function created(KeyTranslations $translation): void
    {
        $this->logHistory($translation, 'created', null, $translation->translation, null, $translation->status);

        // Add to translation memory if not empty and has source
        $this->updateTranslationMemory($translation);
    }

    /**
     * Handle the KeyTranslations "updating" event.
     * This fires before the update is persisted.
     */
    public function updating(KeyTranslations $translation): void
    {
        // Store original values before update
        $translation->_originalTranslation = $translation->getOriginal('translation');
        $translation->_originalStatus = $translation->getOriginal('status');
    }

    /**
     * Handle the KeyTranslations "updated" event.
     */
    public function updated(KeyTranslations $translation): void
    {
        $oldTranslation = $translation->_originalTranslation ?? null;
        $oldStatus = $translation->_originalStatus ?? null;
        $newTranslation = $translation->translation;
        $newStatus = $translation->status;

        $translationChanged = $oldTranslation !== $newTranslation;
        $statusChanged = $oldStatus !== $newStatus;

        if ($translationChanged || $statusChanged) {
            $action = $statusChanged && ! $translationChanged ? 'status_changed' : 'updated';

            $this->logHistory(
                $translation,
                $action,
                $translationChanged ? $oldTranslation : null,
                $translationChanged ? $newTranslation : null,
                $statusChanged ? $oldStatus : null,
                $statusChanged ? $newStatus : null
            );
        }

        // Update translation memory
        if ($translationChanged) {
            $this->updateTranslationMemory($translation);
        }
    }

    /**
     * Handle the KeyTranslations "deleted" event.
     */
    public function deleted(KeyTranslations $translation): void
    {
        $this->logHistory($translation, 'deleted', $translation->translation, null, $translation->status, null);
    }

    /**
     * Handle the KeyTranslations "restored" event.
     */
    public function restored(KeyTranslations $translation): void
    {
        $this->logHistory($translation, 'restored', null, $translation->translation, null, $translation->status);
    }

    /**
     * Log history entry
     */
    private function logHistory(
        KeyTranslations $translation,
        string $action,
        ?string $oldValue,
        ?string $newValue,
        ?string $oldStatus,
        ?string $newStatus
    ): void {
        TranslationHistory::create([
            'key_translation_id' => $translation->id,
            'user_id' => Auth::id(),
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'action' => $action,
            'metadata' => [
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'is_machine_translated' => $translation->is_machine_translated,
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * Update translation memory with the new translation
     */
    private function updateTranslationMemory(KeyTranslations $translation): void
    {
        if ($translation->isEmpty()) {
            return;
        }

        $key = $translation->key;
        $project = $key?->project;
        $sourceLanguageId = $project?->source_language_id;

        if (! $sourceLanguageId || ! $key) {
            return;
        }

        // Get source translation
        $sourceTranslation = $key->getTranslationFor($sourceLanguageId);

        if (! $sourceTranslation || $sourceTranslation->isEmpty()) {
            return;
        }

        // Don't add to TM if this IS the source language
        if ($translation->project_language_id === $sourceLanguageId) {
            return;
        }

        TranslationMemory::addEntry(
            $project->id,
            $sourceLanguageId,
            $translation->project_language_id,
            $sourceTranslation->translation,
            $translation->translation,
            Auth::id()
        );
    }
}
