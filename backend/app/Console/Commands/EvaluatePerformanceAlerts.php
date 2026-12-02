<?php

namespace App\Console\Commands;

use App\Models\PerformanceAlertEvent;
use App\Models\PerformanceAlertRule;
use App\Models\PerformanceRequestMetric;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EvaluatePerformanceAlerts extends Command
{
    protected $signature = 'performance:evaluate-alerts';

    protected $description = 'Evaluate configured performance alert rules against observed metrics';

    public function handle(): int
    {
        $created = 0;
        foreach (PerformanceAlertRule::where('enabled', true)->get() as $rule) {
            $observed = match ($rule->metric) {
                'api.p95_latency_ms' => $this->p95(),
                'api.error_rate' => $this->errorRate(),
                'queue.backlog' => Schema::hasTable('jobs') ? (float) DB::table('jobs')->count() : null,
                default => null,
            };
            if ($observed === null || ! $this->matches($observed, (string) $rule->operator, (float) $rule->threshold)) {
                continue;
            }
            $recent = PerformanceAlertEvent::where('performance_alert_rule_id', $rule->id)->latest('triggered_at')->first();
            if ($recent && $recent->triggered_at?->gt(now()->subSeconds($rule->cooldown_seconds))) {
                continue;
            }
            PerformanceAlertEvent::create(['performance_alert_rule_id' => $rule->id, 'status' => 'open', 'observed_value' => $observed, 'threshold' => $rule->threshold, 'details' => ['window_seconds' => $rule->window_seconds], 'triggered_at' => now()]);
            $created++;
        }
        $this->info('Created '.$created.' performance alert event(s).');

        return self::SUCCESS;
    }

    private function p95(): ?float
    {
        $values = PerformanceRequestMetric::where('occurred_at', '>=', now()->subMinutes(5))->orderBy('duration_ms')->limit(10000)->pluck('duration_ms')->values();

        return $values->isEmpty() ? null : (float) $values->get(min($values->count() - 1, max(0, (int) ceil($values->count() * .95) - 1)));
    }

    private function errorRate(): ?float
    {
        $query = PerformanceRequestMetric::where('occurred_at', '>=', now()->subMinutes(5));
        $total = (clone $query)->count();

        return $total ? ((clone $query)->where('status', '>=', 500)->count() / $total) * 100 : null;
    }

    private function matches(float $observed, string $operator, float $threshold): bool
    {
        return match ($operator) {
            '>' => $observed > $threshold, '>=' => $observed >= $threshold, '<' => $observed < $threshold, '<=' => $observed <= $threshold, default => false
        };
    }
}
