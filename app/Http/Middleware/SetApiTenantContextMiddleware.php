<?php

namespace App\Http\Middleware;

use App\Models\FinancialYear;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiTenantContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->company_id) {
            TenantContext::setCompanyId((int) $user->company_id);
            if ($user->branch_id ?? $user->default_branch_id) {
                TenantContext::setBranchId((int) ($user->branch_id ?? $user->default_branch_id));
            }
            $fy = FinancialYear::withoutGlobalScope('company')
                ->where('company_id', $user->company_id)
                ->where('is_current', true)
                ->first();
            if ($fy) {
                TenantContext::setFinancialYearId((int) $fy->id);
            }
        }

        return $next($request);
    }
}
