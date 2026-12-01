<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThirtyUnifiedOperatingSystemTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_unified_dashboard_reports_real_counts_and_module_states(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/unified/dashboard')->assertOk()->assertJsonPath('data.modules.total', 14)->assertJsonPath('data.operational.users', 1)->assertJsonPath('data.financial.authoritative_orders', 0);
        $modules = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/unified/modules')->assertOk()->json('data');
        $this->assertCount(14, $modules);
        $this->assertSame('configuration_required', collect($modules)->firstWhere('id', 'ai')['status']);
    }

    public function test_unified_search_is_local_and_authorized(): void
    {
        $admin = $this->admin();
        Project::create(['identifier' => 'PRJ-UNIFIED-1', 'name' => 'Unified SEO launch', 'status' => 'planning', 'owner_id' => $admin->id, 'project_manager_id' => $admin->id, 'created_by' => $admin->id, 'updated_by' => $admin->id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/unified/search?q=SEO')->assertOk()->assertJsonFragment(['title' => 'SEO intelligence']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/unified/search?q=x')->assertOk()->assertJsonCount(0, 'data');
    }
}
