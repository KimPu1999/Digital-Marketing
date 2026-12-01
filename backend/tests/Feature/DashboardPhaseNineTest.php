<?php

namespace Tests\Feature;

use App\Models\BiDashboard;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPhaseNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_builder_persists_validated_widgets_and_publishes_a_version(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/admin/analytics/dashboards', ['name' => 'Marketing studio', 'visibility' => 'private', 'category' => 'marketing']);
        $response->assertCreated(); $dashboard = $response->json('data');
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/analytics/dashboards/'.$dashboard['id'].'/widgets', ['widget_type' => 'kpi', 'title' => 'Clients', 'metric_key' => 'active_clients', 'layout' => ['x' => 0, 'y' => 0, 'w' => 3, 'h' => 2]])->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/analytics/dashboards/'.$dashboard['id'].'/widgets', ['widget_type' => 'kpi', 'title' => 'Unsafe', 'metric_key' => 'not_a_metric'])->assertUnprocessable();
        $this->actingAs($user, 'sanctum')->postJson('/api/admin/analytics/dashboards/'.$dashboard['id'].'/publish')->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertDatabaseHas('bi_dashboard_versions', ['dashboard_id' => $dashboard['id'], 'status' => 'published']);
    }

    public function test_dashboard_duplicate_is_private_and_does_not_cross_tenant_ownership(): void
    {
        $owner = User::factory()->create(); $other = User::factory()->create();
        $owner->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); $other->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $dashboard = BiDashboard::create(['name' => 'Private source', 'owner_id' => $owner->id, 'visibility' => 'private', 'status' => 'draft', 'version' => 1]);
        $this->actingAs($other, 'sanctum')->postJson('/api/admin/analytics/dashboards/'.$dashboard->id.'/duplicate')->assertNotFound();
        $copy = $this->actingAs($owner, 'sanctum')->postJson('/api/admin/analytics/dashboards/'.$dashboard->id.'/duplicate')->assertCreated()->json('data');
        $this->assertSame('private', $copy['visibility']); $this->assertSame($owner->id, $copy['owner_id']);
    }
}
