<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPortalProjectVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_agency_can_publish_and_revoke_a_project_without_cross_client_access(): void
    {
        $agency = $this->user('super-admin');
        $clientUser = $this->user('customer');
        $otherUser = $this->user('customer');
        $client = Client::create(['identifier' => 'CLI-VIS-A', 'full_name' => 'Client A', 'user_id' => $clientUser->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-VIS-B', 'full_name' => 'Client B', 'user_id' => $otherUser->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $published = Project::create(['identifier' => 'PRJ-VIS-A', 'name' => 'Published project', 'client_id' => $client->id, 'status' => 'active', 'client_visible' => false]);
        Project::create(['identifier' => 'PRJ-VIS-INTERNAL', 'name' => 'Internal project', 'client_id' => $client->id, 'status' => 'active', 'client_visible' => false]);
        $otherProject = Project::create(['identifier' => 'PRJ-VIS-B', 'name' => 'Other client project', 'client_id' => $other->id, 'status' => 'active', 'client_visible' => true]);
        ProjectDocument::create(['project_id' => $published->id, 'name' => 'internal.pdf', 'path' => 'private/internal.pdf', 'mime_type' => 'application/pdf', 'size' => 10, 'visibility' => 'internal']);
        ProjectDocument::create(['project_id' => $published->id, 'name' => 'shared.pdf', 'path' => 'private/shared.pdf', 'mime_type' => 'application/pdf', 'size' => 10, 'visibility' => 'customer']);

        $this->actingAs($clientUser, 'sanctum')->getJson('/api/client/projects')->assertOk()->assertJsonMissing(['name' => 'Published project']);
        $this->actingAs($agency, 'sanctum')->postJson('/api/admin/projects/'.$published->id.'/client-visibility', ['visible' => true, 'reason' => 'Approved client release'])->assertOk()->assertJsonPath('data.client_visible', true);
        $this->actingAs($clientUser, 'sanctum')->getJson('/api/client/projects')->assertOk()->assertJsonFragment(['name' => 'Published project'])->assertJsonMissing(['name' => 'Internal project']);
        $this->actingAs($clientUser, 'sanctum')->getJson('/api/client/projects/'.$otherProject->id)->assertNotFound();
        $this->actingAs($clientUser, 'sanctum')->getJson('/api/client/projects/'.$published->id)->assertOk()->assertJsonFragment(['name' => 'shared.pdf'])->assertJsonMissing(['name' => 'internal.pdf']);
        $this->actingAs($agency, 'sanctum')->postJson('/api/admin/projects/'.$published->id.'/client-visibility', ['visible' => false, 'reason' => 'Release withdrawn'])->assertOk();
        $this->actingAs($clientUser, 'sanctum')->getJson('/api/client/projects/'.$published->id)->assertNotFound();
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::where('slug', $role)->firstOrFail());
        return $user;
    }
}
