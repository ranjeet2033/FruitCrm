<?php

namespace App\Livewire\Pages;

use App\Models\Area;
use App\Models\Branch;
use App\Models\Item;
use App\Models\Party;
use App\Models\ReportPreference;
use App\Models\Salesman;
use App\Reports\BaseReport;
use App\Reports\ReportRegistry;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ReportCentrePage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

        protected string $view = 'livewire.pages.report-centre';

    public string $search = '';

    public string $selectedCategory = 'ALL';

    public string $selectedReportKey = 'sales_daily_register';

    public string $fromDate = '';

    public string $toDate = '';

    public ?int $branchId = null;

    public ?int $partyId = null;

    public ?int $itemId = null;

    public ?int $areaId = null;

    public ?int $salesmanId = null;

    public static function getNavigationLabel(): string
    {
        return __('m21.title');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('report_centre.view') || $user->can('reports.view'));
    }

    public function getTitle(): string
    {
        return __('m21.title');
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();

        $allowed = ReportRegistry::forUser(auth()->user());
        if ($allowed !== [] && ! collect($allowed)->contains(fn (BaseReport $r) => $r->key() === $this->selectedReportKey)) {
            $this->selectedReportKey = $allowed[0]->key();
        }
    }

    public function selectReport(string $key): void
    {
        $report = ReportRegistry::find($key);
        if (! $report || ! $report->canView(auth()->user())) {
            return;
        }

        $this->selectedReportKey = $key;
        $this->resetPage();

        $pref = ReportPreference::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('user_id', auth()->id())
            ->where('report_key', $key)
            ->first();

        if ($pref && is_array($pref->saved_filters)) {
            $this->fromDate = $pref->saved_filters['from_date'] ?? $this->fromDate;
            $this->toDate = $pref->saved_filters['to_date'] ?? $this->toDate;
            $this->branchId = $pref->saved_filters['branch_id'] ?? null;
            $this->partyId = $pref->saved_filters['party_id'] ?? null;
            $this->itemId = $pref->saved_filters['item_id'] ?? null;
            $this->areaId = $pref->saved_filters['area_id'] ?? null;
            $this->salesmanId = $pref->saved_filters['salesman_id'] ?? null;
        }
    }

    public function toggleFavourite(string $key): void
    {
        $pref = ReportPreference::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => TenantContext::companyId(), 'user_id' => auth()->id(), 'report_key' => $key],
            ['is_favourite' => false]
        );
        $pref->update(['is_favourite' => ! $pref->is_favourite]);
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedBranchId(): void
    {
        $this->resetPage();
    }

    public function updatedPartyId(): void
    {
        $this->resetPage();
    }

    public function updatedItemId(): void
    {
        $this->resetPage();
    }

    public function updatedAreaId(): void
    {
        $this->resetPage();
    }

    public function updatedSalesmanId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
        $this->branchId = null;
        $this->partyId = null;
        $this->itemId = null;
        $this->areaId = null;
        $this->salesmanId = null;
        $this->resetPage();
    }

    public function saveCurrentFilters(): void
    {
        ReportPreference::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => TenantContext::companyId(), 'user_id' => auth()->id(), 'report_key' => $this->selectedReportKey],
            ['saved_filters' => $this->currentFilters()]
        );

        $this->dispatch('mandi-toast', type: 'success', message: __('m21.save_filter'));
    }

    public function currentFilters(): array
    {
        return [
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
            'branch_id' => $this->branchId,
            'party_id' => $this->partyId,
            'item_id' => $this->itemId,
            'area_id' => $this->areaId,
            'salesman_id' => $this->salesmanId,
        ];
    }

    public function getViewData(): array
    {
        $user = auth()->user();
        $cid = TenantContext::companyId();

        $allAllowed = ReportRegistry::forUser($user);
        $favKeys = ReportPreference::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('user_id', auth()->id())
            ->where('is_favourite', true)
            ->pluck('report_key')
            ->all();

        $filteredCatalog = array_values(array_filter($allAllowed, function (BaseReport $r) use ($favKeys) {
            if ($this->selectedCategory === 'FAVOURITES' && ! in_array($r->key(), $favKeys, true)) {
                return false;
            }
            if ($this->selectedCategory !== 'ALL' && $this->selectedCategory !== 'FAVOURITES' && $r->category() !== $this->selectedCategory) {
                return false;
            }
            if ($this->search !== '' && ! str_contains(mb_strtolower($r->title() . ' ' . $r->category()), mb_strtolower($this->search))) {
                return false;
            }

            return true;
        }));

        $activeReport = ReportRegistry::find($this->selectedReportKey);
        if (! $activeReport || ! $activeReport->canView($user)) {
            $activeReport = $allAllowed[0] ?? null;
        }

        $filters = $this->currentFilters();
        $paginator = $activeReport ? $activeReport->paginate($filters, 25) : null;
        $totals = $activeReport ? $activeReport->totals($filters) : [];

        return [
            'categories' => ReportRegistry::categories(),
            'catalog' => $filteredCatalog,
            'favKeys' => $favKeys,
            'activeReport' => $activeReport,
            'paginator' => $paginator,
            'totals' => $totals,
            'filters' => $filters,
            'branches' => Branch::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(['id', 'name']),
            'parties' => Party::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(['id', 'name', 'code']),
            'items' => Item::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(['id', 'name', 'code']),
            'areas' => Area::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(['id', 'name']),
            'salesmen' => Salesman::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.report-centre', $this->getViewData());
    }
}
