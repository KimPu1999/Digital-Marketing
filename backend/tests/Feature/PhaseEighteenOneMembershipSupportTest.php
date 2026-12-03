<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseEighteenOneMembershipSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_support_response_reports_pending_membership_without_granting_ticket_creation(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PENDING01', 'full_name' => 'Pending client', 'status' => 'active']);
        DB::table('client_memberships')->insert(['client_id' => $client->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets')
            ->assertOk()
            ->assertJsonPath('membership.status', 'pending')
            ->assertJsonPath('membership.has_membership', false)
            ->assertJsonPath('capabilities.can_create_tickets', false)
            ->assertJsonPath('stats.total', 0);
        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['subject' => 'Blocked', 'description' => 'Pending membership'])
            ->assertForbidden();
    }

    public function test_active_membership_is_reported_as_ticket_eligible_even_with_empty_history(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-ACTIVE01', 'full_name' => 'Active client', 'status' => 'active']);
        DB::table('client_memberships')->insert(['client_id' => $client->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'active', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets')
            ->assertOk()
            ->assertJsonPath('membership.status', 'active')
            ->assertJsonPath('membership.has_membership', true)
            ->assertJsonPath('capabilities.can_create_tickets', true)
            ->assertJsonPath('data.total', 0);
    }

    public function test_membership_diagnostic_returns_authoritative_reason_and_authorized_organizations(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-DIAG01', 'full_name' => 'Diagnostic client', 'status' => 'active']);
        DB::table('client_memberships')->insert(['client_id' => $client->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/membership')
            ->assertOk()
            ->assertJsonPath('account.id', $customer->id)
            ->assertJsonPath('membership.eligibility_reason_code', 'MEMBERSHIP_PENDING')
            ->assertJsonPath('capabilities.can_create_tickets', false)
            ->assertJsonPath('organizations', []);
    }

    public function test_authorized_admin_activation_records_lifecycle_metadata_and_history(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-ACTIVATE01', 'full_name' => 'Activation client', 'status' => 'active']);
        $membershipId = DB::table('client_memberships')->insertGetId(['client_id' => $client->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/crm/clients/'.$client->id.'/memberships/'.$customer->id, ['status' => 'active', 'role' => 'viewer'])->assertOk();
        $this->assertDatabaseHas('client_memberships', ['id' => $membershipId, 'status' => 'active', 'activated_by' => $admin->id]);
        $this->assertDatabaseHas('client_membership_status_histories', ['client_membership_id' => $membershipId, 'from_status' => 'pending', 'to_status' => 'active', 'actor_id' => $admin->id]);
    }
}
