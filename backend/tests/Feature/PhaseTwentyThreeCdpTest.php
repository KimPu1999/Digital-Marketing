<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyThreeCdpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $user;
    }

    public function test_identity_resolution_is_deterministic_and_event_ingestion_is_idempotent(): void
    {
        $admin = $this->admin();
        $source = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/sources', ['name' => 'Website events', 'source_type' => 'website', 'allowed_event_types' => ['signup.completed']])->assertCreated();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/cdp/sources/'.$source->json('data.id'), ['status' => 'active'])->assertOk();
        $event = ['cdp_data_source_id' => $source->json('data.id'), 'source' => 'website', 'event_id' => 'evt-001', 'event_name' => 'signup.completed', 'email' => 'Person@Example.com', 'full_name' => 'Person Example', 'consent_status' => 'accepted', 'properties' => ['plan' => 'starter']];
        $first = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/events', $event)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/events', $event)->assertOk();
        $this->assertDatabaseCount('customer_profiles', 1);
        $this->assertDatabaseCount('customer_events', 1);
        $this->assertDatabaseHas('customer_identifiers', ['identifier_type' => 'email', 'normalized_value' => 'person@example.com']);
    }

    public function test_consent_is_required_before_an_omnichannel_draft_is_created(): void
    {
        $admin = $this->admin();
        $source = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/sources', ['name' => 'CRM import', 'source_type' => 'crm'])->assertCreated();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/cdp/sources/'.$source->json('data.id'), ['status' => 'active'])->assertOk();
        $event = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/events', ['cdp_data_source_id' => $source->json('data.id'), 'source' => 'crm', 'event_id' => 'evt-002', 'event_name' => 'profile.created', 'email' => 'subscriber@example.com', 'consent_status' => 'unknown'])->assertCreated();
        $profileId = $event->json('data.customer_profile_id');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/profiles/'.$profileId.'/messages', ['channel' => 'email', 'content' => 'Hello', 'idempotency_key' => 'msg-001'])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/profiles/'.$profileId.'/consent', ['channel' => 'email', 'status' => 'granted'])->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/profiles/'.$profileId.'/messages', ['channel' => 'email', 'content' => 'Hello', 'idempotency_key' => 'msg-001'])->assertCreated()->assertJsonPath('data.status', 'draft');
        $this->assertDatabaseCount('omnichannel_messages', 1);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/profiles/'.$profileId.'/consent', ['channel' => 'email', 'status' => 'withdrawn'])->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/cdp/profiles/'.$profileId.'/messages', ['channel' => 'email', 'content' => 'Second', 'idempotency_key' => 'msg-002'])->assertStatus(422);
    }
}
