<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalIntegrationPhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_saas_operations_overview_uses_authoritative_records_and_exposes_boundaries(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/saas-operations/overview')
            ->assertOk()
            ->assertJsonStructure(['data' => ['observed_at', 'lifecycle', 'revenue', 'customer_success', 'usage', 'reliability', 'capabilities', 'boundaries']])
            ->assertJsonPath('data.revenue.measured', false)
            ->assertJsonPath('data.capabilities.production_deployment', 'approval_required');
    }

    public function test_non_administrator_cannot_read_saas_operations(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user, 'sanctum')->getJson('/api/admin/saas-operations/overview')->assertForbidden();
    }
}
