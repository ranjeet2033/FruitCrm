@php
    $user = auth()->user();
    $groups = \App\Enums\ModuleKey::grouped();

    $subMenus = [
        'masters' => [
            ['label' => __('m03.parties'), 'url' => route('masters.parties')],
            ['label' => __('m03.items'), 'url' => route('masters.items')],
            ['label' => __('m03.vehicles'), 'url' => route('masters.vehicles')],
            ['label' => __('m03.salesmen_brokers'), 'url' => route('masters.salesmen')],
            ['label' => __('m03.charge_masters'), 'url' => route('masters.charge-masters')],
            ['label' => __('m03.rate_lists'), 'url' => route('masters.rate-lists')],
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
            ['label' => __('m09.customer_billing'), 'url' => route('billing.manager')],
        ],
        'patti' => [
            ['label' => __('m07_m08.patti_manager'), 'url' => route('patti.manager')],
            ['label' => __('m07_m08.adjustment_rules'), 'url' => route('patti.adjustments')],
            ['label' => __('m07_m08.vehicle_profit_report'), 'url' => route('patti.vehicle-profit')],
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
            ['label' => __('m21.title'), 'url' => route('reports.centre')],
            ['label' => __('m19_m20.title'), 'url' => route('compliance.manager')],
            ['label' => __('m23.title'), 'url' => route('messaging.centre')],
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
@endphp

<div class="flex flex-col h-full">
    <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center font-extrabold text-lg shadow-xs">
                M
            </div>
            <div>
                <div class="font-extrabold text-base leading-tight text-slate-900 dark:text-white">{{ __('app.name') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('app.tagline') }}</div>
            </div>
        </a>
        <button type="button" class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" @click="sidebarOpen = false" aria-label="{{ __('app.close') }}">
            ✕
        </button>
    </div>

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
                    <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                        {{ __('menu.groups.' . $groupKey) }}
                    </div>
                    <ul class="space-y-1">
                        @foreach ($visibleModules as $module)
                            @php
                                $children = $subMenus[$module->value] ?? [];
                                $isCurrent = url()->current() === $module->url()
                                    || collect($children)->contains(fn ($c) => url()->current() === $c['url']);
                            @endphp
                            <li x-data="{ open: {{ $isCurrent ? 'true' : 'false' }} }">
                                @if (count($children) > 0)
                                    <div class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[15px] font-medium transition {{ $isCurrent ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/80' }}">
                                        <a href="{{ $module->url() }}" class="flex-1 truncate">{{ __($module->translationKey()) }}</a>
                                        <button type="button" @click="open = !open" class="ml-2 p-1 rounded-md text-xs text-slate-400 hover:text-slate-700 dark:hover:text-slate-200" aria-label="Toggle">
                                            <span x-text="open ? '▾' : '▸'"></span>
                                        </button>
                                    </div>
                                    <ul x-show="open" x-cloak class="mt-1 ml-3 pl-3 border-l border-slate-200 dark:border-slate-800 space-y-0.5">
                                        @foreach ($children as $child)
                                            @php $childActive = url()->current() === $child['url']; @endphp
                                            <li>
                                                <a href="{{ $child['url'] }}"
                                                   class="block px-3 py-1.5 rounded-lg text-[13px] transition {{ $childActive ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">
                                                    {{ $child['label'] }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a href="{{ $module->url() }}"
                                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[15px] font-medium transition {{ $isCurrent ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/80' }}">
                                        <span>{{ __($module->translationKey()) }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="p-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
        <div class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800/70">
            {{ __('app.keyboard_hint') }}
        </div>
    </div>
</div>
