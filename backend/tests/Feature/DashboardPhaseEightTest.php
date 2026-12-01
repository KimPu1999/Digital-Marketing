<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\Role;
use App\Models\User;
use App\Models\MarketingCampaign;
use App\Models\CampaignMetric;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseEightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_executive_dashboard_uses_actual_business_and_ai_runtime_records(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'ai-manager')->firstOrFail());
        AiAgent::create(['created_by' => $user->id, 'name' => 'Executive analyst', 'slug' => 'executive-analyst-phase08', 'instructions' => 'Read-only analysis.', 'status' => 'active', 'automation_level' => 'assistive', 'is_active' => true, 'published_version' => 1]);
        $campaign = MarketingCampaign::create(['identifier' => 'CMP-PHASE08', 'name' => 'Executive campaign', 'campaign_type' => 'lead_generation', 'status' => 'active']);
        CampaignMetric::create(['campaign_id' => $campaign->id, 'channel' => 'search', 'metric_date' => today(), 'metric' => 'spend', 'value' => 100, 'currency' => 'USD', 'data_source' => 'manual']);
        CampaignMetric::create(['campaign_id' => $campaign->id, 'channel' => 'search', 'metric_date' => today(), 'metric' => 'attributed_value', 'value' => 500, 'currency' => 'USD', 'data_source' => 'manual']);
        DB::table('ai_usage_records')->insert(['user_id' => $user->id, 'provider' => 'test', 'model' => 'test-model', 'feature' => 'executive', 'request_id' => 'phase08-request', 'input_tokens' => 10, 'output_tokens' => 20, 'estimated_cost' => '0.05000000', 'currency' => 'USD', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/ai/executive?from='.today()->toDateString().'&to='.today()->toDateString())->assertOk()
            ->assertJsonPath('data.business.active_campaigns', 1)
            ->assertJsonPath('data.business.marketing_roas_by_currency.USD', 5)
            ->assertJsonPath('data.ai.published_agents', 1)
            ->assertJsonPath('data.ai.requests', 1)
            ->assertJsonPath('data.ai.estimated_cost_by_currency.USD', '0.05');
    }
}
