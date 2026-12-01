<?php
namespace Tests\Feature;

use App\Models\Client;
use App\Models\MarketingCampaign;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyFourAdvertisingTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_provider_account_and_sync_states_are_truthful(): void
    {
        $admin = $this->admin();
        $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/advertising/providers')->assertOk()->json('data.0');
        $this->assertSame('configuration_required', $provider['status']);
        $account = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/accounts', ['provider_definition_id' => $provider['id'], 'name' => 'Planning account', 'external_account_id' => 'acct-planning', 'currency' => 'USD'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/accounts/'.$account['id'].'/verify')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/accounts/'.$account['id'].'/sync')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
        $this->assertDatabaseHas('advertising_accounts', ['id' => $account['id'], 'status' => 'configuration_required']);
    }

    public function test_draft_reuses_campaign_approval_and_publication_does_not_fake_success(): void
    {
        $admin = $this->admin();
        $client = Client::create(['identifier' => 'CLI-AD24', 'full_name' => 'Advertising client', 'status' => 'active']);
        $campaign = MarketingCampaign::create(['identifier' => 'AD24-CAMP', 'name' => 'Paid media plan', 'client_id' => $client->id, 'campaign_type' => 'paid_advertising', 'status' => 'draft', 'budget' => 500, 'currency' => 'USD', 'created_by' => $admin->id]);
        $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/advertising/providers')->json('data.0');
        $account = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/accounts', ['provider_definition_id' => $provider['id'], 'name' => 'Account', 'currency' => 'USD'])->json('data');
        $draft = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/campaign-drafts', ['campaign_id' => $campaign->id, 'advertising_account_id' => $account['id'], 'idempotency_key' => 'draft-ad24'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/campaign-drafts/'.$draft['id'].'/submit')->assertCreated();
        $this->assertDatabaseHas('campaign_approvals', ['campaign_id' => $campaign->id, 'approval_type' => 'activation', 'status' => 'pending']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/campaign-drafts/'.$draft['id'].'/publish')->assertStatus(422)->assertJsonPath('status', 'approval_required');
    }

    public function test_budget_reservation_is_idempotent_and_bounded_by_campaign_budget(): void
    {
        $admin = $this->admin(); $campaign = MarketingCampaign::create(['identifier' => 'AD24-BUDGET', 'name' => 'Budget plan', 'campaign_type' => 'paid_advertising', 'status' => 'draft', 'budget' => 100, 'currency' => 'USD', 'created_by' => $admin->id]);
        $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/advertising/providers')->json('data.0');
        $account = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/accounts', ['provider_definition_id' => $provider['id'], 'name' => 'Account', 'currency' => 'USD'])->json('data');
        $payload = ['advertising_account_id' => $account['id'], 'campaign_id' => $campaign->id, 'amount' => 60, 'currency' => 'USD', 'idempotency_key' => 'reserve-ad24'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/budgets/reserve', $payload)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/budgets/reserve', $payload)->assertCreated();
        $this->assertDatabaseCount('advertising_budget_reservations', 1);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/advertising/budgets/reserve', array_merge($payload, ['amount' => 50, 'idempotency_key' => 'reserve-ad24-over']))->assertStatus(422);
    }
}
