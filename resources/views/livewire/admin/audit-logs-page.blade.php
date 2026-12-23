<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.audit_logs') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Complete Activity Trail (Who, When, Module, Old vs New Values)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.centre') }}"
               class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
                &larr; Settings Centre
            </a>
            <button type="button" wire:click="exportCsv" wire:loading.attr="disabled"
                    class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold shadow-sm transition">
                Export CSV
            </button>
        </div>
    </div>

    {{-- Filters & Table --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Search</label>
                <input type="text" wire:model.live.debounce.300ms="search"
                       placeholder="Search module or description..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">User</label>
                <select wire:model.live="userId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                    <option value="">All Users</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Event</label>
                <select wire:model.live="event" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                    <option value="">All Events</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">From Date</label>
                <input type="date" wire:model.live="fromDate" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            </div>
            <div class="flex gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">To Date</label>
                    <input type="date" wire:model.live="toDate" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                @if ($search || $userId || $event || $fromDate || $toDate)
                    <button type="button" wire:click="clearFilters"
                            class="self-end px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/80 font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Module / Action</th>
                        <th class="px-4 py-3">Changes Summary</th>
                        <th class="px-4 py-3 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                    @forelse ($logs as $log)
                        @php
                            $ev = strtolower((string) ($log->event ?? $log->description));
                            $badgeClass = match($ev) {
                                'created' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                'updated' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                'deleted' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ $log->causer?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ class_basename((string) $log->subject_type) }} #{{ $log->subject_id }}</span>
                                <span class="ml-1.5 px-2 py-0.5 rounded-full uppercase text-[10px] font-bold {{ $badgeClass }}">{{ $log->event ?? $log->description }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] max-w-md truncate text-slate-500 dark:text-slate-400">
                                {{ json_encode($log->properties?->toArray() ?? [], JSON_UNESCAPED_UNICODE) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" wire:click="inspectLog({{ $log->id }})"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold">
                                    View
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                No activity logs found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="pt-2">{{ $logs->links() }}</div>
        @endif
    </div>

    {{-- Inspect Log Modal --}}
    @if ($inspectedLog)
        @php
            $props = $inspectedLog->properties?->toArray() ?? [];
            $oldVals = $props['old'] ?? [];
            $newVals = $props['attributes'] ?? $props;
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-3xl w-full p-6 space-y-4 shadow-xl max-h-[85vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ class_basename((string) $inspectedLog->subject_type) }} #{{ $inspectedLog->subject_id }} — {{ ucfirst((string) ($inspectedLog->event ?? $inspectedLog->description)) }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            By {{ $inspectedLog->causer?->name ?? 'System' }} on {{ $inspectedLog->created_at?->format('d-m-Y H:i:s') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeInspect"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold">
                        Close
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs font-bold uppercase text-rose-600 dark:text-rose-400 mb-1.5">Old Values</div>
                        <pre class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs overflow-x-auto">{{ json_encode($oldVals, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                    <div>
                        <div class="text-xs font-bold uppercase text-emerald-600 dark:text-emerald-400 mb-1.5">New / Current Values</div>
                        <pre class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs overflow-x-auto">{{ json_encode($newVals, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
