<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPhaseTenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_unified_administration_reports_actual_counts_and_typed_platform_settings(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/system/administration')->assertOk()->assertJsonPath('data.environment', app()->environment())->assertJsonStructure(['data' => ['counts', 'modules', 'operations', 'boundaries']]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/system/administration/settings')->assertOk()->assertJsonPath('data.0.key', 'application_name');
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/system/administration/settings/default_currency', ['value' => 'MMK'])->assertOk()->assertJsonPath('data.value', 'MMK');
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/system/administration/settings/default_currency', ['value' => 'US'])->assertUnprocessable();
        $this->assertDatabaseHas('scoped_admin_settings', ['scope_type' => 'platform', 'scope_id' => 0, 'key' => 'default_currency', 'version' => 1]);
    }
}
