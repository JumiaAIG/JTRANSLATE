<x-filament-panels::page>
    <form wire:submit="export">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit" icon="heroicon-o-arrow-down-tray">
                Export Translations
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
