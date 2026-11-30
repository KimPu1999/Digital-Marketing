<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MarketingCampaign;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSevenMarketingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function manager(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'marketing-manager')->firstOrFail());

        return $user;
    }

    public function test_campaign_kpis_are_persisted_and_aggregated_without_fabricated_values(): void
    {
        $manager = $this->manager();
        $client = Client::create(['identifier' => 'CLI-MKT01', 'full_name' => 'Marketing client', 'status' => 'active']);
        $campaign = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns', ['name' => 'Search launch', 'client_id' => $client->id, 'campaign_type' => 'google_search_advertising', 'channels' => ['paid_search'], 'budget' => 1000, 'currency' => 'USD'])->assertCreated()->json('data');

        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns/'.$campaign['id'].'/objectives', ['metric' => 'conversions', 'target_value' => 50])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns/'.$campaign['id'].'/metrics', ['channel' => 'paid_search', 'metric_date' => today()->toDateString(), 'metric' => 'impressions', 'value' => 10000])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns/'.$campaign['id'].'/metrics', ['channel' => 'paid_search', 'metric_date' => today()->toDateString(), 'metric' => 'clicks', 'value' => 500])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns/'.$campaign['id'].'/metrics', ['channel' => 'paid_search', 'metric_date' => today()->toDateString(), 'metric' => 'spend', 'value' => 250])->assertCreated();

        $this->actingAs($manager, 'sanctum')->getJson('/api/admin/marketing/dashboard')->assertOk()->assertJsonPath('data.metrics.ctr', 5)->assertJsonPath('data.metrics.cpc', 0.5)->assertJsonPath('data.metrics.conversions', null);
        $this->assertDatabaseHas('campaign_objectives', ['campaign_id' => $campaign['id'], 'metric' => 'conversions']);
    }

    public function test_activation_requires_approval_and_approved_activation_changes_status(): void
    {
        $manager = $this->manager();
        $campaign = MarketingCampaign::create(['identifier' => 'MKT-APPROVAL1', 'name' => 'Approval campaign', 'campaign_type' => 'content_marketing', 'status' => 'draft', 'campaign_manager_id' => $manager->id, 'created_by' => $manager->id, 'currency' => 'USD']);
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/marketing/campaigns/'.$campaign->id, ['status' => 'active'])->assertStatus(422);
        $approval = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/campaigns/'.$campaign->id.'/approvals', ['approval_type' => 'activation'])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/approvals/'.$approval['id'].'/decision', ['status' => 'approved'])->assertOk();
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/marketing/campaigns/'.$campaign->id, ['status' => 'active'])->assertOk();
        $this->assertDatabaseHas('marketing_campaigns', ['id' => $campaign->id, 'status' => 'active']);
    }

    public function test_seo_keyword_records_are_manual_and_private_audit_targets_are_rejected(): void
    {
        $manager = $this->manager();
        $seo = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/seo/projects', ['name' => 'Client SEO', 'domain' => 'client.example'])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/seo/keywords', ['seo_project_id' => $seo['id'], 'keyword' => 'digital marketing agency', 'search_volume' => 100, 'data_provider' => 'manual'])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/seo/audits', ['seo_project_id' => $seo['id'], 'target_url' => 'http://127.0.0.1/admin'])->assertStatus(422);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/seo/audits', ['seo_project_id' => $seo['id'], 'target_url' => 'https://client.example'])->assertStatus(202)->assertJsonPath('data.status', 'awaiting_authorization');
    }

    public function test_email_unsubscribe_creates_suppression_and_blocks_resubscribe(): void
    {
        $manager = $this->manager();
        $subscriber = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/email/subscribers', ['email' => 'person@example.test', 'name' => 'Person', 'consent_status' => 'subscribed'])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/email/subscribers/'.$subscriber['id'].'/unsubscribe')->assertOk();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/email/subscribers', ['email' => 'person@example.test', 'consent_status' => 'subscribed'])->assertStatus(422);
        $this->assertDatabaseHas('email_suppressions', ['email' => 'person@example.test', 'reason' => 'unsubscribe']);
    }

    public function test_conversion_events_are_idempotent_and_utm_links_are_trackable(): void
    {
        $manager = $this->manager();
        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/conversions', ['event_name' => 'lead', 'source' => 'website', 'external_event_id' => 'evt-1', 'occurred_at' => now()->toIso8601String()])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/conversions', ['event_name' => 'lead', 'source' => 'website', 'external_event_id' => 'evt-1', 'occurred_at' => now()->toIso8601String()])->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('data.id', $first['id']);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/utm-links', ['name' => 'Spring link', 'destination_url' => 'https://example.test/landing', 'source' => 'newsletter', 'medium' => 'email', 'campaign' => 'spring'])->assertCreated()->assertJsonPath('data.medium', 'email')->assertJsonStructure(['tracked_url']);
    }

    public function test_integrations_start_connection_required_and_automation_execution_is_idempotent(): void
    {
        $manager = $this->manager();
        $integration = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/integrations', ['provider' => 'google_analytics', 'display_name' => 'GA4 property'])->assertCreated()->json('data');
        $this->assertSame('connection_required', $integration['status']);
        $workflow = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/automations', ['name' => 'Lead follow-up', 'trigger' => ['event' => 'conversion'], 'steps' => [['type' => 'create_task']]])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/automations/'.$workflow['id'].'/execute', ['idempotency_key' => 'run-1'])->assertStatus(202);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/marketing/automations/'.$workflow['id'].'/execute', ['idempotency_key' => 'run-1'])->assertOk()->assertJsonPath('duplicate', true);
        $this->assertDatabaseHas('marketing_integrations', ['id' => $integration['id'], 'status' => 'connection_required']);
    }
}
