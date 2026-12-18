<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\FinancialYear;
use App\Services\SetupWizardService;
use App\Services\UserSecurityService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(SetupWizardService $setupWizardService): View|RedirectResponse|Redirector
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'needsSetup' => $setupWizardService->needsSetup(),
        ]);
    }

    public function authenticate(LoginRequest $request, UserSecurityService $securityService): RedirectResponse|Redirector
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        $user = Auth::user();
        if (! $user || ! $user->is_active) {
            if ($user) {
                $securityService->recordLoginFailure(
                    $user->email,
                    __('auth.inactive'),
                    $request->ip(),
                    $request->userAgent()
                );
            }

            Auth::logout();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('auth.inactive')]);
        }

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

        if ($user->must_change_password) {
            return redirect()->route('password.force-change')
                ->with('warning', __('m02.must_change_password_notice'));
        }

        return redirect()->to((string) session()->pull('url.intended', route('dashboard')));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        TenantContext::reset();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
