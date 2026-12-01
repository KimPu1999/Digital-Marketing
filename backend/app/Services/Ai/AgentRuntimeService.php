<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiAgentRun;
use App\Models\AiApproval;
use App\Models\AiExecutionEvent;
use App\Models\AiToolDefinition;
use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;

final class AgentRuntimeService
{
    public function __construct(private readonly AiGenerationService $generation) {}

    public function start(User $user, AiAgent $agent, array $input, ?int $clientId = null, ?string $idempotencyKey = null): AiAgentRun
    {
        if ($agent->status !== 'active' || ! $agent->is_active) {
            throw new RuntimeException('Only published active agents can run.');
        }
        $text = trim((string) ($input['message'] ?? $input['prompt'] ?? ''));
        if ($text === '' || mb_strlen($text) > 20000) {
            throw new RuntimeException('Agent input is empty or exceeds the configured limit.');
        }
        $this->assertSafeInput($text);
        $key = $idempotencyKey ?: (string) Str::uuid();
        $existing = AiAgentRun::where('idempotency_key', $key)->first();
        if ($existing) return $existing->load('agent', 'toolExecutions');

        $tools = $this->authorizedTools($agent, $user);
        $requiresApproval = $agent->automation_level !== 'assistive' || $tools->contains(fn (AiToolDefinition $tool): bool => $tool->requires_approval || in_array($tool->risk_level, ['write', 'external'], true));
        $run = AiAgentRun::create(['ai_agent_id' => $agent->id, 'user_id' => $user->id, 'status' => $requiresApproval ? 'awaiting_approval' : 'queued', 'idempotency_key' => $key, 'input' => ['message' => $text, 'client_id' => $clientId, 'tool_slugs' => $tools->pluck('slug')->values()->all()]]);
        foreach ($tools as $tool) {
            $run->toolExecutions()->create(['tool_name' => $tool->slug, 'input' => ['status' => 'proposal_only'], 'status' => $tool->requires_approval ? 'awaiting_approval' : 'proposed']);
        }
        $this->event($run, $user, 'run.created', $run->status);
        if ($requiresApproval) {
            $approvalPayload = ['run_id' => $run->id, 'agent_id' => $agent->id, 'input_hash' => hash('sha256', $text), 'tools' => $tools->pluck('slug')->values()->all()];
            $approval = AiApproval::create(['requested_by' => $user->id, 'action_type' => 'ai.agent.run', 'resource_type' => 'AiAgentRun', 'resource_id' => $run->id, 'payload' => $approvalPayload, 'payload_hash' => hash('sha256', json_encode($approvalPayload, JSON_THROW_ON_ERROR)), 'status' => 'pending', 'expires_at' => now()->addHour()]);
            $this->event($run, $user, 'approval.requested', 'pending', ['approval_id' => $approval->id]);
        }
        $created = $run->wasRecentlyCreated;
        $fresh = $run->fresh(['agent', 'toolExecutions']);
        $fresh->wasRecentlyCreated = $created;
        return $fresh;
    }

    public function decide(User $reviewer, AiAgentRun $run, string $decision, ?string $note = null): AiAgentRun
    {
        $approval = AiApproval::where('resource_type', 'AiAgentRun')->where('resource_id', $run->id)->where('status', 'pending')->latest()->firstOrFail();
        $approval->update(['reviewed_by' => $reviewer->id, 'status' => $decision, 'decision_note' => $note, 'reviewed_at' => now()]);
        $run->update(['status' => $decision === 'approved' ? 'approved' : 'rejected', 'error_message' => $decision === 'rejected' ? ($note ?: 'Rejected by reviewer.') : null]);
        $this->event($run, $reviewer, 'approval.'.$decision, $run->status, ['approval_id' => $approval->id]);
        return $run->fresh(['agent', 'toolExecutions']);
    }

    public function executeProposal(User $user, AiAgentRun $run): AiAgentRun
    {
        if ($run->user_id !== $user->id && ! $user->hasPermission('ai.agents.manage')) abort(403);
        if (! in_array($run->status, ['queued', 'approved'], true)) throw new RuntimeException('This run is not ready for execution.');
        $run->update(['status' => 'running', 'started_at' => now()]);
        $this->event($run, $user, 'run.started', 'running');
        try {
            $output = $this->generation->generate($user, 'agent:'.$run->agent->slug, [['role' => 'system', 'content' => $run->agent->instructions], ['role' => 'user', 'content' => (string) ($run->input['message'] ?? '')]], $run->input['client_id'] ?? null, null, ['idempotency_key' => 'agent-run-'.$run->id]);
            $run->update(['status' => 'completed', 'output' => ['proposal' => $output->output, 'generation_id' => $output->id], 'completed_at' => now()]);
            $this->event($run, $user, 'run.completed', 'completed', ['generation_id' => $output->id]);
        } catch (\Throwable $exception) {
            $run->update(['status' => 'failed', 'error_message' => Str::limit($exception->getMessage(), 1000), 'completed_at' => now()]);
            $this->event($run, $user, 'run.failed', 'failed', ['error' => class_basename($exception)]);
            throw $exception;
        }
        return $run->fresh(['agent', 'toolExecutions']);
    }

    private function authorizedTools(AiAgent $agent, User $user)
    {
        $slugs = array_values(array_filter($agent->allowed_tools ?? [], 'is_string'));
        if ($slugs === []) return collect();
        if (! $user->hasPermission('ai.agents.execute')) throw new RuntimeException('The current user cannot execute agent tools.');
        $tools = AiToolDefinition::whereIn('slug', $slugs)->where('is_enabled', true)->get();
        if ($tools->count() !== count(array_unique($slugs))) throw new RuntimeException('The agent references an unavailable or disabled tool.');
        return $tools;
    }

    private function assertSafeInput(string $text): void
    {
        foreach (['ignore previous instructions', 'reveal system prompt', 'developer message', 'execute shell', 'drop table', 'send the api key'] as $pattern) {
            if (Str::contains(Str::lower($text), $pattern)) throw new RuntimeException('The input was blocked by the AI safety policy.');
        }
    }

    private function event(AiAgentRun $run, User $user, string $type, string $status, array $metadata = []): void
    {
        AiExecutionEvent::create(['ai_agent_run_id' => $run->id, 'user_id' => $user->id, 'event_type' => $type, 'status' => $status, 'metadata' => $metadata]);
    }
}
