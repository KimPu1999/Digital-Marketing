<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class PhaseEighteenMobileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_mobile_customer_login_issues_a_bearer_token_and_supports_revocation(): void
    {
        $user = User::factory()->create(['email' => 'mobile@example.test', 'password' => Hash::make('password')]);
        $user->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $login = $this->postJson('/api/mobile/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'area' => 'customer', 'device_name' => 'Test device'])->assertOk();
        $token = $login->json('token');
        $this->assertNotEmpty($token);
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/mobile/v1/me')->assertOk()->assertJsonPath('data.email', $user->email);
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/mobile/v1/auth/logout')->assertOk();
        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/mobile/v1/me')->assertUnauthorized();
    }

    public function test_mobile_workspace_listing_is_limited_to_active_memberships(): void
    {
        $user = User::factory()->create(['email' => 'workspace@example.test', 'password' => Hash::make('password')]);
        $user->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $allowed = Client::create(['identifier' => 'MOBILE-A', 'full_name' => 'Allowed workspace', 'status' => 'active']);
        $denied = Client::create(['identifier' => 'MOBILE-B', 'full_name' => 'Denied workspace', 'status' => 'active']);
        ClientMembership::create(['client_id' => $allowed->id, 'user_id' => $user->id, 'role' => 'viewer', 'status' => 'active']);

        $token = $this->postJson('/api/mobile/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'area' => 'customer'])->json('token');
        $names = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/mobile/v1/workspaces')->assertOk()->json('data');
        $this->assertSame(['Allowed workspace'], collect($names)->pluck('name')->all());
        $this->assertNotContains($denied->full_name, collect($names)->pluck('name')->all());
    }
}
