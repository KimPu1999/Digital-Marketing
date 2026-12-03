<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeploymentRelease;
use App\Models\FeatureFlag;
use App\Models\LaunchApproval;
use App\Models\LaunchReadinessCheck;
use App\Models\MaintenanceWindow;
use App\Models\SystemHealthCheck;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminOperationsController extends Controller
{
    public function overview(): mixed
    {
        $checks = $this->checks();
        return response()->json(['data' => [
            'environment' => app()->environment(),
            'version' => config('app.version', env('APP_VERSION')),
            'health' => $checks,
            'queue' => ['connection' => config('queue.default'), 'pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null, 'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null],
            'storage' => ['disk' => config('filesystems.default'), 'writable' => is_writable(storage_path()), 'free_bytes' => @disk_free_space(storage_path()) ?: null],
            'performance' => ['metrics_enabled' => (bool) config('performance.metrics_enabled'), 'sample_rate' => config('performance.sample_rate'), 'measured' => Schema::hasTable('performance_request_metrics') ? DB::table('performance_request_metrics')->count() > 0 : false],
            'maintenance' => MaintenanceWindow::where('status', 'planned')->where('starts_at', '>', now())->orderBy('starts_at')->first(['id', 'title', 'starts_at', 'ends_at']),
        ]]);
    }

    public function health(): mixed
    {
        $checks = $this->checks();
        $ready = collect($checks)->every(fn (array $check) => $check['status'] === 'ok' || $check['status'] === 'unavailable');
        return response()->json(['status' => $ready ? 'ok' : 'failed', 'data' => ['checks' => $checks]], $ready ? 200 : 503);
    }

    public function flags(): mixed
    {
        return response()->json(['data' => FeatureFlag::orderBy('key')->get()]);
    }

    public function upsertFlag(Request $request, string $key): mixed
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'enabled' => ['required', 'boolean'], 'scope' => ['sometimes', Rule::in(['platform', 'environment', 'tenant'])], 'description' => ['nullable', 'string']]);
        $flag = FeatureFlag::updateOrCreate(['key' => $key], $data + ['updated_by' => $request->user()->id]);
        app(SecurityAuditService::class)->event($request, 'operations.feature_flag.updated', 'warning', null, ['key' => $key, 'enabled' => $flag->enabled]);
        return response()->json(['data' => $flag]);
    }

    public function maintenance(Request $request): mixed
    {
        return response()->json(['data' => MaintenanceWindow::latest('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeMaintenance(Request $request): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'reason' => ['nullable', 'string'], 'status' => ['sometimes', Rule::in(['planned', 'active', 'completed', 'cancelled'])], 'starts_at' => ['required', 'date'], 'ends_at' => ['nullable', 'date', 'after:starts_at']]);
        $window = MaintenanceWindow::create($data + ['created_by' => $request->user()->id]);
        app(SecurityAuditService::class)->event($request, 'operations.maintenance.created', 'warning', null, ['maintenance_id' => $window->id]);
        return response()->json(['data' => $window], 201);
    }

    public function releases(Request $request): mixed
    {
        return response()->json(['data' => DeploymentRelease::latest()->paginate($this->perPage($request))]);
    }

    public function readiness(): mixed
    {
        $checks = LaunchReadinessCheck::orderBy('blocking', 'desc')->orderBy('title')->get();
        $blocking = $checks->where('blocking', true);
        $passed = $blocking->where('status', 'passed')->count();
        return response()->json(['data' => ['checks' => $checks, 'summary' => ['total' => $checks->count(), 'blocking' => $blocking->count(), 'blocking_passed' => $passed, 'ready' => $blocking->isNotEmpty() && $passed === $blocking->count(), 'requires_human_approval' => ! LaunchApproval::where('environment', app()->environment())->where('status', 'approved')->exists()]]]);
    }

    public function upsertReadiness(Request $request, string $key): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'status' => ['required', Rule::in(['not_started', 'in_progress', 'passed', 'failed', 'blocked', 'not_applicable'])], 'owner' => ['nullable', 'string', 'max:120'], 'evidence' => ['nullable', 'string'], 'notes' => ['nullable', 'string'], 'blocking' => ['sometimes', 'boolean']]);
        $check = LaunchReadinessCheck::updateOrCreate(['key' => $key], $data + ['verified_by' => $request->user()->id, 'verified_at' => $data['status'] === 'passed' ? now() : null]);
        app(SecurityAuditService::class)->event($request, 'operations.readiness.updated', 'warning', null, ['key' => $key, 'status' => $check->status]);
        return response()->json(['data' => $check]);
    }

    public function approveLaunch(Request $request): mixed
    {
        $data = $request->validate(['environment' => ['required', 'string', 'max:40'], 'status' => ['required', Rule::in(['approved', 'rejected', 'pending'])], 'notes' => ['nullable', 'string']]);
        $approval = LaunchApproval::create($data + ['approved_by' => $data['status'] === 'approved' ? $request->user()->id : null, 'approved_at' => $data['status'] === 'approved' ? now() : null]);
        app(SecurityAuditService::class)->event($request, 'operations.launch.approval_recorded', 'critical', null, ['approval_id' => $approval->id, 'environment' => $approval->environment, 'status' => $approval->status]);
        return response()->json(['data' => $approval], 201);
    }

    private function checks(): array
    {
        $database = $this->probe(fn () => DB::connection()->getPdo());
        $cache = $this->probe(function (): void {
            $key = 'operations:health:probe:'.Str::uuid();
            $value = Str::random(32);
            Cache::store()->put($key, $value, now()->addSeconds(5));
            try {
                if (Cache::store()->get($key) !== $value) {
                    throw new \RuntimeException('Cache read-after-write verification failed.');
                }
            } finally {
                Cache::store()->forget($key);
            }
        });
        return [
            'application' => ['status' => 'ok', 'message' => 'Application process is responding.'],
            'database' => $database,
            'cache' => $cache,
            'storage' => ['status' => is_writable(storage_path()) ? 'ok' : 'failed', 'message' => is_writable(storage_path()) ? 'Storage is writable.' : 'Storage is not writable.'],
        ];
    }

    private function probe(callable $callback): array
    {
        $started = microtime(true);
        try {
            $callback();
            return ['status' => 'ok', 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        } catch (\Throwable $exception) {
            return ['status' => 'failed', 'message' => config('app.debug') ? $exception->getMessage() : 'Dependency check failed.'];
        }
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 25), 1), 100);
    }
}
