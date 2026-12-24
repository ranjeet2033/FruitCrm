@php
    $user = auth()->user();
    $groups = \App\Enums\ModuleKey::grouped();

    $subMenus = [
        'masters' => [
            ['label' => __('m03.parties'), 'url' => route('masters.parties')],
            ['label' => __('m03.items'), 'url' => route('masters.items')],
            ['label' => __('m03.item_groups'), 'url' => route('masters.simple', ['type' => 'item-groups'])],
            ['label' => __('m03.units'), 'url' => route('masters.simple', ['type' => 'units'])],
            ['label' => __('m03.areas'), 'url' => route('masters.simple', ['type' => 'areas'])],
            ['label' => __('m03.routes'), 'url' => route('masters.simple', ['type' => 'routes'])],
            ['label' => __('m03.salesmen_brokers'), 'url' => route('masters.salesmen')],
            ['label' => __('m03.agencies'), 'url' => route('masters.simple', ['type' => 'agencies'])],
            ['label' => __('m03.vehicles'), 'url' => route('masters.vehicles')],
            ['label' => __('m03.transporters'), 'url' => route('masters.simple', ['type' => 'transporters'])],
            ['label' => __('m03.labours'), 'url' => route('masters.simple', ['type' => 'labours'])],
            ['label' => __('m03.banks'), 'url' => route('masters.simple', ['type' => 'banks'])],
            ['label' => __('m03.cash_accounts'), 'url' => route('masters.simple', ['type' => 'cash-accounts'])],
            ['label' => __('m03.stores'), 'url' => route('masters.simple', ['type' => 'stores'])],
            ['label' => __('m03.charge_masters'), 'url' => route('masters.charge-masters')],
            ['label' => __('m03.rate_lists'), 'url' => route('masters.rate-lists')],
            ['label' => __('m03.crate_types'), 'url' => route('masters.simple', ['type' => 'crate-types'])],
            ['label' => __('m03.expense_heads'), 'url' => route('masters.simple', ['type' => 'expense-heads'])],
            ['label' => __('m03.income_heads'), 'url' => route('masters.simple', ['type' => 'income-heads'])],
            ['label' => __('m03.excel_import_wizard'), 'url' => route('masters.import')],
            ['label' => 'All Masters', 'url' => route('modules.show', ['module' => 'masters'])],
        ],
        'inward' => [
            ['label' => __('m04.challan_entry'), 'url' => route('inward.challans.create')],
            ['label' => __('m04.challan_register'), 'url' => route('inward.challans.index')],
        ],
        'sales' => [
            ['label' => __('m06.quick_sale'), 'url' => route('sales.pos')],
            ['label' => __('m06.sale_register'), 'url' => route('sales.index')],
            ['label' => __('m15.title'), 'url' => route('pos.index')],
            ['label' => __('m15.retail_management') ?? 'Retail & Shop', 'url' => route('retail.manage')],
            ['label' => __('m09_m25.customer_billing'), 'url' => route('billing.manager')],
        ],
        'patti' => [
            ['label' => __('m07_m08.patti_manager'), 'url' => route('patti.manager')],
            ['label' => __('m07_m08.adjustment_rules'), 'url' => route('patti.adjustments'), 'roles' => ['Super Admin', 'Owner', 'Munim']],
            ['label' => __('m07_m08.vehicle_profit_report'), 'url' => route('patti.vehicle-profit'), 'roles' => ['Super Admin', 'Owner', 'Munim']],
        ],
        'collection' => [
            ['label' => __('m11.fast_receipt'), 'url' => route('collection.receipt')],
            ['label' => __('m11.ugrahi_dashboard'), 'url' => route('collection.dashboard')],
            ['label' => __('m11.agent_view'), 'url' => route('collection.agent')],
        ],
        'stock' => [
            ['label' => __('m05.lot_management'), 'url' => route('stock.lots')],
            ['label' => __('m05.stock_transfers'), 'url' => route('stock.transfers')],
            ['label' => __('m05.stock_adjustments'), 'url' => route('stock.adjustments')],
            ['label' => __('m05.stock_reports'), 'url' => route('stock.reports')],
        ],
        'crates' => [
            ['label' => __('m10.crate_management'), 'url' => route('crates.manager')],
            ['label' => __('m10.crate_reports'), 'url' => route('crates.reports')],
        ],
        'accounts' => [
            ['label' => __('m12.voucher_entry'), 'url' => route('accounts.vouchers')],
            ['label' => __('m12.chart_of_accounts'), 'url' => route('accounts.simple', ['type' => 'accounts'])],
            ['label' => __('m12.ledger_and_party_statement'), 'url' => route('accounts.ledger')],
            ['label' => __('m12.day_cash_bank_book'), 'url' => route('accounts.day-book')],
            ['label' => __('m12.financial_reports'), 'url' => route('accounts.statements')],
            ['label' => __('m13_m14.cheque_and_bank'), 'url' => route('accounts.cheques-bank')],
            ['label' => __('m13_m14.supplier_finance'), 'url' => route('accounts.supplier-finance')],
            ['label' => __('m12.day_close'), 'url' => route('accounts.day-close')],
            ['label' => __('m12.year_end_closing'), 'url' => route('accounts.year-end')],
        ],
        'reports' => [
            ['label' => __('m21.title'), 'url' => route('reports.centre'), 'perm' => 'reports.view'],
            ['label' => __('m19_m20.title'), 'url' => route('compliance.manager'), 'perm' => ['gst_compliance.view', 'accounts.view']],
            ['label' => __('m23.title'), 'url' => route('messaging.centre'), 'perm' => 'messaging.view'],
        ],
        'settings' => [
            ['label' => __('m26_m28.title'), 'url' => route('settings.centre')],
            ['label' => __('m01.company_profile'), 'url' => route('settings.company')],
            ['label' => __('menu.branches'), 'url' => route('settings.branches')],
            ['label' => __('menu.financial_years'), 'url' => route('settings.financial-years')],
            ['label' => __('menu.date_locks'), 'url' => route('settings.date-locks')],
            ['label' => __('menu.number_series'), 'url' => route('settings.number-series')],
            ['label' => 'Users', 'url' => route('settings.users')],
            ['label' => __('m02.roles_permissions'), 'url' => route('settings.roles')],
            ['label' => __('m09_m25.print_designer'), 'url' => route('settings.print-designer')],
            ['label' => __('menu.audit_logs'), 'url' => route('settings.audit-logs')],
            ['label' => __('menu.login_history'), 'url' => route('settings.login-histories')],
        ],
    ];

    $iconPaths = [
        'dashboard' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'masters' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'inward' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'sales' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
        'patti' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'collection' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'stock' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'crates' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
        'accounts' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'expenses' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'reports' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'staff' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'settings' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
    ];
