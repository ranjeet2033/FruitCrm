<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.login_history') }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">User Sign-In Timestamps, IP Addresses & Devices</p>
    </div>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search user or IP..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">User</th><th class="px-4 py-3">IP Address</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Logged In At</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($histories as $h)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $h->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $h->ip_address ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $h->status ?? 'success' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $h->logged_in_at?->format('d-m-Y H:i') ?? $h->created_at?->format('d-m-Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No login records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $histories->links() }}</div>
    </div>
</div>
