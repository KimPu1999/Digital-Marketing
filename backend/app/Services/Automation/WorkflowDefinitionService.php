<?php

namespace App\Services\Automation;

use App\Models\AutomationVersion;
use App\Models\AutomationWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WorkflowDefinitionService
{
    public const STATUSES = ['draft', 'active', 'paused', 'archived'];
    public const NODE_TYPES = ['trigger', 'condition', 'action', 'delay', 'branch', 'end'];
    public const ACTIONS = ['send_email', 'send_internal_notification', 'create_task', 'assign_team_member', 'update_lead_status', 'update_lead_score', 'add_contact_tag', 'add_contact_to_segment', 'create_campaign_draft', 'schedule_follow_up', 'generate_ai_content', 'request_human_approval', 'send_approved_outbound_webhook', 'wait'];

    /** @return array{valid: bool, errors: array<int, string>, warnings: array<int, string>} */
    public function validate(array $definition): array
    {
        $nodes = array_values($definition['nodes'] ?? []);
        $edges = array_values($definition['edges'] ?? []);
        $errors = [];
        $warnings = [];
        $ids = [];
        foreach ($nodes as $node) {
            $id = (string) ($node['id'] ?? '');
            $type = (string) ($node['type'] ?? '');
            if ($id === '' || isset($ids[$id])) $errors[] = 'Every node must have a unique id.';
            $ids[$id] = true;
            if (! in_array($type, self::NODE_TYPES, true)) $errors[] = "Unsupported node type: {$type}.";
            if (in_array($type, ['trigger', 'action', 'delay', 'condition'], true) && empty($node['config'])) $errors[] = "Node {$id} is missing configuration.";
            if ($type === 'action' && ! in_array((string) ($node['config']['action'] ?? ''), self::ACTIONS, true)) $errors[] = "Node {$id} uses an unsupported action.";
        }
        if (! collect($nodes)->contains(fn (array $node) => ($node['type'] ?? null) === 'trigger')) $errors[] = 'A workflow needs at least one trigger node.';
        if (! collect($nodes)->contains(fn (array $node) => ($node['type'] ?? null) === 'end')) $errors[] = 'A workflow needs at least one end node.';
        $adjacency = [];
        foreach ($edges as $edge) {
            $from = (string) ($edge['from'] ?? $edge['source'] ?? '');
            $to = (string) ($edge['to'] ?? $edge['target'] ?? '');
            if (! isset($ids[$from], $ids[$to])) $errors[] = 'Connections must reference existing nodes.';
            if ($from === $to) $errors[] = 'A node cannot connect to itself.';
            $adjacency[$from][] = $to;
        }
        $visiting = $visited = [];
        $visit = function (string $node) use (&$visit, &$visiting, &$visited, $adjacency): bool {
            if (($visiting[$node] ?? false) === true) return true;
            if (($visited[$node] ?? false) === true) return false;
            $visiting[$node] = true;
            foreach ($adjacency[$node] ?? [] as $next) if ($visit($next)) return true;
            $visiting[$node] = false;
            $visited[$node] = true;
            return false;
        };
        foreach (array_keys($ids) as $id) if ($visit($id)) { $errors[] = 'Workflow connections cannot contain cycles.'; break; }
        if (count($nodes) > 50) $errors[] = 'A workflow cannot contain more than 50 nodes.';
        if (! $errors && count($edges) === 0) $warnings[] = 'Connect the trigger to an end node before publishing.';

        return ['valid' => $errors === [], 'errors' => array_values(array_unique($errors)), 'warnings' => $warnings];
    }

    public function definition(AutomationWorkflow $workflow): array
    {
        return ['nodes' => $workflow->steps ?: [], 'edges' => $workflow->trigger['edges'] ?? []];
    }

    public function saveVersion(AutomationWorkflow $workflow, array $definition, ?int $userId, string $status = 'draft'): AutomationVersion
    {
        $version = ((int) $workflow->version) + 1;
        $workflow->update(['trigger' => ['event' => $definition['trigger']['event'] ?? null, 'edges' => $definition['edges'] ?? []], 'steps' => $definition['nodes'] ?? [], 'version' => $version, 'updated_by' => $userId]);
        return $workflow->versions()->create(['version' => $version, 'definition' => $definition, 'status' => $status, 'created_by' => $userId]);
    }

    public function createVersionIfMissing(AutomationWorkflow $workflow, ?int $userId): AutomationVersion
    {
        return $workflow->versions()->latest('version')->first() ?: $workflow->versions()->create(['version' => $workflow->version, 'definition' => $this->definition($workflow), 'status' => $workflow->status, 'created_by' => $userId]);
    }
}
