<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseElevenSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_login_history_and_security_event_are_written_without_exposing_credentials(): void
    {
        $admin = User::factory()->create(['email' => 'security-admin@example.test', 'password' => Hash::make('correct-password'), 'email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'wrong-password'])->assertUnprocessable();
        $this->assertDatabaseHas('security_login_histories', ['email' => $admin->email, 'outcome' => 'failure']);

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'correct-password'])->assertOk()->assertJsonMissing(['password' => 'correct-password']);
        $this->assertDatabaseHas('security_login_histories', ['user_id' => $admin->id, 'outcome' => 'success']);
        $this->assertTrue(SecurityEvent::where('event_type', 'login.success')->where('user_id', $admin->id)->exists());
    }

    public function test_security_dashboard_is_real_and_customer_cannot_access_it(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/security/dashboard')->assertOk()->assertJsonPath('data.metrics.users', 2)->assertJsonPath('data.score', null);
        $this->actingAs($customer, 'sanctum')->getJson('/api/admin/security/dashboard')->assertForbidden();
    }

    public function test_account_security_session_and_mfa_setup_never_return_stored_secret_from_status(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $this->actingAs($admin, 'sanctum');

        $setup = $this->postJson('/api/account/security/mfa/setup')->assertOk()->json('data');
        $this->assertNotEmpty($setup['secret']);
        $status = $this->getJson('/api/account/security')->assertOk();
        $status->assertJsonMissing(['secret' => $setup['secret']]);
        $this->assertDatabaseHas('security_mfa_methods', ['user_id' => $admin->id, 'type' => 'totp']);
    }

    public function test_invitation_creation_stores_only_a_hash_of_the_one_time_token(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $role = Role::where('slug', 'content-editor')->firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/invitations', ['email' => 'new-user@example.test', 'name' => 'New User', 'role_id' => $role->id])->assertCreated();
        $response->assertJsonMissingPath('data.token')->assertJsonMissingPath('data.token_hash');
        $this->assertDatabaseHas('security_user_invitations', ['email' => 'new-user@example.test']);
        $this->assertDatabaseMissing('security_user_invitations', ['token_hash' => '']);
    }
}
