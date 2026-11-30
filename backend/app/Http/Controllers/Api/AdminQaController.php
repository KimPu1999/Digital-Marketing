<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminQaController extends Controller
{
    public function dashboard(): mixed
    {
        $checks = $this->checks();
        $statuses = array_column($checks, 'status');
        $status = in_array('failed', $statuses, true)
            ? 'not_ready'
            : (in_array('not_recorded', $statuses, true) ? 'conditional' : 'ready');

        return response()->json(['data' => [
            'status' => $status,
            'checks' => $checks,
            'test_runs' => $this->artifactSummary('test-run'),
            'coverage' => $this->artifactSummary('coverage'),
            'bugs' => $this->artifactSummary('bug'),
            'release_readiness' => [
                'status' => $status,
                'release_blockers' => array_values(array_filter($checks, fn (array $check) => $check['status'] === 'failed')),
                'manual_review_required' => array_values(array_filter($checks, fn (array $check) => $check['status'] === 'not_recorded')),
            ],
        ]]);
    }

    public function testRuns(Request $request): mixed
    {
        return $this->artifactResponse('test-run', $request);
    }

    public function coverage(Request $request): mixed
    {
        return $this->artifactResponse('coverage', $request);
    }

    public function bugs(Request $request): mixed
    {
        return $this->artifactResponse('bug', $request);
    }

    public function reports(Request $request): mixed
    {
        return $this->artifactResponse('report', $request);
    }

    public function releaseReadiness(): mixed
    {
        return response()->json(['data' => $this->dashboard()->getData(true)['data']['release_readiness']]);
    }

    public function settings(): mixed
    {
        return response()->json(['data' => [
            'enabled' => config('qa.enabled'),
            'artifact_path' => config('qa.artifact_path'),
            'critical_tables' => config('qa.critical_tables'),
            'command_execution' => false,
        ]]);
    }

    /** @return array<int, array{key: string, label: string, status: string, evidence: mixed}> */
    private function checks(): array
    {
        $databaseConnected = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $databaseConnected = false;
        }

        $missingTables = array_values(array_filter(
            config('qa.critical_tables', []),
            fn (string $table) => ! Schema::hasTable($table),
        ));
        $registered = array_keys(PermissionRegistry::definitions());
        $missingPermissions = Schema::hasTable('permissions')
            ? array_values(array_diff($registered, Permission::whereIn('slug', $registered)->pluck('slug')->all()))
            : $registered;
        $restoreVerified = Schema::hasTable('security_restore_verifications')
            && DB::table('security_restore_verifications')->where('status', 'verified')->exists();
        $artifacts = $this->artifactFiles();

        return [
            ['key' => 'database', 'label' => 'Database connection', 'status' => $databaseConnected ? 'passed' : 'failed', 'evidence' => ['driver' => config('database.default')]],
            ['key' => 'migrations', 'label' => 'Critical schema', 'status' => $missingTables ? 'failed' : 'passed', 'evidence' => ['missing_tables' => $missingTables]],
            ['key' => 'permissions', 'label' => 'Permission registry sync', 'status' => $missingPermissions ? 'failed' : 'passed', 'evidence' => ['missing_permissions' => $missingPermissions]],
            ['key' => 'test_artifacts', 'label' => 'Imported CI test artifacts', 'status' => $artifacts ? 'passed' : 'not_recorded', 'evidence' => ['count' => count($artifacts), 'path' => config('qa.artifact_path')]],
            ['key' => 'backup_restore', 'label' => 'Backup restore verification', 'status' => $restoreVerified ? 'passed' : 'not_recorded', 'evidence' => ['verified' => $restoreVerified]],
        ];
    }

    private function artifactResponse(string $prefix, Request $request): mixed
    {
        $items = $this->artifactSummary($prefix)['items'];
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $items = array_values(array_filter($items, fn (array $item) => str_contains(strtolower($item['name']), strtolower($search))));
        }

        return response()->json(['data' => [
            'items' => array_values($items),
            'status' => $items ? 'recorded' : 'not_recorded',
        ]]);
    }

    /** @return array{status: string, count: int, items: array<int, array<string, mixed>>} */
    private function artifactSummary(string $prefix): array
    {
        $files = $this->artifactFiles($prefix);
        $items = array_map(fn (string $file) => [
            'name' => basename($file),
            'size_bytes' => filesize($file) ?: 0,
            'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
        ], $files);

        return ['status' => $items ? 'recorded' : 'not_recorded', 'count' => count($items), 'items' => $items];
    }

    /** @return array<int, string> */
    private function artifactFiles(?string $prefix = null): array
    {
        $directory = storage_path((string) config('qa.artifact_path', 'qa'));
        if (! is_dir($directory)) {
            return [];
        }

        $pattern = $prefix ? $directory.'/'.$prefix.'*.json' : $directory.'/*.json';

        return glob($pattern) ?: [];
    }
}
