<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.audit_logs') }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Complete Activity Trail (Who, When, Module, Old vs New Values)</p>
    </div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search module or description..." class="w-full sm:w-72 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            <select wire:model.live="userId" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">All Users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="event" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">All Events</option>
                <option value="created">Created</option>
                <option value="updated">Updated</option>
                <option value="deleted">Deleted</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">When</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Module / Action</th><th class="px-4 py-3">Changes</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $log->causer?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold">{{ class_basename((string) $log->subject_type) }} #{{ $log->subject_id }}</span>
                                <span class="ml-1 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 uppercase">{{ $log->event ?? $log->description }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] max-w-md truncate">
                                {{ json_encode($log->properties?->toArray() ?? [], JSON_UNESCAPED_UNICODE) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No activity logs found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $logs->links() }}</div>
    </div>
</div>