@endphp

<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 w-72 shrink-0 bg-slate-900 text-slate-200 border-r border-slate-800 flex flex-col transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 no-print shadow-xl lg:shadow-none"
>
    {{-- Brand Header --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800/90 bg-slate-950/40">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center font-extrabold text-lg shadow-md shadow-emerald-950/50 shrink-0">
                M
            </div>
            <div class="min-w-0">
                <div class="font-extrabold text-base leading-tight text-white truncate">{{ __('app.app_name') }}</div>
                <div class="text-[11px] text-slate-400 truncate">{{ __('app.tagline') }}</div>
            </div>
        </a>
        <button type="button" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white" @click="sidebarOpen = false" aria-label="Close">
            ✕
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        @foreach ($groups as $groupKey => $modules)
            @php
                $visibleModules = array_values(array_filter(
                    $modules,
                    fn (\App\Enums\ModuleKey $module) => $user && $user->can($module->permission())
                ));
            @endphp

            @if (count($visibleModules) > 0)
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">
                        {{ __('menu.groups.' . $groupKey) }}
                    </div>
                    <ul class="space-y-1">
                        @foreach ($visibleModules as $module)
                            @php
                                $children = array_values(array_filter(
                                    $subMenus[$module->value] ?? [],
                                    function (array $c) use ($user): bool {
                                        if (isset($c['roles']) && (! $user || ! $user->hasAnyRole((array) $c['roles']))) {
                                            return false;
                                        }
                                        if (! isset($c['perm'])) {
                                            return true;
                                        }
                                        $perms = (array) $c['perm'];
                                        foreach ($perms as $p) {
                                            if ($user && $user->can($p)) {
                                                return true;
                                            }
                                        }
                                        return false;
                                    }
                                ));
                                $isCurrent = url()->current() === $module->url()
                                    || collect($children)->contains(fn ($c) => url()->current() === $c['url']);
                                $iconPath = $iconPaths[$module->value] ?? $iconPaths['dashboard'];
                            @endphp
                            <li x-data="{ open: {{ $isCurrent ? 'true' : 'false' }} }">
                                @if (count($children) > 0)
                                    <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        class="w-full group flex items-center justify-between rounded-xl px-2.5 py-2 text-[14px] font-medium transition cursor-pointer {{ $isCurrent ? 'bg-emerald-500/15 text-emerald-300 font-semibold border border-emerald-500/25 shadow-xs' : 'text-slate-200 hover:bg-slate-800/90 hover:text-white border border-transparent' }}">
                                        <span class="flex items-center gap-2.5 flex-1 min-w-0 text-left">
                                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition {{ $isCurrent ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-800/80 text-slate-400 group-hover:bg-slate-700/80 group-hover:text-white' }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                                                </svg>
                                            </span>
                                            <span class="truncate">{{ __($module->translationKey()) }}</span>
                                        </span>
                                        <svg class="w-4 h-4 ml-1.5 shrink-0 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-90 text-emerald-400' : 'group-hover:text-slate-200'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                    <ul x-show="open" x-cloak x-transition.opacity.duration.150ms class="mt-1.5 ml-6 pl-3 border-l border-slate-700/80 space-y-1">
                                        @foreach ($children as $child)
                                            @php $childActive = url()->current() === $child['url']; @endphp
                                            <li>
                                                <a href="{{ $child['url'] }}"
                                                   @click="sidebarOpen = false"
                                                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-[13px] transition {{ $childActive ? 'bg-emerald-600 text-white font-semibold shadow-xs' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $childActive ? 'bg-white' : 'bg-slate-500' }}"></span>
                                                    <span class="truncate">{{ $child['label'] }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a href="{{ $module->url() }}"
                                       @click="sidebarOpen = false"
                                       class="group flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-[14px] font-medium transition {{ $isCurrent ? 'bg-emerald-600 text-white font-semibold shadow-sm shadow-emerald-950/40' : 'text-slate-200 hover:bg-slate-800/90 hover:text-white' }}">
                                        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition {{ $isCurrent ? 'bg-white/15 text-white' : 'bg-slate-800/80 text-slate-400 group-hover:bg-slate-700/80 group-hover:text-white' }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                                            </svg>
                                        </span>
                                        <span class="truncate">{{ __($module->translationKey()) }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Bottom Shortcuts Hint --}}
    <div class="p-3 border-t border-slate-800/90 bg-slate-950/30">
        <div class="px-3 py-2 rounded-xl bg-slate-800/70 text-[11px] text-slate-400 leading-relaxed">
            {{ __('app.shortcuts_bar') }}
        </div>
    </div>
</aside>
