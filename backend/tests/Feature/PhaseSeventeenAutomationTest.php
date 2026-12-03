<?php

namespace Tests\Feature;

use App\Models\AutomationWorkflow;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSeventeenAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_automation_workflows_are_scoped_to_the_authenticated_client_membership(): void
    {
        $role = Role::create(['slug' => 'tenant-automation-manager', 'name' => 'Tenant Automation Manager']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('slug', ['dashboard.read', 'marketing.read', 'marketing.automation.manage', 'automation.view', 'automation.update'])->pluck('id'));
        $clientA = Client::create(['identifier' => 'AUTO-A', 'full_name' => 'Agency A', 'status' => 'active']);
        $clientB = Client::create(['identifier' => 'AUTO-B', 'full_name' => 'Agency B', 'status' => 'active']);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        ClientMembership::create(['client_id' => $clientA->id, 'user_id' => $user->id, 'role' => 'administrator', 'status' => 'active']);

        AutomationWorkflow::create(['client_id' => $clientA->id, 'name' => 'A workflow', 'status' => 'draft', 'created_by' => $user->id]);
        $other = AutomationWorkflow::create(['client_id' => $clientB->id, 'name' => 'B workflow', 'status' => 'draft', 'created_by' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/admin/marketing/automations')->assertOk();
        $this->assertSame(['A workflow'], collect($response->json('data.data'))->pluck('name')->all());
        $this->actingAs($user, 'sanctum')->getJson('/api/admin/marketing/automations/'.$other->id)->assertNotFound();
    }

    public function test_editing_an_active_workflow_creates_a_draft_revision(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $definition = ['nodes' => [
            ['id' => 'trigger', 'type' => 'trigger', 'config' => ['event' => 'lead.created']],
            ['id' => 'end', 'type' => 'end', 'config' => []],
        ], 'edges' => [['from' => 'trigger', 'to' => 'end']]];

        $workflow = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/marketing/automations', ['name' => 'Versioned workflow', 'definition' => $definition])->assertCreated()->json('data');
        $id = $workflow['id'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/marketing/automations/'.$id.'/publish')->assertOk();
        $updated = $this->actingAs($admin, 'sanctum')->putJson('/api/admin/marketing/automations/'.$id, ['name' => 'Draft revision', 'definition' => $definition])->assertOk()->json('data');

        $this->assertSame('draft', $updated['status']);
        $this->assertDatabaseHas('automation_versions', ['automation_workflow_id' => $id, 'version' => 1, 'status' => 'published']);
        $this->assertDatabaseHas('automation_versions', ['automation_workflow_id' => $id, 'version' => 2, 'status' => 'draft']);
    }

    public function test_automation_dashboard_reports_persisted_execution_states(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $workflow = AutomationWorkflow::create(['name' => 'Dashboard workflow', 'status' => 'active', 'created_by' => $admin->id]);
        $workflow->executions()->create(['idempotency_key' => 'phase17-dashboard-complete', 'status' => 'completed', 'started_at' => now()->subSecond(), 'finished_at' => now()]);
        $workflow->executions()->create(['idempotency_key' => 'phase17-dashboard-failed', 'status' => 'failed']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/marketing/automation-dashboard')
            ->assertOk()
            ->assertJsonPath('data.workflows.active', 1)
            ->assertJsonPath('data.executions.total', 2)
            ->assertJsonPath('data.executions.completed', 1)
            ->assertJsonPath('data.executions.failed', 1);
    }
}
