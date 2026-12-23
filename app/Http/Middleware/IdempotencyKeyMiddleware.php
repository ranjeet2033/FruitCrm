<?php

namespace App\Http\Middleware;

use App\Models\ApiIdempotencyKey;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-Idempotency-Key');
        if (! $key || ! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $cid = TenantContext::companyId() ?? (int) ($request->user()?->company_id ?? 0);
        $endpoint = $request->path();
        $existing = ApiIdempotencyKey::where('company_id', $cid)
            ->where('idempotency_key', $key)
            ->first();

        if ($existing) {
            if ($existing->endpoint !== $endpoint) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Idempotency key already used for a different endpoint.',
                ], 409);
            }

            return response()->json($existing->response_body ?? [], $existing->response_status);
        }

        $response = $next($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $decoded = json_decode((string) $response->getContent(), true);
            ApiIdempotencyKey::firstOrCreate(
                [
                    'company_id' => $cid,
                    'idempotency_key' => $key,
                ],
                [
                    'user_id' => $request->user()?->id,
                    'endpoint' => $endpoint,
                    'response_status' => $response->getStatusCode(),
                    'response_body' => is_array($decoded) ? $decoded : ['raw' => $response->getContent()],
                ]
            );
        }

        return $response;
    }
}
