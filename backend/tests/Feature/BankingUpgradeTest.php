<?php

namespace Tests\Feature;

use App\Models\FinanceBankAccount;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankingUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $user;
    }

    public function test_banking_dashboard_exposes_truthful_balance_boundaries_and_transaction_totals(): void
    {
        $admin = $this->admin();
        $account = FinanceBankAccount::create(['reference' => 'BANK-UPGRADE', 'bank_name' => 'Synthetic Bank', 'display_name' => 'MMK Operating', 'account_type' => 'operating', 'currency' => 'MMK', 'status' => 'active']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts/'.$account->id.'/transactions', ['transaction_identifier' => 'STMT-1', 'transaction_date' => '2026-12-01', 'currency' => 'MMK', 'amount' => '2500000', 'direction' => 'incoming', 'transaction_type' => 'customer_collection'])->assertCreated();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/banking/accounts')->assertOk()->assertJsonPath('kpis.active_accounts', 1)->assertJsonPath('definitions.available_balance', 'Unavailable: no official bank synchronization is enabled.')->assertJsonPath('transaction_totals_by_currency.MMK.incoming', '2500000');
    }

    public function test_sensitive_destination_changes_are_rejected_and_duplicate_transactions_are_idempotent(): void
    {
        $admin = $this->admin();
        $account = FinanceBankAccount::create(['reference' => 'BANK-EDIT', 'bank_name' => 'Synthetic Bank', 'display_name' => 'USD Operating', 'account_type' => 'operating', 'currency' => 'USD', 'status' => 'active']);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/finance/banking/accounts/'.$account->id, ['account_number' => 'new-destination'])->assertUnprocessable();
        $payload = ['transaction_identifier' => 'DUP-1', 'transaction_date' => '2026-12-01', 'currency' => 'USD', 'amount' => '100.00', 'direction' => 'outgoing', 'transaction_type' => 'bank_charge'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts/'.$account->id.'/transactions', $payload)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts/'.$account->id.'/transactions', $payload)->assertCreated();
        $this->assertDatabaseCount('finance_bank_transactions', 1);
    }
}
