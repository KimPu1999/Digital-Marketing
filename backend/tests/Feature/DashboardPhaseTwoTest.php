<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_platform_overview_is_real_and_platform_tenants_are_searchable(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $tenant = Client::create(['identifier' => 'TEN-PHASE02', 'full_name' => 'Platform tenant', 'email' => 'tenant@example.test', 'type' => 'agency', 'status' => 'active']);
        FinanceInvoice::create(['number' => 'INV-PHASE02', 'client_id' => $tenant->id, 'currency' => 'USD', 'total' => 200, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('finance_subscriptions')->insert(['number' => 'SUB-PHASE02', 'client_id' => $tenant->id, 'amount' => 120, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'status' => 'active', 'starts_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/overview')->assertOk()
            ->assertJsonPath('data.counts.active_tenants', 1)
            ->assertJsonPath('data.counts.active_subscriptions', 1)
            ->assertJsonPath('data.recurring_revenue_by_currency.USD', 120);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/tenants?search=Platform%20tenant')->assertOk()->assertJsonPath('data.data.0.identifier', 'TEN-PHASE02');
    }

    public function test_platform_api_requires_platform_permission(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'sales-manager')->firstOrFail());
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/platform/overview')->assertForbidden();
    }
}
