<?php

namespace Tests\Feature;

use App\Models\AnalyticsSource;
use App\Models\AttributionModel;
use App\Models\ConversionEvent;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseEighteenAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_first_party_events_are_consent_aware_and_deduplicated(): void
    {
        $source = AnalyticsSource::create(['key' => 'website-test', 'name' => 'Test site', 'source_type' => 'website', 'public_tracking_id' => 'trk_test', 'status' => 'active']);
        $payload = ['tracking_id' => 'trk_test', 'event_id' => 'event-1', 'event_name' => 'page_view', 'visitor_id' => 'visitor-1', 'session_id' => 'session-1', 'page_url' => 'https://example.test/home', 'consent_status' => 'accepted', 'utm' => ['source' => 'newsletter', 'medium' => 'email', 'campaign' => 'spring']];
        $this->postJson('/api/analytics/events', $payload)->assertCreated();
        $this->postJson('/api/analytics/events', $payload)->assertCreated();
        $this->assertDatabaseCount('analytics_events', 1);
        $this->postJson('/api/analytics/events', array_merge($payload, ['event_id' => 'event-2', 'consent_status' => 'declined']))->assertStatus(422);
    }

    public function test_linear_attribution_conserves_conversion_credit(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $conversion = ConversionEvent::create(['event_name' => 'purchase', 'source' => 'website', 'external_event_id' => 'purchase-1', 'occurred_at' => now(), 'value' => 100, 'currency' => 'USD', 'attribution' => ['touchpoints' => [['channel' => 'email', 'campaign' => 'spring', 'occurred_at' => now()->subDays(2)->toIso8601String()], ['channel' => 'paid_search', 'campaign' => 'brand', 'occurred_at' => now()->subDay()->toIso8601String()]]]]);
        $model = AttributionModel::create(['name' => 'Linear', 'model_type' => 'linear', 'configuration' => [], 'created_by' => $admin->id]);
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/analytics/attribution/calculate', ['conversion_event_id' => $conversion->id, 'attribution_model_id' => $model->id])->assertOk();
        $this->assertEquals(100.0, (float) $response->json('data.allocated_credit'));
        $this->assertEquals(100.0, (float) $response->json('data.results.0.credit') + (float) $response->json('data.results.1.credit'));
    }
}
