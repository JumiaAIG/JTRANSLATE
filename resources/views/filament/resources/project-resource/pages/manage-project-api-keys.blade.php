<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">API Access</x-slot>
            <x-slot name="description">
                Generate API keys to allow external applications to access your translations.
                Keys provide programmatic access to export translations for CI/CD pipelines and automated deployments.
            </x-slot>

            <div class="prose prose-sm dark:prose-invert max-w-none">
                <p>Use your API key with the following endpoints:</p>
                <ul>
                    <li><code>GET /api/v1/projects/{{ $this->record->id }}/export/{locale}.{format}</code> - Export a single language</li>
                    <li><code>GET /api/v1/projects/{{ $this->record->id }}/export/all.zip</code> - Export all languages as ZIP</li>
                </ul>
                <p>Include your API key in the <code>Authorization: Bearer YOUR_KEY</code> header or <code>X-Api-Key</code> header.</p>
            </div>
        </x-filament::section>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
