<?php

namespace App\Services;

use App\Models\Client;
use App\Models\TenantLifecycleEvent;
use Illuminate\Support\Facades\DB;

class TenantLifecycleService
{
    private const TRANSITIONS = [
        'active' => ['suspended', 'archived'],
        'suspended' => ['active', 'archived'],
        'archived' => ['active'],
        'prospect' => ['active', 'suspended', 'archived'],
        'pending' => ['active', 'suspended', 'archived'],
    ];

    public function impact(Client $tenant): array
    {
        $membership = DB::table('client_memberships')->where('client_id', $tenant->id);
        $sessions = DB::table('security_sessions')->whereIn('user_id', (clone $membership)->pluck('user_id'))->whereNull('revoked_at')->count();
        return ['tenant_id' => $tenant->id, 'current_status' => $tenant->status, 'lifecycle_version' => (int) ($tenant->lifecycle_version ?? 1), 'active_members' => (clone $membership)->where('status', 'active')->count(), 'pending_members' => (clone $membership)->where('status', 'pending')->count(), 'active_sessions' => $sessions, 'custom_domains' => DB::table('tenant_domains')->where('client_id', $tenant->id)->whereNotIn('status', ['disconnected'])->count(), 'active_workspaces' => DB::table('tenant_workspace_settings')->where('client_id', $tenant->id)->where('enabled', true)->count(), 'preservation' => ['business_records' => 'preserved', 'financial_records' => 'preserved', 'audit_records' => 'preserved'], 'suspension_policy' => ['ordinary_operations' => 'restricted', 'financial_reconciliation' => 'maintenance_only', 'backup_and_retention' => 'preserved']];
    }

    public function transition(Client $tenant, string $toStatus, string $reason, ?string $category, ?int $actorId, ?int $expectedVersion = null): Client
    {
        return DB::transaction(function () use ($tenant, $toStatus, $reason, $category, $actorId, $expectedVersion): Client {
            $locked = Client::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $version = (int) ($locked->lifecycle_version ?? 1);
            abort_if($expectedVersion !== null && $expectedVersion !== $version, 409, 'TENANT_LIFECYCLE_VERSION_CONFLICT');
            abort_unless(in_array($toStatus, self::TRANSITIONS[$locked->status] ?? [], true), 422, "Tenant cannot transition from {$locked->status} to {$toStatus}.");
            $impact = $this->impact($locked);
            $from = $locked->status;
            $locked->update(['status' => $toStatus, 'lifecycle_version' => $version + 1, 'converted_at' => $toStatus === 'active' ? ($locked->converted_at ?? now()) : $locked->converted_at]);
            TenantLifecycleEvent::create(['client_id' => $locked->id, 'actor_id' => $actorId, 'from_status' => $from, 'to_status' => $toStatus, 'reason_category' => $category, 'reason' => $reason, 'lifecycle_version' => $version + 1, 'impact_snapshot' => $impact, 'effective_at' => now()]);
            if (in_array($toStatus, ['suspended', 'archived'], true)) {
                $userIds = DB::table('client_memberships')->where('client_id', $locked->id)->pluck('user_id');
                DB::table('security_sessions')->whereIn('user_id', $userIds)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            return $locked->fresh();
        });
    }
}
