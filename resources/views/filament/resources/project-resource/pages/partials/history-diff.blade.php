<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <span class="font-medium text-gray-500 dark:text-gray-400">Key:</span>
            <span class="ml-2">{{ $record->keyTranslation?->key?->key ?? 'N/A' }}</span>
        </div>
        <div>
            <span class="font-medium text-gray-500 dark:text-gray-400">Language:</span>
            <span class="ml-2">{{ $record->keyTranslation?->language?->display_name ?? 'N/A' }}</span>
        </div>
        <div>
            <span class="font-medium text-gray-500 dark:text-gray-400">User:</span>
            <span class="ml-2">{{ $record->user?->name ?? 'System' }}</span>
        </div>
        <div>
            <span class="font-medium text-gray-500 dark:text-gray-400">Date:</span>
            <span class="ml-2">{{ $record->created_at->format('Y-m-d H:i:s') }}</span>
        </div>
    </div>

    <hr class="dark:border-gray-700">

    <div class="space-y-4">
        @if($record->action === 'status_changed')
            <div>
                <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Status Change</h4>
                <div class="flex items-center gap-4">
                    <span class="px-2 py-1 rounded text-sm bg-gray-100 dark:bg-gray-800">
                        {{ ucfirst($record->old_status ?? 'none') }}
                    </span>
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                    </svg>
                    <span class="px-2 py-1 rounded text-sm bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300">
                        {{ ucfirst($record->new_status ?? 'none') }}
                    </span>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">
                        @if($record->action === 'created')
                            Initial Value
                        @elseif($record->action === 'deleted')
                            Deleted Value
                        @else
                            Previous Value
                        @endif
                    </h4>
                    <div class="p-3 bg-red-50 dark:bg-red-950 border border-red-200 dark:border-red-800 rounded-lg min-h-[100px]">
                        <pre class="whitespace-pre-wrap text-sm text-red-800 dark:text-red-200">{{ $record->old_value ?? '(empty)' }}</pre>
                    </div>
                </div>
                <div>
                    <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">
                        @if($record->action === 'deleted')
                            (Deleted)
                        @else
                            New Value
                        @endif
                    </h4>
                    <div class="p-3 bg-green-50 dark:bg-green-950 border border-green-200 dark:border-green-800 rounded-lg min-h-[100px]">
                        <pre class="whitespace-pre-wrap text-sm text-green-800 dark:text-green-200">{{ $record->new_value ?? '(empty)' }}</pre>
                    </div>
                </div>
            </div>
        @endif

        @if($record->old_status || $record->new_status)
            @if($record->action !== 'status_changed')
                <div>
                    <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Status</h4>
                    <div class="flex items-center gap-4">
                        <span class="px-2 py-1 rounded text-sm bg-gray-100 dark:bg-gray-800">
                            {{ ucfirst($record->old_status ?? 'none') }}
                        </span>
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                        </svg>
                        <span class="px-2 py-1 rounded text-sm bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300">
                            {{ ucfirst($record->new_status ?? 'none') }}
                        </span>
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if($record->metadata)
        <hr class="dark:border-gray-700">
        <div>
            <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Additional Information</h4>
            <dl class="text-sm space-y-1">
                @if(isset($record->metadata['ip_address']))
                    <div class="flex">
                        <dt class="text-gray-500 dark:text-gray-400 w-32">IP Address:</dt>
                        <dd>{{ $record->metadata['ip_address'] }}</dd>
                    </div>
                @endif
                @if(isset($record->metadata['is_machine_translated']) && $record->metadata['is_machine_translated'])
                    <div class="flex">
                        <dt class="text-gray-500 dark:text-gray-400 w-32">Source:</dt>
                        <dd class="text-amber-600 dark:text-amber-400">Machine Translated</dd>
                    </div>
                @endif
            </dl>
        </div>
    @endif
</div>
