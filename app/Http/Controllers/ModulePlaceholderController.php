<?php

namespace App\Http\Controllers;

use App\Enums\ModuleKey;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(Request $request, string $module): View
    {
        $moduleKey = ModuleKey::tryFrom($module);
        abort_if(! $moduleKey || $moduleKey === ModuleKey::DASHBOARD, 404);

        $user = $request->user();
        abort_unless(
            $user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can($moduleKey->permission())),
            403,
            __('messages.unauthorized_module')
        );

        $masterLinks = $moduleKey === ModuleKey::MASTERS ? [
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
        ] : ($moduleKey === ModuleKey::INWARD ? [
            ['label' => __('m04.challan_entry'), 'url' => route('inward.challans.create')],
            ['label' => __('m04.challan_register'), 'url' => route('inward.challans.index')],
        ] : ($moduleKey === ModuleKey::SALES ? [
            ['label' => __('m06.quick_sale'), 'url' => route('sales.pos')],
            ['label' => __('m06.sale_register'), 'url' => route('sales.index')],
            ['label' => __('m09_m25.customer_billing'), 'url' => route('billing.manager')],
        ] : ($moduleKey === ModuleKey::PATTI ? [
            ['label' => __('m07_m08.patti_manager'), 'url' => route('patti.manager')],
            ['label' => __('m07_m08.adjustment_rules'), 'url' => route('patti.adjustments')],
            ['label' => __('m07_m08.vehicle_profit_report'), 'url' => route('patti.vehicle-profit')],
        ] : ($moduleKey === ModuleKey::COLLECTION ? [
            ['label' => __('m11.fast_receipt'), 'url' => route('collection.receipt')],
            ['label' => __('m11.agent_view'), 'url' => route('collection.agent')],
            ['label' => __('m11.ugrahi_dashboard'), 'url' => route('collection.dashboard')],
        ] : ($moduleKey === ModuleKey::STOCK ? [
            ['label' => __('m05.lot_management'), 'url' => route('stock.lots')],
            ['label' => __('m05.stock_transfers'), 'url' => route('stock.transfers')],
            ['label' => __('m05.stock_adjustments'), 'url' => route('stock.adjustments')],
            ['label' => __('m05.stock_reports'), 'url' => route('stock.reports')],
        ] : ($moduleKey === ModuleKey::CRATES ? [
            ['label' => __('m10.crate_management'), 'url' => route('crates.manager')],
            ['label' => __('m10.crate_reports'), 'url' => route('crates.reports')],
        ] : ($moduleKey === ModuleKey::ACCOUNTS ? [
            ['label' => __('m12.voucher_entry'), 'url' => route('accounts.vouchers')],
            ['label' => __('m12.chart_of_accounts'), 'url' => route('accounts.simple', ['type' => 'accounts'])],
            ['label' => __('m12.account_groups'), 'url' => route('accounts.simple', ['type' => 'account-groups'])],
            ['label' => __('m12.ledger_and_party_statement'), 'url' => route('accounts.ledger')],
            ['label' => __('m12.day_cash_bank_book'), 'url' => route('accounts.day-book')],
            ['label' => __('m12.financial_reports'), 'url' => route('accounts.statements')],
            ['label' => __('m13_m14.cheque_and_bank'), 'url' => route('accounts.cheques-bank')],
            ['label' => __('m13_m14.supplier_finance'), 'url' => route('accounts.supplier-finance')],
            ['label' => __('m12.day_close'), 'url' => route('accounts.day-close')],
            ['label' => __('m12.year_end_closing'), 'url' => route('accounts.year-end')],
        ] : [])))))));

        $subtitles = [
            ModuleKey::MASTERS->value => __('m03.masters_directory_desc'),
            ModuleKey::ACCOUNTS->value => 'Voucher Entry, Chart of Accounts, Ledgers, Day/Cash/Bank Book, Financial Statements, Cheques & Year-End',
            ModuleKey::STOCK->value => 'Lot Management, Stock Transfers, Stock Adjustments & Stock Reports',
            ModuleKey::CRATES->value => 'Crate In/Out, Supplier Returns, Own Crate Stock & Crate Reports',
            ModuleKey::PATTI->value => 'Supplier Patti, Adjustment Rules & Vehicle Profit Report',
            ModuleKey::COLLECTION->value => 'Fast Receipt, Agent Route Collection & Ugrahi Dashboard',
            ModuleKey::SALES->value => 'Quick Sale (POS), Day Sale Register & Customer Billing',
            ModuleKey::INWARD->value => 'New Inward Challan & Challan Register',
        ];

        return view('modules.placeholder', [
            'moduleKey' => $moduleKey,
            'moduleTitle' => __($moduleKey->translationKey()),
            'moduleSubtitle' => $subtitles[$moduleKey->value] ?? null,
            'masterLinks' => $masterLinks,
        ]);
    }
}
