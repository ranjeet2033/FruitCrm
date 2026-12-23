<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.login_history') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">User Sign-In Timestamps, IP Addresses &amp; Devices</p>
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
                       placeholder="Search user, email, IP or device..."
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
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Status</label>
                <select wire:model.live="status" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                    <option value="">All Statuses</option>
                    <option value="success">Success</option>
                    <option value="failed">Failed</option>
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
                @if ($search || $userId || $status || $fromDate || $toDate)
                    <button type="button" wire:click="clearFilters"
                            class="self-end px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">IP Address</th>
                        <th class="px-4 py-3">Device / Browser</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Logged In At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                    @forelse ($histories as $h)
                        @php($st = strtolower((string) ($h->status ?? 'success')))
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $h->user?->name ?? '-' }}</div>
                                @if ($h->user?->email)
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $h->user->email }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $h->ip_address ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400 max-w-xs truncate" title="{{ $h->user_agent ?? '-' }}">
                                {{ $h->user_agent ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold capitalize {{ $st === 'failed' ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                                    {{ $h->status ?? 'success' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                {{ $h->logged_in_at?->format('d-m-Y H:i') ?? $h->created_at?->format('d-m-Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                No login records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="pt-2">{{ $histories->links() }}</div>
        @endif
    </div>
</div>
