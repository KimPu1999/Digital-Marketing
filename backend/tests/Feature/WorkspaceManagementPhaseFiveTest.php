<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceManagementPhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_platform_admin_can_read_registry_and_change_tenant_workspace_preference(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-PHASE05', 'full_name' => 'Phase Five tenant', 'status' => 'active']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/workspaces/overview')->assertOk()->assertJsonPath('data.kpis.registered_modules', 5);
        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id.'/workspace-settings')->assertOk();
        $finance = collect($response->json('data.workspaces'))->firstWhere('key', 'finance');

        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/platform/tenants/'.$tenant->id.'/workspace-settings', ['workspace_key' => 'finance', 'enabled' => false, 'expected_version' => $finance['configuration_version'], 'reason' => 'Temporary restriction for verification'])->assertOk()->assertJsonPath('data.enabled', false)->assertJsonPath('manifest.2.effective_access', false);
        $this->assertDatabaseHas('security_events', ['event_type' => 'platform.workspace.configuration_changed']);
    }

    public function test_stale_workspace_version_is_rejected_and_unknown_features_are_denied(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-CONFLICT', 'full_name' => 'Conflict tenant', 'status' => 'active']);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/platform/tenants/'.$tenant->id.'/workspace-settings', ['workspace_key' => 'finance', 'enabled' => false, 'expected_version' => 1, 'reason' => 'First change'])->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/platform/tenants/'.$tenant->id.'/workspace-settings', ['workspace_key' => 'finance', 'enabled' => true, 'expected_version' => 1, 'reason' => 'Second change'])->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/platform/tenants/'.$tenant->id.'/workspace-settings', ['workspace_key' => 'finance', 'enabled' => false, 'expected_version' => 1, 'reason' => 'Stale change'])->assertStatus(409);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id.'/entitlements')->assertOk();
        $this->assertFalse(app(\App\Services\TenantEntitlementService::class)->decide($tenant, 'not-registered')['allowed']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
