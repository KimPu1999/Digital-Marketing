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
        $response = $next($request);
        $duration = (hrtime(true) - $started) / 1_000_000;
        $response->headers->set('X-Request-Id', $requestId);

        if (config('performance.enabled') && $request->is('api/*') && random_int(1, 1000000) / 1000000 <= (float) config('performance.sample_rate')) {
            $bytes = null;
            try {
                $bytes = strlen((string) $response->getContent());
            } catch (\Throwable) {
            }
            PerformanceRequestMetric::create([
                'request_id' => $requestId,
                'route' => (string) ($request->route()?->uri() ?? $request->path()),
                'method' => $request->method(),
                'status' => $response->getStatusCode(),
                'duration_ms' => round($duration, 3),
                'response_bytes' => $bytes,
                'memory_peak_bytes' => memory_get_peak_usage(true),
                'environment' => app()->environment(),
                'occurred_at' => now(),
            ]);
        }

        return $response;
    }
}
