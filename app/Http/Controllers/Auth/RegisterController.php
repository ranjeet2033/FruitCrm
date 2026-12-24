<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use App\Services\SetupWizardService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    public function show(SetupWizardService $setupWizardService): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if ($setupWizardService->needsSetup()) {
            return redirect()->route('setup.show');
        }

        return view('auth.register');
    }

    public function store(Request $request, SetupWizardService $setupWizardService): RedirectResponse
    {
        if ($setupWizardService->needsSetup()) {
            return redirect()->route('setup.show');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'language' => ['required', 'in:en,hi,ur'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $company = Company::query()->firstOrFail();
            $branch = Branch::withoutGlobalScope('company')
                ->where('company_id', $company->id)
                ->orderByDesc('is_default')
                ->first();

            $user = User::query()->create([
                'company_id' => $company->id,
                'branch_id' => $branch?->id,
                'default_branch_id' => $branch?->id,
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => $data['mobile'] ?? null,
                'language' => $data['language'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $defaultRole = Role::query()->where('name', 'Sale Operator')->exists()
                ? 'Sale Operator'
                : (Role::query()->value('name') ?? 'Owner');

            if (Role::query()->where('name', $defaultRole)->exists()) {
                $user->syncRoles([$defaultRole]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        TenantContext::setCompanyId($user->company_id);
        TenantContext::setBranchId($user->branch_id ?? $user->default_branch_id);

        if ($user->company_id) {
            $currentFy = FinancialYear::withoutGlobalScope('company')
                ->where('company_id', $user->company_id)
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->first();

            TenantContext::setFinancialYearId($currentFy?->id);
        }

        $request->session()->put('locale', $user->preferredLocale());
        $request->session()->put('last_activity_at', now()->timestamp);

        return redirect()->route('dashboard')->with('success', 'Account created successfully.');
    }
}
