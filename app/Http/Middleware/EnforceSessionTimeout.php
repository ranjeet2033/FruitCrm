<?php

namespace App\Http\Middleware;

use App\Enums\LoginEventType;
use App\Services\UserSecurityService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->hasSession()) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user->is_active) {
            Auth::logout();
            TenantContext::reset();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('auth.inactive')]);
        }

        $securityService = app(UserSecurityService::class);
        $timeoutMinutes = $securityService->effectiveSessionTimeoutMinutes($user);
        $lastActivity = $request->session()->get('last_activity_at');
        $now = now()->timestamp;

        if ($lastActivity !== null && ($now - (int) $lastActivity) > ($timeoutMinutes * 60)) {
            $request->session()->put('logout_recorded_by_timeout', true);
            $securityService->recordLogout(
                $user,
                LoginEventType::TIMEOUT,
                $request->ip(),
                $request->userAgent()
            );

            Auth::logout();
            TenantContext::reset();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('m02.session_timed_out')]);
        }

        $request->session()->put('last_activity_at', $now);

        return $next($request);
    }
}
