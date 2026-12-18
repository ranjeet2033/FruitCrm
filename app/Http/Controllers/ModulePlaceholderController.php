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

        abort_unless(
            $request->user()?->can($moduleKey->permission()),
            403,
            __('messages.unauthorized_module')
        );

        $masterLinks = $moduleKey === ModuleKey::MASTERS ? [
            ['label' => __('m03.parties'), 'url' => route('masters.parties')],
            ['label' => __('m03.items'), 'url' => '/admin/items'],
            ['label' => __('m03.item_groups'), 'url' => '/admin/item-groups'],
            ['label' => __('m03.units'), 'url' => '/admin/units'],
            ['label' => __('m03.areas'), 'url' => '/admin/areas'],
            ['label' => __('m03.routes'), 'url' => '/admin/routes'],
            ['label' => __('m03.salesmen_brokers'), 'url' => '/admin/salesmen'],
            ['label' => __('m03.agencies'), 'url' => '/admin/agencies'],
            ['label' => __('m03.vehicles'), 'url' => '/admin/vehicles'],
            ['label' => __('m03.transporters'), 'url' => '/admin/transporters'],
            ['label' => __('m03.labours'), 'url' => '/admin/labours'],
            ['label' => __('m03.banks'), 'url' => '/admin/banks'],
            ['label' => __('m03.cash_accounts'), 'url' => '/admin/cash-accounts'],
            ['label' => __('m03.stores'), 'url' => '/admin/stores'],
            ['label' => __('m03.charge_masters'), 'url' => '/admin/charge-masters'],
            ['label' => __('m03.rate_lists'), 'url' => '/admin/rate-lists'],
            ['label' => __('m03.crate_types'), 'url' => '/admin/crate-types'],
            ['label' => __('m03.expense_heads'), 'url' => '/admin/expense-heads'],
            ['label' => __('m03.income_heads'), 'url' => '/admin/income-heads'],
            ['label' => __('m03.excel_import_wizard'), 'url' => '/admin/master-import-page'],
        ] : ($moduleKey === ModuleKey::INWARD ? [
            ['label' => __('m04.challan_entry'), 'url' => route('inward.challans.create')],
            ['label' => __('m04.challan_register'), 'url' => route('inward.challans.index')],
        ] : ($moduleKey === ModuleKey::SALES ? [
            ['label' => __('m06.quick_sale'), 'url' => route('sales.pos')],
            ['label' => __('m06.sale_register'), 'url' => route('sales.index')],
        ] : ($moduleKey === ModuleKey::PATTI ? [
            ['label' => __('m07_m08.patti_manager'), 'url' => '/admin/patti-manager-page'],
            ['label' => __('m07_m08.vehicle_profit_report'), 'url' => '/admin/vehicle-profit-report-page'],
        ] : ($moduleKey === ModuleKey::COLLECTION ? [
            ['label' => __('m11.fast_receipt'), 'url' => route('collection.receipt')],
            ['label' => __('m11.agent_view'), 'url' => route('collection.agent')],
            ['label' => __('m11.ugrahi_dashboard'), 'url' => '/admin/ugrahi-dashboard-page'],
        ] : ($moduleKey === ModuleKey::STOCK ? [
            ['label' => __('m05.lot_management'), 'url' => '/admin/lot-management-page'],
            ['label' => __('m05.stock_transfers'), 'url' => '/admin/stock-transfer-page'],
            ['label' => __('m05.stock_adjustments'), 'url' => '/admin/stock-adjustment-page'],
            ['label' => __('m05.stock_reports'), 'url' => '/admin/stock-reports-page'],
        ] : ($moduleKey === ModuleKey::CRATES ? [
            ['label' => __('m10.crate_management'), 'url' => '/admin/crate-management-page'],
            ['label' => __('m10.crate_reports'), 'url' => '/admin/crate-reports-page'],
        ] : ($moduleKey === ModuleKey::ACCOUNTS ? [
            ['label' => __('m12.voucher_entry'), 'url' => '/admin/voucher-entry-page'],
            ['label' => __('m12.vouchers'), 'url' => '/admin/vouchers'],
            ['label' => __('m12.chart_of_accounts'), 'url' => '/admin/accounts'],
            ['label' => __('m12.account_groups'), 'url' => '/admin/account-groups'],
            ['label' => __('m12.ledger_and_party_statement'), 'url' => '/admin/account-ledger-report-page'],
            ['label' => __('m12.day_cash_bank_book'), 'url' => '/admin/day-book-report-page'],
            ['label' => __('m12.financial_reports'), 'url' => '/admin/financial-statements-page'],
            ['label' => __('m12.day_close'), 'url' => '/admin/day-close-page'],
            ['label' => __('m12.year_end_closing'), 'url' => '/admin/year-end-closing-page'],
        ] : [])))))));

        return view('modules.placeholder', [
            'moduleKey' => $moduleKey,
            'moduleTitle' => __($moduleKey->translationKey()),
            'masterLinks' => $masterLinks,
        ]);
    }
}
