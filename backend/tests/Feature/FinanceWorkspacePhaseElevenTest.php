<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseElevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_accounting_book_coa_journal_workflow_and_statements_are_source_backed(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $book = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/accounting/books', [
            'name' => 'Northstar management book', 'functional_currency' => 'USD', 'fiscal_year' => 2026, 'starter_template' => true,
        ])->assertCreated()->assertJsonPath('data.functional_currency', 'USD');
        $bookId = $book->json('data.id');

        $accounts = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/accounting/accounts?book_id='.$bookId)->assertOk()->json('data');
        $accountIds = collect($accounts)->keyBy('code');

        $journal = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/accounting/journals', [
            'book_id' => $bookId, 'entry_date' => '2026-01-15', 'currency' => 'USD', 'description' => 'Service sale',
            'lines' => [
                ['account_id' => $accountIds['1100']['id'], 'debit' => '100.00', 'credit' => '0.00'],
                ['account_id' => $accountIds['4100']['id'], 'debit' => '0.00', 'credit' => '100.00'],
            ],
        ])->assertCreated()->assertJsonPath('data.status', 'draft');
        $journalId = $journal->json('data.id');

        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/accounting/journals/{$journalId}/submit")->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/accounting/journals/{$journalId}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/accounting/journals/{$journalId}/post")->assertOk()->assertJsonPath('data.status', 'posted');

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/accounting/trial-balance?book_id='.$bookId.'&from=2026-01-01&to=2026-12-31')->assertOk()->assertJsonPath('data.totals.debit', '100.00')->assertJsonPath('data.totals.credit', '100.00')->assertJsonPath('data.totals.difference', '0.00');
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/accounting/profit-loss?book_id='.$bookId.'&from=2026-01-01&to=2026-12-31')->assertOk()->assertJsonPath('data.totals.revenue', '100.00')->assertJsonPath('data.totals.expenses', '0.00')->assertJsonPath('data.totals.net_income', '100.00');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/accounting/journals/{$journalId}/submit")->assertUnprocessable();
    }

    public function test_unbalanced_journal_cannot_be_submitted(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $bookId = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/accounting/books', ['name' => 'Test book', 'functional_currency' => 'USD', 'fiscal_year' => 2026, 'starter_template' => true])->json('data.id');
        $accounts = collect($this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/accounting/accounts?book_id='.$bookId)->json('data'))->keyBy('code');
        $journalId = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/accounting/journals', ['book_id' => $bookId, 'entry_date' => '2026-02-01', 'currency' => 'USD', 'lines' => [['account_id' => $accounts['1100']['id'], 'debit' => '50.00'], ['account_id' => $accounts['4100']['id'], 'credit' => '40.00']]])->assertCreated()->json('data.id');

        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/accounting/journals/{$journalId}/submit")->assertUnprocessable()->assertJsonValidationErrors(['lines']);
    }
}
