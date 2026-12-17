<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && $user->must_change_password
            && ! $request->routeIs('password.force-change', 'password.force-change.update', 'logout', 'context.locale')
        ) {
            return redirect()->route('password.force-change')
                ->with('warning', __('m02.must_change_password_notice'));
        }

        return $next($request);
    }
}
