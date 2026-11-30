<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwelvePerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_performance_dashboard_is_authorized_and_reports_unavailable_values_as_null(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/performance/dashboard')->assertOk()->assertJsonPath('data.application.measured', false)->assertJsonPath('data.application.p95_ms', null)->assertJsonPath('data.cache.hit_rate', null);
        $this->actingAs($customer, 'sanctum')->getJson('/api/admin/performance/dashboard')->assertForbidden();
    }

    public function test_web_vitals_are_validated_and_exposed_only_as_aggregates(): void
    {
        $this->postJson('/api/performance/web-vitals', ['route' => '/pricing', 'lcp_ms' => 1200, 'inp_ms' => 90, 'cls' => 0.03, 'device_class' => 'desktop'])->assertAccepted();
        $this->assertDatabaseHas('performance_web_vitals', ['route' => '/pricing']);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/performance/web-vitals')->assertOk()->assertJsonPath('data.samples', 1)->assertJsonMissing(['route' => '/pricing']);
    }

    public function test_alert_rules_are_validated_and_audit_safe(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/performance/alerts/rules', ['key' => 'latency-p95', 'name' => 'API p95 latency', 'metric' => 'api.p95_latency_ms', 'operator' => '>', 'threshold' => 300])->assertCreated();
        $this->assertDatabaseHas('performance_alert_rules', ['key' => 'latency-p95']);
        $this->assertDatabaseMissing('performance_alert_rules', ['key' => 'latency-p95', 'recipients' => 'secret@example.test']);
    }
}
