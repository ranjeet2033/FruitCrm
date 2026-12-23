<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Account;
use App\Models\AccountGroup;
use App\Models\Agency;
use App\Models\Area;
use App\Models\Bank;
use App\Models\CashAccount;
use App\Models\CrateType;
use App\Models\ExpenseHead;
use App\Models\IncomeHead;
use App\Models\ItemGroup;
use App\Models\Labour;
use App\Models\MandiRoute;
use App\Models\Store;
use App\Models\Transporter;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SimpleMasterPage extends Component
{
    use WithPagination;

    public string $type = 'item-groups';

    public string $search = '';

    public string $activeFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showQuickRoute = false;

    public string $newRouteName = '';

    public function mount(string $type): void
    {
        $config = $this->registry()[$type] ?? null;
        abort_if($config === null, 404);
        abort_unless(auth()->user()?->can($config['permission']), 403);

        $this->type = $type;
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActiveFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->editingId = null;
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $config = $this->currentConfig();
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $record = $modelClass::query()->findOrFail($id);

        $this->editingId = $record->getKey();
        $this->form = [];

        foreach ($config['fields'] as $key => $field) {
            $value = $record->{$key};
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if (($field['type'] ?? 'text') === 'checkbox') {
                $this->form[$key] = (bool) $value;
            } else {
                $this->form[$key] = $value;
            }
        }

        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeWrite($this->editingId ? 'update' : 'create');

        $config = $this->currentConfig();
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $rules = [];
        $attributes = [];
        $messages = [
            'form.mobile.regex' => 'Enter a valid 10 to 15 digit mobile number (e.g. 9876543210).',
            'form.account_no.regex' => 'Account No must be 6 to 25 digits.',
            'form.ifsc.regex' => 'Enter a valid 11-character IFSC code (e.g. SBIN0001234).',
        ];

        foreach ($config['fields'] as $key => $field) {
            $rules["form.{$key}"] = $field['rules'] ?? 'nullable';
            $attributes["form.{$key}"] = trim(str_replace('*', '', (string) ($field['label'] ?? $key)));

            $ftype = $field['type'] ?? 'text';
            if ($ftype !== 'checkbox' && isset($this->form[$key]) && is_string($this->form[$key])) {
                $trimmed = trim($this->form[$key]);
                if ($trimmed === '') {
                    $this->form[$key] = $ftype === 'number' ? ($field['default'] ?? 0) : null;
                } else {
                    $this->form[$key] = $trimmed;
                }
            }
        }
        $this->validate($rules, $messages, $attributes);

        $payload = [];
        foreach ($config['fields'] as $key => $field) {
            $val = $this->form[$key] ?? ($field['default'] ?? null);
            $ftype = $field['type'] ?? 'text';
            if ($ftype === 'select' && $val === '') {
                $val = null;
            }
            if ($ftype === 'number' && ($val === null || $val === '')) {
                $val = $field['default'] ?? 0;
            }
            $payload[$key] = $val;
        }

        if ($this->editingId) {
            $record = $modelClass::query()->findOrFail($this->editingId);
            $record->update($payload);
            $message = __('Updated successfully.');
        } else {
            $modelClass::query()->create($payload);
            $message = __('Created successfully.');
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->resetForm();
        $this->dispatch('mandi-toast', type: 'success', message: $message);
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeWrite('update');

        $config = $this->currentConfig();
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $record = $modelClass::query()->findOrFail($id);

        if (isset($record->is_system) && $record->is_system) {
            $this->dispatch('mandi-toast', type: 'error', message: 'System record cannot be deactivated.');
            return;
        }

        $record->update(['is_active' => ! (bool) $record->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: __('Status updated.'));
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->showQuickRoute = false;
        $this->newRouteName = '';
        $this->resetForm();
    }

    public function createQuickRoute(): void
    {
        $this->authorizeWrite('create');

        $data = $this->validate([
            'newRouteName' => ['required', 'string', 'max:120'],
        ]);

        $route = MandiRoute::query()->create([
            'name' => trim($data['newRouteName']),
            'is_active' => true,
        ]);

        $this->form['route_id'] = $route->id;
        $this->newRouteName = '';
        $this->showQuickRoute = false;
        $this->dispatch('mandi-toast', type: 'success', message: "Route '{$route->name}' added.");
    }

    protected function authorizeWrite(string $action): void
    {
        $user = auth()->user();
        $isAccounts = in_array($this->type, ['accounts', 'account-groups'], true);
        $prefix = $isAccounts ? 'accounts' : 'masters';

        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can("{$prefix}.manage")
                || $user->can("{$prefix}.{$action}")
            ),
            403
        );
    }

    protected function resetForm(): void
    {
        $this->form = [];
        foreach ($this->currentConfig()['fields'] as $key => $field) {
            $this->form[$key] = $field['default'] ?? (($field['type'] ?? 'text') === 'checkbox' ? false : '');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentConfig(): array
    {
        return $this->registry()[$this->type];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function registry(): array
    {
        return [
            'item-groups' => [
                'title' => __('m03.item_groups'),
                'subtitle' => 'Sabzi, Fruit, Dry Fruit & Packing Categories',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => ItemGroup::class,
                'search_columns' => ['name', 'name_hindi'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'name_hindi', 'label' => 'Hindi Name'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'name_hindi' => ['label' => 'Hindi Name (हिंदी नाम)', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'units' => [
                'title' => __('m03.units'),
                'subtitle' => 'Weight, Count & Crate Measurement Units',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Unit::class,
                'search_columns' => ['name', 'short_name'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'short_name', 'label' => 'Short'],
                    ['key' => 'type', 'label' => 'Type'],
                    ['key' => 'kg_conversion', 'label' => 'KG Factor'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Unit Name *', 'type' => 'text', 'rules' => 'required|string|max:60'],
                    'short_name' => ['label' => 'Short Name *', 'type' => 'text', 'rules' => 'required|string|max:20'],
                    'type' => [
                        'label' => 'Type *',
                        'type' => 'select',
                        'default' => 'weight',
                        'options' => ['weight' => 'Weight', 'count' => 'Count', 'crate' => 'Crate'],
                        'rules' => 'required|in:weight,count,crate',
                    ],
                    'kg_conversion' => ['label' => 'KG Conversion', 'type' => 'number', 'step' => '0.001', 'default' => 1, 'rules' => 'nullable|numeric|min:0'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'routes' => [
                'title' => __('m03.routes'),
                'subtitle' => 'Collection & Delivery Routes',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => MandiRoute::class,
                'search_columns' => ['name'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Route Name'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Route Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'areas' => [
                'title' => __('m03.areas'),
                'subtitle' => 'Customer Market Areas & Collection Days',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Area::class,
                'with' => ['route'],
                'search_columns' => ['name', 'collection_day'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Area Name'],
                    ['key' => 'route.name', 'label' => 'Route'],
                    ['key' => 'collection_day', 'label' => 'Collection Day'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Area Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'route_id' => ['label' => 'Route', 'type' => 'select', 'options_model' => MandiRoute::class, 'rules' => 'nullable|integer'],
                    'collection_day' => [
                        'label' => 'Collection Day',
                        'type' => 'select',
                        'options' => ['Daily' => 'Daily', 'Monday' => 'Monday', 'Tuesday' => 'Tuesday', 'Wednesday' => 'Wednesday', 'Thursday' => 'Thursday', 'Friday' => 'Friday', 'Saturday' => 'Saturday', 'Sunday' => 'Sunday'],
                        'rules' => 'nullable|string|max:30',
                    ],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'agencies' => [
                'title' => __('m03.agencies'),
                'subtitle' => 'Principals & Mandi Agencies',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Agency::class,
                'search_columns' => ['name', 'mobile'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Agency Name'],
                    ['key' => 'mobile', 'label' => 'Mobile'],
                    ['key' => 'address', 'label' => 'Address'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Agency Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'mobile' => ['label' => 'Mobile', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9+\-\s().]{10,20}$/'],
                    'address' => ['label' => 'Address', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'transporters' => [
                'title' => __('m03.transporters'),
                'subtitle' => 'Transport & Freight Partners',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Transporter::class,
                'search_columns' => ['name', 'mobile'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Transporter Name'],
                    ['key' => 'mobile', 'label' => 'Mobile'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Transporter Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'mobile' => ['label' => 'Mobile', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9+\-\s().]{10,20}$/'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'labours' => [
                'title' => __('m03.labours'),
                'subtitle' => 'Hamal & Labour Gangs',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Labour::class,
                'search_columns' => ['name', 'gang_name', 'mobile'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'gang_name', 'label' => 'Gang'],
                    ['key' => 'mobile', 'label' => 'Mobile'],
                    ['key' => 'rate_per_crate', 'label' => 'Rate/Crate', 'type' => 'money'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Labour Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'gang_name' => ['label' => 'Gang Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'mobile' => ['label' => 'Mobile', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9+\-\s().]{10,20}$/'],
                    'rate_per_crate' => ['label' => 'Rate / Crate (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
                    'rate_per_kg' => ['label' => 'Rate / KG (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'banks' => [
                'title' => __('m03.banks'),
                'subtitle' => 'Bank Accounts & Opening Balances',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Bank::class,
                'search_columns' => ['name', 'account_no', 'ifsc'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Bank Name'],
                    ['key' => 'account_no', 'label' => 'Account No'],
                    ['key' => 'ifsc', 'label' => 'IFSC'],
                    ['key' => 'opening_balance', 'label' => 'Opening Bal', 'type' => 'money'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Bank Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'account_no' => ['label' => 'Account No', 'type' => 'text', 'rules' => 'nullable|regex:/^[0-9]{6,25}$/'],
                    'ifsc' => ['label' => 'IFSC Code', 'type' => 'text', 'rules' => 'nullable|regex:/^[A-Z]{4}0[A-Z0-9]{6}$/i'],
                    'branch' => ['label' => 'Branch', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'opening_balance' => ['label' => 'Opening Balance (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'cash-accounts' => [
                'title' => __('m03.cash_accounts'),
                'subtitle' => 'Cash Registers & Counter Tills',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => CashAccount::class,
                'search_columns' => ['name'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Cash Account'],
                    ['key' => 'opening_balance', 'label' => 'Opening Balance', 'type' => 'money'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Cash Account Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'opening_balance' => ['label' => 'Opening Balance (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'stores' => [
                'title' => __('m03.stores'),
                'subtitle' => 'Godowns, Mandi Floors & Retail Shops',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => Store::class,
                'search_columns' => ['name', 'type'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Store Name'],
                    ['key' => 'type', 'label' => 'Type'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Store Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'type' => [
                        'label' => 'Store Type *',
                        'type' => 'select',
                        'default' => 'mandi',
                        'options' => ['mandi' => 'Mandi Floor', 'godown' => 'Godown', 'shop' => 'Retail Shop'],
                        'rules' => 'required|in:mandi,godown,shop',
                    ],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'crate-types' => [
                'title' => __('m03.crate_types'),
                'subtitle' => 'Crate & Box Types with Security Value',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => CrateType::class,
                'search_columns' => ['name', 'size'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Crate Type'],
                    ['key' => 'size', 'label' => 'Size'],
                    ['key' => 'value_amount', 'label' => 'Value', 'type' => 'money'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Crate Type Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'size' => ['label' => 'Size (e.g. 20kg)', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    'value_amount' => ['label' => 'Value / Deposit (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
                    'is_own' => ['label' => 'Own Crate', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'expense-heads' => [
                'title' => __('m03.expense_heads'),
                'subtitle' => 'Shop, Vehicle & Operating Expense Categories',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => ExpenseHead::class,
                'search_columns' => ['name', 'name_hindi'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Expense Head'],
                    ['key' => 'name_hindi', 'label' => 'Hindi Name'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'name_hindi' => ['label' => 'Hindi Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'income-heads' => [
                'title' => __('m03.income_heads'),
                'subtitle' => 'Other Income Categories',
                'permission' => 'masters.view',
                'back_route' => route('modules.show', ['module' => 'masters']),
                'back_label' => __('menu.masters'),
                'model' => IncomeHead::class,
                'search_columns' => ['name', 'name_hindi'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Income Head'],
                    ['key' => 'name_hindi', 'label' => 'Hindi Name'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'name_hindi' => ['label' => 'Hindi Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'account-groups' => [
                'title' => 'Account Groups',
                'subtitle' => 'Chart of Accounts Grouping (Asset, Liability, Income, Expense, Capital)',
                'permission' => 'accounts.view',
                'back_route' => route('modules.show', ['module' => 'accounts']),
                'back_label' => __('menu.accounts'),
                'model' => AccountGroup::class,
                'with' => ['parent'],
                'search_columns' => ['name', 'name_hindi', 'code'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Group Name'],
                    ['key' => 'nature', 'label' => 'Nature'],
                    ['key' => 'parent.name', 'label' => 'Parent Group'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Group Name *', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    'name_hindi' => ['label' => 'Hindi Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    'nature' => [
                        'label' => 'Nature *',
                        'type' => 'select',
                        'default' => 'asset',
                        'options' => ['asset' => 'Asset', 'liability' => 'Liability', 'income' => 'Income', 'expense' => 'Expense', 'capital' => 'Capital'],
                        'rules' => 'required|in:asset,liability,income,expense,capital',
                    ],
                    'parent_id' => ['label' => 'Parent Group', 'type' => 'select', 'options_model' => AccountGroup::class, 'rules' => 'nullable|integer'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
            'accounts' => [
                'title' => 'Ledger Accounts',
                'subtitle' => 'Chart of Accounts & Party Ledgers',
                'permission' => 'accounts.view',
                'back_route' => route('modules.show', ['module' => 'accounts']),
                'back_label' => __('menu.accounts'),
                'model' => Account::class,
                'with' => ['group'],
                'search_columns' => ['name', 'name_hindi', 'code'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Account Name'],
                    ['key' => 'group.name', 'label' => 'Group'],
                    ['key' => 'opening_balance', 'label' => 'Opening', 'type' => 'money'],
                    ['key' => 'dr_cr', 'label' => 'Dr/Cr'],
                    ['key' => 'is_active', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    'name' => ['label' => 'Account Name *', 'type' => 'text', 'rules' => 'required|string|max:160'],
                    'name_hindi' => ['label' => 'Hindi Name', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
                    'group_id' => ['label' => 'Account Group *', 'type' => 'select', 'options_model' => AccountGroup::class, 'rules' => 'required|integer'],
                    'opening_balance' => ['label' => 'Opening Balance (Rs)', 'type' => 'number', 'step' => '0.01', 'default' => 0, 'rules' => 'nullable|numeric|min:0'],
                    'dr_cr' => [
                        'label' => 'Dr / Cr *',
                        'type' => 'select',
                        'default' => 'dr',
                        'options' => ['dr' => 'Dr', 'cr' => 'Cr'],
                        'rules' => 'required|in:dr,cr',
                    ],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => true, 'rules' => 'boolean'],
                ],
            ],
        ];
    }

    public function render(): View
    {
        $config = $this->currentConfig();
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $query = $modelClass::query()->with($config['with'] ?? []);

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $cols = $config['search_columns'] ?? ['name'];
            $query->where(function ($q) use ($cols, $term): void {
                foreach ($cols as $idx => $col) {
                    if ($idx === 0) {
                        $q->where($col, 'like', $term);
                    } else {
                        $q->orWhere($col, 'like', $term);
                    }
                }
            });
        }

        if ($this->activeFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->activeFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $selectOptions = [];
        foreach ($config['fields'] as $key => $field) {
            if (isset($field['options_model'])) {
                /** @var class-string<Model> $optModel */
                $optModel = $field['options_model'];
                $selectOptions[$key] = $optModel::query()->orderBy('name')->pluck('name', 'id')->all();
            }
        }

        return view('livewire.masters.simple-master-page', [
            'config' => $config,
            'records' => $query->latest('id')->paginate(15),
            'selectOptions' => $selectOptions,
        ]);
    }
}
