<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_liveness_is_public_and_readiness_does_not_expose_secrets(): void
    {
        $this->getJson('/api/health/live')->assertOk()->assertJson(['status' => 'ok']);
        $this->getJson('/api/health/ready')
            ->assertOk()
            ->assertJsonStructure(['status', 'data' => ['checks']])
            ->assertJsonPath('data.checks.application.status', 'ok')
            ->assertJsonPath('data.checks.database.status', 'ok')
            ->assertJsonPath('data.checks.cache.status', 'ok')
            ->assertJsonMissing(['password', 'APP_KEY']);
    }

    public function test_operations_manager_can_record_readiness_and_requires_approval(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($user, 'sanctum')->putJson('/api/admin/launch/readiness/backend-tests', ['title' => 'Backend tests', 'status' => 'passed', 'evidence' => 'CI run 123'])->assertOk();
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/admin/launch/readiness')->assertOk();
        $this->assertFalse($response->json('data.summary.requires_human_approval') === false);
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/launch/approvals', ['environment' => 'staging', 'status' => 'approved', 'notes' => 'Approved after staging verification'])->assertCreated();
        $this->assertDatabaseHas('launch_approvals', ['environment' => 'staging', 'status' => 'approved']);
    }

    public function test_admin_operations_resources_are_registered_under_the_admin_api_prefix(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        foreach (['/api/admin/system/overview', '/api/admin/system/health', '/api/admin/system/feature-flags', '/api/admin/launch/readiness'] as $endpoint) {
            $status = $this->actingAs($user, 'sanctum')->getJson($endpoint)->getStatusCode();
            $this->assertContains($status, [200, 503], "Unexpected status for {$endpoint}: {$status}");
        }
    }
}
