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

class DashboardPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_dashboard_returns_real_operational_and_currency_scoped_metrics(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-DASH01', 'full_name' => 'Dashboard client', 'status' => 'active']);
        FinanceInvoice::create(['number' => 'INV-DASH01', 'client_id' => $client->id, 'currency' => 'USD', 'total' => 125, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('finance_payments')->insert(['reference' => 'PAY-DASH01', 'client_id' => $client->id, 'amount' => 100, 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now(), 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('leads')->insert(['full_name' => 'Dashboard lead', 'email' => 'dashboard@example.test', 'status' => 'qualified', 'qualification_status' => 'qualified', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/dashboard?from='.now()->toDateString().'&to='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.counts.active_clients', 1)
            ->assertJsonPath('data.counts.total_leads', 1)
            ->assertJsonPath('data.financial.confirmed_payment_total_by_currency.USD', 100)
            ->assertJsonPath('data.financial.outstanding_invoice_total_by_currency.USD', 125)
            ->assertJsonStructure(['data' => ['filters', 'counts', 'leads_by_status', 'tasks', 'activity', 'financial']]);
    }

    public function test_dashboard_is_not_available_to_anonymous_users(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
    }
}
