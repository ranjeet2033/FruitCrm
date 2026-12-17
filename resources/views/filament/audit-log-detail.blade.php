<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
        <div><strong>{{ __('m02.who') }}:</strong> {{ $record->causer?->name ?? 'System' }}</div>
        <div><strong>{{ __('m02.when') }}:</strong> {{ $record->created_at?->format('d-m-Y H:i:s') }}</div>
        <div><strong>{{ __('m02.module') }}:</strong> {{ $record->log_name }} (#{{ $record->subject_id }})</div>
        <div><strong>{{ __('m02.action') }}:</strong> {{ $record->event ?? $record->description }}</div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="border rounded-lg p-3 bg-rose-50/50 dark:bg-rose-950/20">
            <div class="font-bold text-rose-700 dark:text-rose-400 mb-2">{{ __('m02.old_value') }}</div>
            <pre class="text-xs whitespace-pre-wrap break-all">{{ json_encode($record->properties->get('old', []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>

        <div class="border rounded-lg p-3 bg-emerald-50/50 dark:bg-emerald-950/20">
            <div class="font-bold text-emerald-700 dark:text-emerald-400 mb-2">{{ __('m02.new_value') }}</div>
            <pre class="text-xs whitespace-pre-wrap break-all">{{ json_encode($record->properties->get('attributes', []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    </div>
</div>
