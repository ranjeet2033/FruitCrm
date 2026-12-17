<?php

namespace App\Http\Controllers;

use App\Enums\UserLocale;
use App\Services\ContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    public function __construct(
        private readonly ContextService $contextService,
    ) {}

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $resolved = $this->contextService->switchLocale($request->user(), $locale);
        $label = UserLocale::tryFrom($resolved)?->label() ?? $resolved;

        return back()->with('success', __('messages.language_updated', ['language' => $label]));
    }

    public function switchBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = $this->contextService->switchBranch($request->user(), (int) $validated['branch_id']);

        return back()->with('success', __('messages.branch_switched', ['branch' => $branch->localizedName()]));
    }

    public function switchFinancialYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_year_id' => ['required', 'integer'],
        ]);

        $fy = $this->contextService->switchFinancialYear($request->user(), (int) $validated['financial_year_id']);

        return back()->with('success', __('messages.financial_year_switched', ['year' => $fy->name]));
    }
}
