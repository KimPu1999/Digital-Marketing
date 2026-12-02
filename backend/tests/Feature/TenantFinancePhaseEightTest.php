<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantFinancePhaseEightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_platform_operational_finance_center_exposes_metadata_without_financial_amounts(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-FINANCE-08', 'full_name' => 'Finance tenant', 'status' => 'active']);
        $workspace = DB::table('workspace_definitions')->where('key', 'finance')->value('id');
        DB::table('tenant_workspace_settings')->insert(['client_id' => $tenant->id, 'workspace_definition_id' => $workspace, 'enabled' => true, 'provisioning_status' => 'ready', 'configuration_version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/finance/control-center')->assertOk();
        $response->assertJsonPath('data.tenant_counts.finance_entitled', 1)
            ->assertJsonPath('data.tenant_counts.finance_enabled', 1)
            ->assertJsonPath('data.boundary', 'Platform operational metadata only. Confidential tenant financial amounts and documents are excluded.')
            ->assertJsonMissingPath('data.kpis.invoiced_revenue');
    }

    public function test_tenant_finance_readiness_is_tenant_owned_and_does_not_leak_other_tenant_configuration(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-FINANCE-A', 'full_name' => 'Tenant A', 'status' => 'active']);
        $other = Client::create(['identifier' => 'TEN-FINANCE-B', 'full_name' => 'Tenant B', 'status' => 'active']);
        DB::table('finance_legal_entities')->insert(['reference' => 'LE-B', 'client_id' => $other->id, 'registered_name' => 'Other Entity', 'functional_currency' => 'USD', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id.'/finance')
            ->assertOk()
            ->assertJsonPath('data.tenant_id', $tenant->id)
            ->assertJsonPath('data.legal_entities.total', 0)
            ->assertJsonPath('data.state', 'configuration_incomplete')
            ->assertJsonMissing(['registered_name' => 'Other Entity']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
