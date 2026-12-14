<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents duplicate posting when a client retries with the same Idempotency-Key.
 */
class HandleIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key) {
            return $next($request);
        }

        $tenantId = app(TenantContext::class)->id();

        $existing = DB::table('idempotency_keys')
            ->where('tenant_id', $tenantId)
            ->where('key', $key)
            ->first();

        if ($existing) {
            return response()->json(
                json_decode($existing->response_body ?: '{}', true) ?? [],
                (int) $existing->response_code
            );
        }

        $response = $next($request);

        if ($response instanceof JsonResponse && $response->getStatusCode() < 400) {
            try {
                DB::table('idempotency_keys')->insert([
                    'tenant_id' => $tenantId,
                    'user_id' => auth()->id(),
                    'key' => $key,
                    'route' => $request->path(),
                    'response_code' => $response->getStatusCode(),
                    'response_body' => json_encode($response->getData(true)),
                    'created_at' => now(),
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $response;
    }
}
