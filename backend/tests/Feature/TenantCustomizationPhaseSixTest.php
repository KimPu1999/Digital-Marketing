<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantCustomizationPhaseSixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_domain_workflow_separates_ownership_from_activation_and_retains_lifecycle_evidence(): void
    {
        $admin = $this->admin();
        $tenant = Client::create(['identifier' => 'TEN-DOMAIN', 'full_name' => 'Domain tenant', 'status' => 'active']);
        $created = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $tenant->id, 'domain' => 'Portal.Customer.Example.com'])->assertCreated();
        $this->assertSame('portal.customer.example.com', $created->json('data.domain.domain'));
        $this->assertSame('pending', $created->json('data.domain.routing_status'));
        $token = $created->json('data.verification_token');
        $domainId = $created->json('data.domain.id');

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains/'.$domainId.'/verify', ['verification_token' => $token])->assertOk()->assertJsonPath('data.ownership_status', 'verified')->assertJsonPath('data.status', 'verified');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains/'.$domainId.'/disconnect', ['reason' => 'Test lifecycle'])->assertOk()->assertJsonPath('data.status', 'disconnected');
        $this->assertDatabaseHas('domain_lifecycle_events', ['event_type' => 'domain.ownership_verified']);
        $this->assertDatabaseHas('domain_lifecycle_events', ['event_type' => 'domain.disconnected']);
    }

    public function test_unsafe_or_duplicate_hostnames_are_rejected(): void
    {
        $admin = $this->admin();
        $first = Client::create(['identifier' => 'TEN-FIRST', 'full_name' => 'First tenant', 'status' => 'active']);
        $second = Client::create(['identifier' => 'TEN-SECOND', 'full_name' => 'Second tenant', 'status' => 'active']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $first->id, 'domain' => 'https://example.com/path'])->assertUnprocessable();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $first->id, 'domain' => 'admin.example.com'])->assertUnprocessable();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $first->id, 'domain' => 'shared.example.com'])->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $second->id, 'domain' => 'shared.example.com'])->assertUnprocessable();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
