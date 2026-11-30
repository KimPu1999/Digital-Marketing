<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PerformanceAlertEvent;
use App\Models\PerformanceAlertRule;
use App\Models\PerformanceRequestMetric;
use App\Models\PerformanceSchedulerRun;
use App\Models\PerformanceSetting;
use App\Models\PerformanceSlowQueryFingerprint;
use App\Models\PerformanceWebVital;
use App\Services\SecurityAuditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminPerformanceController extends Controller
{
    public function dashboard(Request $request): mixed
    {
        [$from, $to] = $this->window($request);

        return response()->json(['data' => [
            'window' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
            'application' => $this->requestSummary($from, $to),
            'database' => ['driver' => config('database.default'), 'slow_query_fingerprints' => PerformanceSlowQueryFingerprint::where('status', 'open')->count()],
            'cache' => $this->cacheSummary(),
            'queues' => $this->queueSummary(),
            'health' => $this->healthSummary(),
            'web_vitals' => $this->webVitalsSummary($from, $to),
            'availability_target' => ['value' => 99.9, 'status' => 'proposed'],
        ]]);
    }

    public function application(Request $request): mixed
    {
        [$from, $to] = $this->window($request);

        return response()->json(['data' => $this->requestSummary($from, $to)]);
    }

    public function apiMetrics(Request $request): mixed
    {
        [$from, $to] = $this->window($request);
        $query = PerformanceRequestMetric::whereBetween('occurred_at', [$from, $to])->latest('occurred_at');
        if ($request->filled('route')) {
            $query->where('route', 'like', '%'.$request->string('route').'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->integer('status'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function database(Request $request): mixed
    {
        [$from, $to] = $this->window($request);
        $connected = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $connected = false;
        }

        return response()->json(['data' => ['driver' => config('database.default'), 'connected' => $connected, 'window' => ['from' => $from, 'to' => $to], 'slow_queries' => PerformanceSlowQueryFingerprint::where('status', 'open')->latest('last_observed_at')->paginate($this->perPage($request))]]);
    }

    public function slowQueries(Request $request): mixed
    {
        $query = PerformanceSlowQueryFingerprint::query()->latest('last_observed_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('search')) {
            $query->where(fn ($builder) => $builder->where('sql_structure', 'like', '%'.$request->string('search').'%')->orWhere('module', 'like', '%'.$request->string('search').'%'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function cache(): mixed
    {
        $healthy = true;
        try {
            Cache::store()->get('performance:health:read');
        } catch (\Throwable) {
            $healthy = false;
        }

        return response()->json(['data' => ['store' => config('cache.default'), 'healthy' => $healthy, 'hit_rate' => null, 'hit_rate_status' => 'unavailable without cache instrumentation']]);
    }

    public function queues(): mixed
    {
        return response()->json(['data' => $this->queueSummary()]);
    }

    public function failedJobs(Request $request): mixed
    {
        if (! Schema::hasTable('failed_jobs')) {
            return response()->json(['data' => []]);
        }
        $jobs = DB::table('failed_jobs')->select(['id', 'uuid', 'connection', 'queue', 'failed_at', 'exception'])->latest('failed_at')->paginate($this->perPage($request));
        $jobs->getCollection()->transform(fn (object $job) => ['id' => $job->id, 'uuid' => $job->uuid, 'connection' => $job->connection, 'queue' => $job->queue, 'failed_at' => $job->failed_at, 'error' => $this->safeException($job->exception)]);

        return response()->json(['data' => $jobs]);
    }

    public function scheduler(Request $request): mixed
    {
        return response()->json(['data' => PerformanceSchedulerRun::latest('started_at')->paginate($this->perPage($request))]);
    }

    public function health(): mixed
    {
        return response()->json(['data' => $this->healthSummary()]);
    }

    public function webVitals(Request $request): mixed
    {
        [$from, $to] = $this->window($request);

        return response()->json(['data' => $this->webVitalsSummary($from, $to)]);
    }

    public function benchmarks(): mixed
    {
        return response()->json(['data' => ['available' => false, 'records' => [], 'message' => 'No controlled benchmark run has been recorded in this environment.']]);
    }

    public function alerts(Request $request): mixed
    {
        return response()->json(['data' => PerformanceAlertEvent::with('rule:id,key,name,metric,severity')->latest('triggered_at')->paginate($this->perPage($request))]);
    }

    public function storeAlertRule(Request $request): mixed
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:performance_alert_rules,key'], 'name' => ['required', 'string', 'max:255'], 'metric' => ['required', Rule::in(['api.p95_latency_ms', 'api.error_rate', 'queue.backlog'])], 'operator' => ['required', Rule::in(['>', '>=', '<', '<='])], 'threshold' => ['required', 'numeric', 'min:0'], 'window_seconds' => ['sometimes', 'integer', 'min:60', 'max:86400'], 'cooldown_seconds' => ['sometimes', 'integer', 'min:60', 'max:604800'], 'severity' => ['sometimes', Rule::in(['info', 'warning', 'critical'])], 'enabled' => ['sometimes', 'boolean']]);

        return response()->json(['data' => PerformanceAlertRule::create($data)], 201);
    }

    public function acknowledgeAlert(Request $request, PerformanceAlertEvent $event): mixed
    {
        $event->update(['status' => 'acknowledged', 'acknowledged_by' => $request->user()->id, 'acknowledged_at' => now()]);
        app(SecurityAuditService::class)->event($request, 'performance.alert.acknowledged', 'info', null, ['alert_event_id' => $event->id]);

        return response()->json(['data' => $event->fresh()]);
    }

    public function settings(): mixed
    {
        return response()->json(['data' => PerformanceSetting::orderBy('key')->get(['id', 'key', 'value', 'updated_at'])]);
    }

    public function updateSetting(Request $request, string $key): mixed
    {
        $data = $request->validate(['value' => ['required', 'array']]);
        $setting = PerformanceSetting::updateOrCreate(['key' => $key], ['value' => $data['value'], 'updated_by' => $request->user()->id]);
        app(SecurityAuditService::class)->event($request, 'performance.setting.updated', 'warning', null, ['key' => $key]);

        return response()->json(['data' => $setting]);
    }

    public function recordWebVitals(Request $request): mixed
    {
        $data = $request->validate(['route' => ['required', 'string', 'max:255'], 'lcp_ms' => ['nullable', 'numeric', 'min:0', 'max:120000'], 'inp_ms' => ['nullable', 'numeric', 'min:0', 'max:120000'], 'cls' => ['nullable', 'numeric', 'min:0', 'max:10'], 'device_class' => ['nullable', 'string', 'max:30'], 'connection' => ['nullable', 'string', 'max:30']]);
        PerformanceWebVital::create($data + ['occurred_at' => now()]);

        return response()->json(['data' => ['recorded' => true]], 202);
    }

    private function requestSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $base = PerformanceRequestMetric::whereBetween('occurred_at', [$from, $to]);
        $durations = (clone $base)->orderBy('duration_ms')->limit(10000)->pluck('duration_ms')->map(fn ($value) => (float) $value)->values();
        $total = $durations->count();
        $errors = (clone $base)->where('status', '>=', 500)->count();

        return ['requests' => $total, 'avg_ms' => $total ? round($durations->avg(), 3) : null, 'p50_ms' => $this->percentile($durations, 0.5), 'p95_ms' => $this->percentile($durations, 0.95), 'p99_ms' => $this->percentile($durations, 0.99), 'error_rate' => $total ? round(($errors / $total) * 100, 3) : null, 'errors' => $errors, 'response_bytes' => (int) ((clone $base)->sum('response_bytes')), 'memory_peak_bytes' => (int) ((clone $base)->max('memory_peak_bytes')), 'measured' => $total > 0];
    }

    private function queueSummary(): array
    {
        try {
            $pending = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
            $byQueue = Schema::hasTable('jobs') ? DB::table('jobs')->select('queue', DB::raw('count(*) as total'))->groupBy('queue')->pluck('total', 'queue')->map(fn ($value) => (int) $value)->all() : [];
            $failed = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;

            return ['connection' => config('queue.default'), 'pending' => $pending, 'failed' => $failed, 'by_queue' => $byQueue, 'workers' => null, 'oldest_pending_at' => null, 'workers_status' => 'unavailable without a worker heartbeat'];
        } catch (\Throwable $exception) {
            return ['connection' => config('queue.default'), 'pending' => null, 'failed' => null, 'by_queue' => [], 'workers' => null, 'error' => $exception->getMessage()];
        }
    }

    private function cacheSummary(): array
    {
        $healthy = true;
        try {
            Cache::store()->get('performance:health:read');
        } catch (\Throwable) {
            $healthy = false;
        }

        return ['store' => config('cache.default'), 'driver' => config('cache.stores.'.config('cache.default').'.driver'), 'healthy' => $healthy, 'hit_rate' => null, 'hit_rate_status' => 'unavailable without cache instrumentation'];
    }

    private function healthSummary(): array
    {
        $database = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $database = false;
        }
        $cache = $this->cacheSummary();

        return ['liveness' => 'ok', 'readiness' => $database ? 'ok' : 'failed', 'database' => $database ? 'ok' : 'failed', 'cache' => $cache['healthy'] ? 'ok' : 'failed', 'queue' => config('queue.default'), 'storage' => is_writable(storage_path()) ? 'ok' : 'failed', 'memory_process_bytes' => memory_get_usage(true), 'memory_peak_process_bytes' => memory_get_peak_usage(true), 'cpu' => null, 'disk_bytes_free' => @disk_free_space(storage_path()) ?: null];
    }

    private function webVitalsSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = PerformanceWebVital::whereBetween('occurred_at', [$from, $to])->get();

        return ['samples' => $rows->count(), 'lcp_ms' => $this->percentile($rows->pluck('lcp_ms')->filter()->sort()->values(), 0.75), 'inp_ms' => $this->percentile($rows->pluck('inp_ms')->filter()->sort()->values(), 0.75), 'cls' => $this->percentile($rows->pluck('cls')->filter()->sort()->values(), 0.75), 'measured' => $rows->isNotEmpty()];
    }

    private function window(Request $request): array
    {
        $request->validate(['from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date'], 'days' => ['sometimes', 'integer', 'min:1', 'max:30']]);
        $to = $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->endOfDay() : now()->toImmutable();
        $from = $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->startOfDay() : $to->subDays(min(max($request->integer('days', config('performance.default_window_days')), 1), 30));

        return [$from, $to];
    }

    private function percentile($values, float $percentile): ?float
    {
        $values = collect($values)->filter(fn ($value) => is_numeric($value))->sort()->values();
        if ($values->isEmpty()) {
            return null;
        }

        return round((float) $values->get((int) min($values->count() - 1, max(0, ceil($values->count() * $percentile) - 1))), 3);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 1), 100);
    }

    private function safeException(?string $exception): string
    {
        $line = trim(strtok($exception ?: 'Unknown queue failure', "\n"));

        return preg_replace('/(password|token|secret|key)\s*[=:]\s*[^,\s]+/i', '$1=[REDACTED]', $line) ?: 'Queue failure';
    }
}
