<?php

namespace App\Console\Commands;

use App\Models\PerformanceRequestMetric;
use App\Models\PerformanceSchedulerRun;
use App\Models\PerformanceWebVital;
use Illuminate\Console\Command;

class PurgePerformanceTelemetry extends Command
{
    protected $signature = 'performance:purge-telemetry {--dry-run : Report eligible records without deleting them}';

    protected $description = 'Purge sampled performance telemetry older than the configured retention window';

    public function handle(): int
    {
        $started = microtime(true);
        $before = now()->subDays((int) config('performance.retention_days'));
        $metrics = PerformanceRequestMetric::where('occurred_at', '<', $before)->count();
        $vitals = PerformanceWebVital::where('occurred_at', '<', $before)->count();
        if (! $this->option('dry-run')) {
            PerformanceRequestMetric::where('occurred_at', '<', $before)->delete();
            PerformanceWebVital::where('occurred_at', '<', $before)->delete();
        }
        PerformanceSchedulerRun::create(['command' => 'performance:purge-telemetry', 'status' => $this->option('dry-run') ? 'dry_run' : 'completed', 'started_at' => now()->subSeconds(microtime(true) - $started), 'completed_at' => now(), 'duration_ms' => round((microtime(true) - $started) * 1000, 3), 'output_summary' => "metrics={$metrics}; web_vitals={$vitals}"]);
        $this->info(($this->option('dry-run') ? 'Eligible' : 'Purged').' '.$metrics.' request metrics and '.$vitals.' web-vitals samples.');

        return self::SUCCESS;
    }
}
