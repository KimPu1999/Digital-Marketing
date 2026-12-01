<?php

namespace Tests\Feature;

use App\Models\FinanceExpense;
use App\Models\FinanceInvoice;
use App\Models\FinancePlanningBudget;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseTenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_fpa_overview_separates_budget_actual_commitment_and_forecast_sources(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $invoice = FinanceInvoice::create(['number' => 'INV-FPA-001', 'status' => 'issued', 'currency' => 'USD', 'issue_date' => '2026-01-10', 'total' => '250.00', 'paid_amount' => '0.00', 'credit_amount' => '0.00']);
        $invoice->forceFill(['created_at' => '2026-01-10 10:00:00', 'updated_at' => '2026-01-10 10:00:00'])->saveQuietly();
        FinanceExpense::create(['description' => 'Approved planning test expense', 'amount' => '100.00', 'currency' => 'USD', 'status' => 'approved', 'expense_date' => '2026-01-12']);

        $budget = FinancePlanningBudget::create(['reference' => 'FPA-TEST-001', 'name' => '2026 operating plan', 'budget_type' => 'opex', 'status' => 'approved', 'fiscal_year' => 2026, 'period_start' => '2026-01-01', 'period_end' => '2026-12-31', 'currency' => 'USD']);
        $budget->lines()->create(['category' => 'Operating expenses', 'period_start' => '2026-01-01', 'period_end' => '2026-12-31', 'amount' => '1000.00']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/planning/overview?from=2026-01-01&to=2026-12-31')->assertOk()
            ->assertJsonPath('data.by_currency.USD.approved_expense_budget', '1000.00')
            ->assertJsonPath('data.by_currency.USD.actual_revenue', '250.00')
            ->assertJsonPath('data.by_currency.USD.actual_expense', '100.00')
            ->assertJsonPath('data.by_currency.USD.expense_variance', '900.00')
            ->assertJsonPath('data.boundaries.accounting_status', 'Planning records do not create journals, invoices, payments, or recognized revenue.');
    }

    public function test_budget_workflow_is_versioned_and_does_not_create_accounting_records(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/planning/budgets', [
            'name' => '2027 campaign plan', 'budget_type' => 'campaign', 'fiscal_year' => 2027, 'period_start' => '2027-01-01', 'period_end' => '2027-12-31', 'currency' => 'USD',
            'lines' => [['category' => 'Paid media', 'period_start' => '2027-01-01', 'period_end' => '2027-12-31', 'amount' => '5000.00']],
        ])->assertCreated()->assertJsonPath('data.status', 'draft');
        $budgetId = $response->json('data.id');

        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/planning/budgets/{$budgetId}/submit")->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/planning/budgets/{$budgetId}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/planning/budgets/{$budgetId}/activate")->assertOk()->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('finance_planning_budget_revisions', ['budget_id' => $budgetId, 'event_type' => 'active', 'to_status' => 'active']);
        $this->assertDatabaseCount('finance_invoices', 0);
        $this->assertDatabaseCount('finance_payments', 0);
    }
}
