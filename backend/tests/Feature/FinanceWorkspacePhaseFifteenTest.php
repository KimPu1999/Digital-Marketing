<?php

namespace Tests\Feature;

use App\Models\FinanceExpense;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseFifteenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_control_center_keeps_unsupported_financial_facts_unavailable(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/finance/control-center?from=2026-01-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.scope.currency', null)
            ->assertJsonPath('data.kpis.recognized_revenue', null)
            ->assertJsonPath('data.kpis.bank_cash_balances', null)
            ->assertJsonPath('data.kpis.outstanding_payables', null)
            ->assertJsonPath('data.readiness.decision', 'NO-GO')
            ->assertJsonPath('data.system_health.database.status', 'healthy');
    }

    public function test_control_center_groups_operational_metrics_by_currency_without_converting_them(): void
    {
        $admin = $this->admin();
        FinanceInvoice::create(['number' => 'INV-P15-USD', 'currency' => 'USD', 'status' => 'issued', 'total' => '100.00', 'paid_amount' => '20.00', 'credit_amount' => '0.00', 'created_at' => '2026-01-10 10:00:00', 'updated_at' => '2026-01-10 10:00:00']);
        FinanceInvoice::create(['number' => 'INV-P15-MMK', 'currency' => 'MMK', 'status' => 'issued', 'total' => '200.00', 'paid_amount' => '0.00', 'credit_amount' => '0.00', 'created_at' => '2026-01-10 10:00:00', 'updated_at' => '2026-01-10 10:00:00']);
        FinancePayment::create(['reference' => 'PAY-P15-USD', 'currency' => 'USD', 'amount' => '20.00', 'status' => 'confirmed', 'confirmed_at' => '2026-01-15 10:00:00']);
        FinanceExpense::create(['description' => 'Synthetic Phase 15 expense', 'currency' => 'USD', 'amount' => '5.00', 'status' => 'approved', 'expense_date' => '2026-01-20']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/control-center?from=2026-01-01&to=2026-12-31')->assertOk();
        $response->assertJsonPath('data.kpis.invoiced_revenue.USD', '100.00')
            ->assertJsonPath('data.kpis.invoiced_revenue.MMK', '200.00')
            ->assertJsonPath('data.kpis.verified_collections.USD', '20.00')
            ->assertJsonPath('data.kpis.recognized_expenses.USD', '5.00')
            ->assertJsonPath('data.kpis.outstanding_receivables.USD', '80.00')
            ->assertJsonPath('data.kpis.outstanding_receivables.MMK', '200.00');
    }

    public function test_control_center_requires_the_existing_finance_dashboard_permission(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/finance/control-center')->assertForbidden();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $admin;
    }
}
