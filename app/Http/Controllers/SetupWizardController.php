<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupWizardRequest;
use App\Services\SetupWizardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SetupWizardController extends Controller
{
    public function __construct(
        private readonly SetupWizardService $setupWizardService,
    ) {}

    public function show(): View|RedirectResponse
    {
        if (! $this->setupWizardService->needsSetup()) {
            return auth()->check()
                ? redirect()->route('dashboard')
                : redirect()->route('login');
        }

        return view('setup.wizard');
    }

    public function store(SetupWizardRequest $request): RedirectResponse
    {
        if (! $this->setupWizardService->needsSetup()) {
            return redirect()->route('login');
        }

        $this->setupWizardService->completeSetup($request->validated());

        return redirect()->route('dashboard')
            ->with('success', __('m01.setup_completed'));
    }
}
