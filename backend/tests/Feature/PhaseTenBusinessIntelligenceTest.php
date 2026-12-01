<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseTenBusinessIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_executive_dashboard_uses_authoritative_records_and_currency_groups(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-BI01', 'full_name' => 'BI client', 'status' => 'active']);
        Project::create(['identifier' => 'PRJ-BI01', 'name' => 'BI project', 'client_id' => $client->id, 'status' => 'active']);
        DB::table('leads')->insert(['full_name' => 'Qualified lead', 'email' => 'bi@example.test', 'status' => 'qualified', 'qualification_status' => 'qualified', 'created_at' => now(), 'updated_at' => now()]);
        FinanceInvoice::create(['number' => 'INV-BI01', 'client_id' => $client->id, 'currency' => 'USD', 'total' => 125, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('finance_payments')->insert(['reference' => 'PAY-BI01', 'client_id' => $client->id, 'amount' => 100, 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now(), 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/analytics/dashboard?from='.now()->toDateString().'&to='.now()->toDateString());

        $response->assertOk()->assertJsonPath('data.kpis.active_clients.value', 1)->assertJsonPath('data.kpis.new_clients.value', 1)->assertJsonPath('data.kpis.active_projects.value', 1)->assertJsonPath('data.kpis.confirmed_payments.value.USD', '100.00')->assertJsonPath('data.kpis.invoiced_sales.value.USD', '125.00');
    }

    public function test_saved_report_rejects_unapproved_metrics_and_persists_approved_configuration(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/analytics/reports', ['name' => 'Executive report', 'visibility' => 'private', 'configuration' => ['metrics' => ['arbitrary_sql']]])->assertUnprocessable();
        $report = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/analytics/reports', ['name' => 'Executive report', 'visibility' => 'private', 'configuration' => ['metrics' => ['active_clients', 'confirmed_payments'], 'dimensions' => ['date', 'currency'], 'chart_type' => 'table']])->assertCreated()->json('data');

        $this->assertDatabaseHas('bi_report_definitions', ['id' => $report['id'], 'name' => 'Executive report']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/analytics/reports/'.$report['id'].'/generate')->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_bi_collection_endpoints_paginate_without_server_errors(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/analytics/dashboards?per_page=10')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/analytics/reports?per_page=10')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/analytics/report-runs?per_page=10')->assertOk();
    }
}
