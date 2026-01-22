<div class="fi-modal-content space-y-6 p-2">
    {{-- Metadata Section --}}
    <x-filament::section>
        <x-slot name="heading">Change Details</x-slot>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div class="flex justify-between sm:block">
                <dt class="font-medium text-gray-500 dark:text-gray-400">Key</dt>
                <dd class="text-gray-900 dark:text-white font-mono">{{ $record->keyTranslation?->key?->key ?? 'N/A' }}</dd>
            </div>
            <div class="flex justify-between sm:block">
                <dt class="font-medium text-gray-500 dark:text-gray-400">Language</dt>
                <dd class="text-gray-900 dark:text-white">{{ $record->keyTranslation?->language?->display_name ?? 'N/A' }}</dd>
            </div>
            <div class="flex justify-between sm:block">
                <dt class="font-medium text-gray-500 dark:text-gray-400">Changed By</dt>
                <dd class="text-gray-900 dark:text-white">{{ $record->user?->name ?? 'System' }}</dd>
            </div>
            <div class="flex justify-between sm:block">
                <dt class="font-medium text-gray-500 dark:text-gray-400">Date</dt>
                <dd class="text-gray-900 dark:text-white">{{ $record->created_at->format('M d, Y \a\t H:i') }}</dd>
            </div>
            <div class="flex justify-between sm:block">
                <dt class="font-medium text-gray-500 dark:text-gray-400">Action</dt>
                <dd>
                    <x-filament::badge
                        :color="match($record->action) {
                            'created' => 'success',
                            'updated' => 'info',
                            'deleted' => 'danger',
                            'status_changed' => 'warning',
                            default => 'gray'
                        }"
                    >
                        {{ ucfirst($record->action) }}
                    </x-filament::badge>
                </dd>
            </div>
        </dl>
    </x-filament::section>

    {{-- Diff Section --}}
    @if($record->action === 'status_changed')
        <x-filament::section>
            <x-slot name="heading">Status Change</x-slot>

            <div class="flex items-center justify-center gap-4 py-4">
                <x-filament::badge color="gray" size="lg">
                    {{ ucfirst($record->old_status ?? 'none') }}
                </x-filament::badge>

                <x-filament::icon
                    icon="heroicon-o-arrow-right"
                    class="h-5 w-5 text-gray-400"
                />

                <x-filament::badge color="success" size="lg">
                    {{ ucfirst($record->new_status ?? 'none') }}
                </x-filament::badge>
            </div>
        </x-filament::section>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Old Value --}}
            <x-filament::section>
                <x-slot name="heading">
                    <span class="flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-minus-circle" class="h-4 w-4 text-red-500" />
                        @if($record->action === 'created')
                            Initial Value
                        @elseif($record->action === 'deleted')
                            Deleted Value
                        @else
                            Previous Value
                        @endif
                    </span>
                </x-slot>

                <div
                    class="rounded-lg p-4 min-h-[120px] border-2 border-dashed"
                    style="background-color: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.3);"
                >
                    @if($record->old_value)
                        <pre class="whitespace-pre-wrap text-sm text-gray-800 dark:text-gray-200 font-sans">{{ $record->old_value }}</pre>
                    @else
                        <span class="text-gray-400 dark:text-gray-500 italic">(empty)</span>
                    @endif
                </div>
            </x-filament::section>

            {{-- New Value --}}
            <x-filament::section>
                <x-slot name="heading">
                    <span class="flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-plus-circle" class="h-4 w-4 text-green-500" />
                        @if($record->action === 'deleted')
                            (Deleted)
                        @else
                            New Value
                        @endif
                    </span>
                </x-slot>

                <div
                    class="rounded-lg p-4 min-h-[120px] border-2 border-dashed"
                    style="background-color: rgba(34, 197, 94, 0.1); border-color: rgba(34, 197, 94, 0.3);"
                >
                    @if($record->new_value)
                        <pre class="whitespace-pre-wrap text-sm text-gray-800 dark:text-gray-200 font-sans">{{ $record->new_value }}</pre>
                    @else
                        <span class="text-gray-400 dark:text-gray-500 italic">(empty)</span>
                    @endif
                </div>
            </x-filament::section>
        </div>

        {{-- Status Change (if also changed) --}}
        @if(($record->old_status || $record->new_status) && $record->old_status !== $record->new_status)
            <x-filament::section>
                <x-slot name="heading">Status Change</x-slot>

                <div class="flex items-center justify-center gap-4 py-2">
                    <x-filament::badge color="gray">
                        {{ ucfirst($record->old_status ?? 'none') }}
                    </x-filament::badge>

                    <x-filament::icon
                        icon="heroicon-o-arrow-right"
                        class="h-5 w-5 text-gray-400"
                    />

                    <x-filament::badge color="success">
                        {{ ucfirst($record->new_status ?? 'none') }}
                    </x-filament::badge>
                </div>
            </x-filament::section>
        @endif
    @endif

    {{-- Additional Metadata --}}
    @if($record->metadata && count($record->metadata) > 0)
        <x-filament::section>
            <x-slot name="heading">Additional Information</x-slot>

            <dl class="text-sm space-y-2">
                @if(isset($record->metadata['ip_address']))
                    <div class="flex gap-2">
                        <dt class="text-gray-500 dark:text-gray-400 min-w-[100px]">IP Address:</dt>
                        <dd class="text-gray-900 dark:text-white font-mono">{{ $record->metadata['ip_address'] }}</dd>
                    </div>
                @endif
                @if(isset($record->metadata['user_agent']))
                    <div class="flex gap-2">
                        <dt class="text-gray-500 dark:text-gray-400 min-w-[100px]">User Agent:</dt>
                        <dd class="text-gray-900 dark:text-white text-xs truncate max-w-xs">{{ $record->metadata['user_agent'] }}</dd>
                    </div>
                @endif
                @if(isset($record->metadata['is_machine_translated']) && $record->metadata['is_machine_translated'])
                    <div class="flex gap-2">
                        <dt class="text-gray-500 dark:text-gray-400 min-w-[100px]">Source:</dt>
                        <dd>
                            <x-filament::badge color="warning" icon="heroicon-o-cpu-chip">
                                Machine Translated
                            </x-filament::badge>
                        </dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>
    @endif
</div>
