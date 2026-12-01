<?php

namespace Tests\Feature;

use App\Models\CampaignMetric;
use App\Models\ConversionEvent;
use App\Models\MarketingCampaign;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseSixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_marketing_intelligence_separates_first_party_and_provider_metrics(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'marketing-manager')->firstOrFail());
        $campaign = MarketingCampaign::create(['identifier' => 'CMP-PHASE06', 'name' => 'Intelligence campaign', 'campaign_type' => 'lead_generation', 'status' => 'active', 'currency' => 'USD']);
        foreach ([['metric' => 'impressions', 'value' => 1000], ['metric' => 'clicks', 'value' => 100], ['metric' => 'spend', 'value' => 50], ['metric' => 'conversions', 'value' => 5], ['metric' => 'attributed_value', 'value' => 250]] as $row) CampaignMetric::create($row + ['campaign_id' => $campaign->id, 'channel' => 'search', 'metric_date' => today(), 'currency' => 'USD', 'data_source' => 'manual']);
        $source = DB::table('analytics_sources')->insertGetId(['key' => 'phase06-source', 'name' => 'Phase 06 source', 'source_type' => 'first_party', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('analytics_sessions')->insert(['analytics_source_id' => $source, 'session_id' => 'phase06-session', 'visitor_id' => 'phase06-visitor', 'started_at' => now(), 'event_count' => 1, 'created_at' => now(), 'updated_at' => now()]);
        ConversionEvent::create(['campaign_id' => $campaign->id, 'event_name' => 'qualified_lead', 'source' => 'website', 'external_event_id' => 'phase06-conversion', 'occurred_at' => now()]);
        $this->assertDatabaseCount('campaign_metrics', 5);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/marketing-intelligence/overview?from='.today()->toDateString().'&to='.today()->toDateString())->assertOk()
            ->assertJsonPath('data.metrics.impressions', 1000)
            ->assertJsonPath('data.metrics.clicks', 100)
            ->assertJsonPath('data.metrics.ad_spend', 50)
            ->assertJsonPath('data.metrics.first_party_conversions', 1)
            ->assertJsonPath('data.metrics.provider_attributed_conversions', 5)
            ->assertJsonPath('data.metrics.ctr', 10)
            ->assertJsonPath('data.metrics.cpc', 0.5)
            ->assertJsonPath('data.metrics.roas', 5);
    }
}
