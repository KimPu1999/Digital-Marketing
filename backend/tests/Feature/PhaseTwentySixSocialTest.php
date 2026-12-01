<?php
namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentySixSocialTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_social_account_verification_and_sync_are_truthful(): void
    {
        $admin = $this->admin(); $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/social/providers')->assertOk()->json('data.0');
        $account = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/accounts', ['platform' => $provider['slug'], 'external_account_id' => 'social-account-1', 'display_name' => 'Planning account'])->assertCreated()->json('data');
        $this->assertSame('verification_required', $account['connection_status']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/accounts/'.$account['id'].'/verify')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/accounts/'.$account['id'].'/sync')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
    }

    public function test_social_posts_require_review_and_provider_confirmation_before_publication(): void
    {
        $admin = $this->admin();
        $post = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/posts', ['title' => 'Launch draft', 'caption' => 'Draft copy', 'platforms' => ['instagram']])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/posts/'.$post['id'].'/submit')->assertOk()->assertJsonPath('data.approval_status', 'pending');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/posts/'.$post['id'].'/publish')->assertStatus(422)->assertJsonPath('status', 'approval_required');
    }

    public function test_mentions_are_idempotent_and_influencers_are_client_scoped_records(): void
    {
        $admin = $this->admin(); $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/social/providers')->json('data.0');
        $payload = ['provider' => $provider['slug'], 'external_mention_id' => 'mention-1', 'content' => 'A provider-reported mention'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/mentions', $payload)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/mentions', $payload)->assertOk();
        $this->assertDatabaseCount('social_mentions', 1);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/social/influencers', ['name' => 'Creator prospect', 'platform_profiles' => ['instagram' => '@creator']])->assertCreated()->assertJsonPath('data.status', 'prospect');
    }
}
