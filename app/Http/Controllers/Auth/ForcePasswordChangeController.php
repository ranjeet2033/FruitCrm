<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForcePasswordChangeRequest;
use App\Services\UserSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    public function __construct(
        private readonly UserSecurityService $userSecurityService,
    ) {}

    public function show(): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password-change');
    }

    public function update(ForcePasswordChangeRequest $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $this->userSecurityService->changeOwnPassword($user, (string) $request->validated('password'));

        return redirect()->route('dashboard')
            ->with('success', __('m02.password_changed_success'));
    }
}
