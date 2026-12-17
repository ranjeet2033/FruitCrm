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
            ['label' => __('m03.parties'), 'url' => '/admin/parties'],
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
        ] : [];

        return view('modules.placeholder', [
            'moduleKey' => $moduleKey,
            'moduleTitle' => __($moduleKey->translationKey()),
            'masterLinks' => $masterLinks,
        ]);
    }
}
