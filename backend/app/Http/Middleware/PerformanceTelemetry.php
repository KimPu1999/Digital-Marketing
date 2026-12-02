<?php

namespace App\Http\Middleware;

use App\Models\PerformanceRequestMetric;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PerformanceTelemetry
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = substr((string) ($request->header('X-Request-Id') ?: Str::uuid()), 0, 80);
        $request->attributes->set('request_id', $requestId);
        $started = hrtime(true);
        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            $this->record($request, $requestId, $started, 500, null);
            throw $exception;
        }

        $response->headers->set('X-Request-Id', $requestId);
        $this->record($request, $requestId, $started, $response->getStatusCode(), $response);

        return $response;
    }

    private function record(Request $request, string $requestId, int $started, int $status, ?Response $response): void
    {
        if (! config('performance.enabled') || ! $request->is('api/*') || random_int(1, 1000000) / 1000000 > (float) config('performance.sample_rate')) {
            return;
        }

        $bytes = null;
        try {
            $bytes = $response ? strlen((string) $response->getContent()) : null;
        } catch (\Throwable) {
        }

        try {
            PerformanceRequestMetric::create([
                'request_id' => $requestId,
                'route' => (string) ($request->route()?->uri() ?? $request->path()),
                'method' => $request->method(),
                'status' => $status,
                'duration_ms' => round((hrtime(true) - $started) / 1_000_000, 3),
                'response_bytes' => $bytes,
                'memory_peak_bytes' => memory_get_peak_usage(true),
                'environment' => app()->environment(),
                'occurred_at' => now(),
            ]);
        } catch (\Throwable) {
            // Observability must never turn a customer request into a failure.
        }
    }
}
