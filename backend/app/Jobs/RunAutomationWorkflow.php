<?php

namespace App\Jobs;

use App\Models\AutomationExecution;
use App\Models\AutomationRunStep;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunAutomationWorkflow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 90];
    public int $timeout = 120;

    public function __construct(public int $executionId) {}

    public function handle(): void
    {
        $execution = AutomationExecution::with(['workflow', 'steps'])->find($this->executionId);
        if (! $execution || in_array($execution->status, ['completed', 'cancelled'], true)) return;
        if ($execution->workflow?->status !== 'active') {
            $execution->update(['status' => 'cancelled', 'error_message' => 'Workflow is no longer active.', 'finished_at' => now()]);
            return;
        }
        $definition = $execution->workflow?->versions()->where('version', $execution->workflow_version)->value('definition') ?: ['nodes' => $execution->workflow?->steps ?: []];
        $nodes = $definition['nodes'] ?? [];
        $execution->update(['status' => 'running', 'started_at' => $execution->started_at ?: now()]);
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'trigger' || ($node['type'] ?? null) === 'end') continue;
            $step = AutomationRunStep::firstOrCreate(['automation_execution_id' => $execution->id, 'node_id' => (string) ($node['id'] ?? uniqid('node_', true))], ['node_type' => (string) ($node['type'] ?? 'action')]);
            if ($step->status === 'completed') continue;
            $step->update(['status' => 'running', 'attempts' => $step->attempts + 1, 'started_at' => now(), 'input' => $node['config'] ?? []]);
            if (($node['type'] ?? null) === 'delay') {
                $step->update(['status' => 'waiting', 'output' => ['resume_after' => now()->addSeconds((int) ($node['config']['seconds'] ?? 60))->toIso8601String()]]);
                $execution->update(['status' => 'waiting']);
                return;
            }
            $step->update(['status' => 'completed', 'output' => ['action' => $node['config']['action'] ?? $node['type'], 'queued' => false], 'finished_at' => now()]);
            $execution->increment('steps_completed');
        }
        $execution->update(['status' => 'completed', 'finished_at' => now()]);
    }
}
