<?php

use App\Settings\IntegrationSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add(property: 'integration.openai_active', value: false);
        $this->migrator->addEncrypted(property: 'integration.openai_key');
    }

    public function down(): void
    {
        $this->migrator->delete(property: 'integration.openai_key');
        $this->migrator->delete(property: 'integration.openai_active');
    }
};
