<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseNineClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_customer_portal_scopes_projects_and_invoices_to_verified_client_membership(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $owned = Client::create(['identifier' => 'CLI-OWN01', 'full_name' => 'Owned client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-OTHER', 'full_name' => 'Other client', 'status' => 'active']);
        Project::create(['identifier' => 'PRJ-OWN01', 'name' => 'Owned project', 'client_id' => $owned->id, 'status' => 'active']);
        $otherProject = Project::create(['identifier' => 'PRJ-OTHER', 'name' => 'Other project', 'client_id' => $other->id, 'status' => 'active']);
        FinanceInvoice::create(['number' => 'INV-OWN01', 'client_id' => $owned->id, 'currency' => 'USD', 'total' => 100, 'status' => 'issued']);
        FinanceInvoice::create(['number' => 'INV-OTHER', 'client_id' => $other->id, 'currency' => 'USD', 'total' => 100, 'status' => 'issued']);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/projects')->assertOk()->assertJsonFragment(['name' => 'Owned project'])->assertJsonMissing(['name' => 'Other project']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/invoices')->assertOk()->assertJsonFragment(['number' => 'INV-OWN01'])->assertJsonMissing(['number' => 'INV-OTHER']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/projects/'.$otherProject->id)->assertNotFound();
    }

    public function test_unlinked_customer_gets_empty_onboarding_state_without_global_records(): void
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/dashboard')->assertOk()->assertJsonPath('data.membership.has_membership', false)->assertJsonPath('data.counts.projects', 0)->assertJsonPath('data.counts.campaigns', 0);
    }
}
