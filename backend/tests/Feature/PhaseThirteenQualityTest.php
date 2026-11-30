<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseThirteenQualityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_qa_dashboard_is_authorized_and_reports_evidence_without_fabricating_results(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'qa-manager')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/qa/dashboard')
            ->assertOk()
            ->assertJsonPath('data.status', 'conditional')
            ->assertJsonPath('data.test_runs.status', 'not_recorded')
            ->assertJsonPath('data.coverage.status', 'not_recorded')
            ->assertJsonPath('data.release_readiness.manual_review_required.0.status', 'not_recorded');

        $this->actingAs($customer, 'sanctum')->getJson('/api/admin/qa/dashboard')->assertForbidden();
    }

    public function test_critical_schema_and_permission_registry_are_present_after_fresh_migration(): void
    {
        foreach (config('qa.critical_tables') as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing critical table: {$table}");
        }

        $registered = array_keys(PermissionRegistry::definitions());
        $this->assertSame([], array_diff($registered, Permission::whereIn('slug', $registered)->pluck('slug')->all()));
        $this->assertDatabaseHas('roles', ['slug' => 'qa-manager']);
        $this->assertDatabaseHas('permissions', ['slug' => 'qa.dashboard.view']);
    }

    public function test_client_portal_rejects_direct_access_to_another_clients_project(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $owned = Client::create(['identifier' => 'CLI-QA-A', 'full_name' => 'Client A', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-QA-B', 'full_name' => 'Client B', 'status' => 'active']);
        $otherProject = Project::create(['identifier' => 'PRJ-QA-B', 'name' => 'Private project B', 'client_id' => $other->id, 'status' => 'active']);
        Project::create(['identifier' => 'PRJ-QA-A', 'name' => 'Owned project A', 'client_id' => $owned->id, 'status' => 'active']);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/client/projects/'.$otherProject->id)
            ->assertNotFound();
    }

    public function test_public_health_and_authentication_route_contracts_are_registered(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok')->assertHeader('X-Request-Id');

        $routes = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => [
            'uri' => $route->uri(),
            'methods' => $route->methods(),
            'middleware' => $route->middleware(),
        ]);
        $this->assertTrue($routes->contains(fn (array $route) => $route['uri'] === 'api/auth/login' && in_array('POST', $route['methods'], true)));
        $this->assertTrue($routes->contains(fn (array $route) => $route['uri'] === 'api/admin/qa/dashboard' && in_array('GET', $route['methods'], true) && in_array('permission:qa.dashboard.view', $route['middleware'], true)));
        $this->assertTrue($routes->contains(fn (array $route) => $route['uri'] === 'api/account/security' && in_array('security.session', $route['middleware'], true)));
    }
}
