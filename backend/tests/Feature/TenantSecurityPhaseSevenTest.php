<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\SecuritySession;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantSecurityPhaseSevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_suspension_preview_is_authorized_and_suspension_revokes_member_sessions_without_deleting_records(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-SECURITY', 'full_name' => 'Security tenant', 'status' => 'active']);
        $member = User::factory()->create();
        DB::table('client_memberships')->insert(['client_id' => $tenant->id, 'user_id' => $member->id, 'role' => 'owner', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $session = SecuritySession::create(['user_id' => $member->id, 'session_hash' => hash('sha256', 'phase-seven'), 'ip_address' => '192.0.2.1', 'last_activity' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants/'.$tenant->id.'/lifecycle-impact')->assertOk()->assertJsonPath('data.active_members', 1)->assertJsonPath('data.active_sessions', 1);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/suspend', ['reason' => 'Security review', 'reason_category' => 'security_incident', 'expected_version' => 1])->assertOk()->assertJsonPath('data.status', 'suspended')->assertJsonPath('impact.preservation.business_records', 'preserved');
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertDatabaseHas('tenant_lifecycle_events', ['client_id' => $tenant->id, 'to_status' => 'suspended', 'reason_category' => 'security_incident']);
        $this->assertDatabaseHas('clients', ['id' => $tenant->id, 'status' => 'suspended']);
    }

    public function test_stale_lifecycle_version_is_rejected(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-VERSION', 'full_name' => 'Version tenant', 'status' => 'active']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/suspend', ['reason' => 'First decision', 'expected_version' => 1])->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/platform/tenants/'.$tenant->id.'/restore', ['reason' => 'Restore decision', 'expected_version' => 1])->assertStatus(409);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
