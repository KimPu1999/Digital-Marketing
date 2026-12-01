<?php

namespace Tests\Feature;

use App\Models\FinanceInvoice;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseSevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_receivables_aging_uses_as_of_date_and_effective_balance(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        FinanceInvoice::create(['number' => 'INV-AR-001', 'status' => 'issued', 'currency' => 'USD', 'issue_date' => '2026-01-01', 'due_date' => '2026-01-15', 'total' => '100.00', 'paid_amount' => '25.00', 'credit_amount' => '10.00']);
        FinanceInvoice::create(['number' => 'INV-AR-002', 'status' => 'draft', 'currency' => 'USD', 'issue_date' => '2026-01-01', 'due_date' => '2026-01-10', 'total' => '500.00']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/receivables/aging?as_of=2026-02-01')->assertOk();

        $this->assertSame('65.00', $response->json('data.by_currency.USD.1_30'));
        $this->assertArrayNotHasKey('draft', $response->json('data.by_currency.USD'));
    }

    public function test_receivable_invoice_endpoint_surfaces_reconciliation_discrepancies_without_clamping(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $invoice = FinanceInvoice::create(['number' => 'INV-AR-003', 'status' => 'issued', 'currency' => 'EUR', 'issue_date' => '2026-01-01', 'due_date' => '2026-01-20', 'total' => '100.00', 'paid_amount' => '120.00', 'credit_amount' => '0.00']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/receivables/invoices?as_of=2026-02-01')->assertOk()->assertJsonPath('data.data.0.id', $invoice->id)->assertJsonPath('data.data.0.outstanding_balance', '-20.00')->assertJsonPath('data.data.0.balance_status', 'reconciliation_required');
    }
}
