<?php

namespace Tests\Feature;

use App\Models\MarketingRequest;
use App\Models\Project;
use App\Models\ResourceAllocation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyNineOperationsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }
    private function project(User $user): Project { return Project::create(['identifier' => 'PRJ-OPS-'.uniqid(), 'name' => 'Operations project', 'status' => 'planning', 'owner_id' => $user->id, 'project_manager_id' => $user->id, 'created_by' => $user->id, 'updated_by' => $user->id]); }

    public function test_confirmed_allocations_are_capacity_checked(): void
    {
        $admin = $this->admin(); $worker = User::factory()->create(); $project = $this->project($admin);
        $first = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/allocations', ['project_id' => $project->id, 'user_id' => $worker->id, 'resource_type' => 'employee', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'planned_hours' => 80, 'allocation_percent' => 80, 'status' => 'confirmed'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/allocations', ['project_id' => $project->id, 'user_id' => $worker->id, 'resource_type' => 'employee', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-20', 'planned_hours' => 30, 'allocation_percent' => 30, 'status' => 'confirmed'])->assertStatus(409)->assertJsonPath('status', 'allocation_conflict');
        $tentative = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/allocations', ['project_id' => $project->id, 'user_id' => $worker->id, 'resource_type' => 'employee', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-20', 'planned_hours' => 30, 'allocation_percent' => 30])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/allocations/'.$tentative['id'].'/confirm')->assertStatus(409)->assertJsonPath('status', 'allocation_conflict');
        $this->assertDatabaseCount('resource_allocations', 2);
        $this->assertSame('confirmed', $first['status']);
    }

    public function test_marketing_requests_are_idempotent_and_require_review(): void
    {
        $admin = $this->admin(); $project = $this->project($admin); $payload = ['project_id' => $project->id, 'request_type' => 'content', 'title' => 'Campaign brief request', 'purpose' => 'Prepare an approved content brief', 'idempotency_key' => 'request-ops-1'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/requests', $payload)->assertCreated()->assertJsonPath('data.status', 'submitted');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/requests', $payload)->assertOk();
        $request = MarketingRequest::firstOrFail();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/operations/requests/'.$request->id.'/submit')->assertOk()->assertJsonPath('data.approval_status', 'pending');
        $this->assertDatabaseCount('marketing_requests', 1);
        $this->assertDatabaseCount('project_tasks', 0);
        $this->assertDatabaseCount('finance_orders', 0);
        $this->assertTrue(ResourceAllocation::count() === 0);
    }
}
