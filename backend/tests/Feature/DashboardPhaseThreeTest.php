<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_agency_dashboard_returns_real_operational_metrics_and_currency_groups(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'sales-manager')->firstOrFail());
        Client::create(['identifier' => 'CLI-PHASE03', 'full_name' => 'Agency client', 'status' => 'active']);
        DB::table('leads')->insert(['full_name' => 'Qualified agency lead', 'email' => 'phase03@example.test', 'status' => 'qualified', 'qualification_status' => 'qualified', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('finance_payments')->insert(['reference' => 'PAY-PHASE03', 'amount' => 500, 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now(), 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/agency/overview?from='.now()->toDateString().'&to='.now()->toDateString())
            ->assertOk()->assertJsonPath('data.counts.active_clients', 1)->assertJsonPath('data.counts.qualified_leads', 1)->assertJsonPath('data.revenue_by_currency.USD', 500)
            ->assertJsonStructure(['data' => ['filters', 'counts', 'leads_by_status', 'projects_by_status', 'revenue_by_currency', 'expense_by_currency', 'utilization']]);
    }
}
