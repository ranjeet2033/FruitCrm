<?php

namespace App\Livewire\Layout;

use App\Enums\UserLocale;
use App\Models\Branch;
use App\Models\FinancialYear;
use App\Services\ContextService;
use App\Support\TenantContext;
use Livewire\Component;

class TopBar extends Component
{
    public string $search = '';

    public int|string|null $selectedBranchId = null;

    public int|string|null $selectedFinancialYearId = null;

    public string $currentUrl = '/dashboard';

    public function mount(): void
    {
        $this->selectedBranchId = TenantContext::branch()?->id;
        $this->selectedFinancialYearId = TenantContext::financialYear()?->id;
        $this->currentUrl = url()->current();
    }

    public function switchLanguage(string $locale, ContextService $contextService): mixed
    {
        $resolved = $contextService->switchLocale(auth()->user(), $locale);
        $label = UserLocale::tryFrom($resolved)?->label() ?? $resolved;
        session()->flash('success', __('messages.language_updated', ['language' => $label]));

        return $this->redirect($this->currentUrl ?: route('dashboard'), navigate: false);
    }

    public function updatedSelectedBranchId(mixed $value, ContextService $contextService): void
    {
        if (! $value) {
            return;
        }

        $branch = $contextService->switchBranch(auth()->user(), (int) $value);
        $this->dispatch('context-switched');
        $this->dispatch('mandi-toast', type: 'success', message: __('messages.branch_switched', ['branch' => $branch->localizedName()]));
    }

    public function updatedSelectedFinancialYearId(mixed $value, ContextService $contextService): void
    {
        if (! $value) {
            return;
        }

        $fy = $contextService->switchFinancialYear(auth()->user(), (int) $value);
        $this->dispatch('context-switched');
        $this->dispatch('mandi-toast', type: 'success', message: __('messages.financial_year_switched', ['year' => $fy->name]));
    }

    public function getSearchResultsProperty(): array
    {
        return app(ContextService::class)->searchGlobal($this->search, TenantContext::companyId());
    }

    public function render()
    {
        $companyId = TenantContext::companyId();

        $branches = Branch::withoutGlobalScope('company')
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $financialYears = FinancialYear::withoutGlobalScope('company')
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        $activeBranch = $branches->firstWhere('id', (int) $this->selectedBranchId) ?? $branches->first();
        $activeFy = $financialYears->firstWhere('id', (int) $this->selectedFinancialYearId) ?? $financialYears->first();

        return view('livewire.layout.top-bar', [
            'branches' => $branches,
            'financialYears' => $financialYears,
            'activeBranch' => $activeBranch,
            'activeFy' => $activeFy,
            'company' => TenantContext::company(),
        ]);
    }
}
