<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_platform_admin_can_create_list_view_and_filter_tenants_without_leaking_legal_entities(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants', ['full_name' => 'Northstar tenant', 'email' => 'tenant@example.test', 'type' => 'business', 'country' => 'MM', 'company_name' => 'Northstar Co'])->assertCreated()->assertJsonPath('data.status', 'prospect');
        $tenant = Client::where('email', 'tenant@example.test')->firstOrFail();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants?search=Northstar')->assertOk()->assertJsonPath('data.data.0.identifier', $tenant->identifier);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id)->assertOk()->assertJsonPath('data.legal_entities.status', 'unavailable')->assertJsonPath('data.legal_entities.items', []);
    }

    public function test_lifecycle_requires_reason_and_records_a_tenant_scoped_event(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-LIFECYCLE', 'full_name' => 'Lifecycle tenant', 'status' => 'prospect']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/activate')->assertUnprocessable();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/activate', ['reason' => 'Onboarding checks completed'])->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertDatabaseHas('security_events', ['event_type' => 'platform.tenant.activated']);
        $metadata = json_decode((string) DB::table('security_events')->where('event_type', 'platform.tenant.activated')->value('metadata'), true);
        $this->assertSame($tenant->id, $metadata['tenant_id']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id.'/activity')->assertOk()->assertJsonPath('data.data.0.event_type', 'platform.tenant.activated');
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/admin/platform/tenants/'.$tenant->id)->assertMethodNotAllowed();
    }

    public function test_tenant_detail_returns_membership_kpis_without_inventing_unscoped_organization_data(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-KPIS', 'full_name' => 'KPI tenant', 'status' => 'active']);
        $active = User::factory()->create();
        $pending = User::factory()->create();
        DB::table('client_memberships')->insert([
            ['client_id' => $tenant->id, 'user_id' => $active->id, 'role' => 'owner', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['client_id' => $tenant->id, 'user_id' => $pending->id, 'role' => 'viewer', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id)
            ->assertOk()
            ->assertJsonPath('data.overview.membership_status.total', 2)
            ->assertJsonPath('data.overview.membership_status.active', 1)
            ->assertJsonPath('data.overview.membership_status.pending', 1)
            ->assertJsonPath('data.overview.resources.users.status', 'available')
            ->assertJsonPath('data.overview.resources.branches.status', 'not_configured')
            ->assertJsonPath('data.overview.resources.roles.status', 'platform_only')
            ->assertJsonPath('data.overview.capacity.limit', null)
            ->assertJsonPath('data.legal_entities.items', [])
            ->assertJsonPath('data.workspace_access.items', []);
    }

    public function test_non_platform_operator_cannot_read_or_change_tenant_records(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::where('slug', 'sales-manager')->firstOrFail());
        $tenant = Client::create(['identifier' => 'TEN-PRIVATE', 'full_name' => 'Private tenant']);
        $this->actingAs($user, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id)->assertForbidden();
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/activate', ['reason' => 'test'])->assertForbidden();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
