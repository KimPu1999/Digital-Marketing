<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthorizationSynchronizer;
use App\Support\PermissionRegistry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthorizationFixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_permission_sync_repairs_phase_permissions_without_removing_custom_assignments(): void
    {
        $customPermission = Permission::create(['name' => 'Custom export', 'slug' => 'custom.export']);
        $customRole = Role::create(['name' => 'Custom role', 'slug' => 'custom-role']);
        $customRole->permissions()->attach($customPermission);

        $result = app(AuthorizationSynchronizer::class)->synchronize();

        $this->assertGreaterThanOrEqual(count(PermissionRegistry::definitions()), $result['permission_count']);
        $this->assertDatabaseHas('permission_role', ['role_id' => $customRole->id, 'permission_id' => $customPermission->id]);
        $this->assertTrue(Role::where('slug', 'super-admin')->firstOrFail()->permissions()->where('slug', 'marketing.read')->exists());
        $this->assertTrue(Role::where('slug', 'super-admin')->firstOrFail()->permissions()->where('slug', 'platform.dashboard.view')->exists());
        $this->assertTrue(Role::where('slug', 'super-admin')->firstOrFail()->permissions()->where('slug', 'platform.tenants.view')->exists());
    }

    public function test_admin_login_requires_verified_active_administrator_and_returns_permissions(): void
    {
        $admin = User::factory()->create(['email' => 'verified-admin@example.test', 'password' => Hash::make('correct-password'), 'email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'correct-password'])->assertOk()->assertJsonFragment(['advertising.approve']);

        $unverified = User::factory()->unverified()->create(['email' => 'unverified-admin@example.test', 'password' => Hash::make('correct-password')]);
        $unverified->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->postJson('/api/auth/login', ['email' => $unverified->email, 'password' => 'correct-password'])->assertForbidden()->assertJsonPath('message', 'Verify your administrator email address before signing in.');
    }

    public function test_permissions_distinguish_authenticated_staff_from_unauthorized_role_management(): void
    {
        $this->getJson('/api/admin/roles')->assertUnauthorized();
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $staff->roles()->attach(Role::where('slug', 'sales-representative')->firstOrFail());
        $this->actingAs($staff, 'sanctum')->getJson('/api/admin/roles')->assertForbidden();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/roles')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/marketing/dashboard')->assertOk();
    }

    public function test_custom_role_management_and_self_privilege_protection_are_enforced(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $permission = Permission::where('slug', 'reports.read')->firstOrFail();

        $role = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/roles', ['name' => 'Report reviewer', 'slug' => 'report-reviewer', 'permission_ids' => [$permission->id]])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/roles/'.$role['id'], ['name' => 'Report approver', 'permission_ids' => [$permission->id]])->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/roles/'.$role['id'].'/history')->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/users/'.$admin->id, ['name' => $admin->name, 'email' => $admin->email, 'role_ids' => [Role::where('slug', 'content-editor')->value('id')]])->assertUnprocessable();
    }

    public function test_assigning_an_administrator_role_converts_a_customer_account(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/users/'.$customer->id, [
                'name' => $customer->name,
                'email' => $customer->email,
                'role_ids' => [Role::where('slug', 'customer')->value('id'), Role::where('slug', 'sales-manager')->value('id')],
            ])
            ->assertOk()
            ->assertJsonPath('data.roles', ['sales-manager']);
    }
}
