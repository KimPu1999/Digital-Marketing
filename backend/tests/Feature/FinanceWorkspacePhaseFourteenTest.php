<?php

namespace Tests\Feature;

use App\Models\FinanceCurrency;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseFourteenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_entity_scope_ownership_and_reporting_group_are_versioned(): void
    {
        [$preparer, $reviewer] = $this->admins();
        $entityA = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/entities', ['reference' => 'ENT-A', 'registered_name' => 'Synthetic A Ltd', 'functional_currency' => 'USD'])->assertCreated()->json('data.id');
        $entityB = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/entities', ['reference' => 'ENT-B', 'registered_name' => 'Synthetic B Ltd', 'functional_currency' => 'USD'])->assertCreated()->json('data.id');

        $relationship = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/ownership-relationships', ['parent_entity_id' => $entityA, 'investee_entity_id' => $entityB, 'relationship_type' => 'subsidiary', 'ownership_percentage' => '80', 'effective_from' => '2026-01-01'])->assertCreated()->json('data.id');
        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/ownership-relationships/{$relationship}/approve")->assertUnprocessable();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/ownership-relationships/{$relationship}/approve")->assertOk()->assertJsonPath('data.status', 'approved');

        $group = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/reporting-groups', ['reference' => 'GROUP-SYN', 'name' => 'Synthetic group', 'reporting_currency' => 'USD', 'status' => 'active', 'entity_ids' => [$entityA, $entityB], 'effective_from' => '2026-01-01'])->assertCreated()->json('data.id');
        $this->actingAs($preparer, 'sanctum')->getJson('/api/admin/finance/group/dashboard')->assertOk()->assertJsonPath('data.metrics.active_entities', 2)->assertJsonPath('data.metrics.consolidated_revenue', null);
        $this->actingAs($preparer, 'sanctum')->getJson('/api/admin/finance/reporting-groups')->assertOk()->assertJsonPath('data.data.0.reference', 'GROUP-SYN');
        $this->assertNotNull($group);
    }

    public function test_intercompany_records_are_idempotent_and_require_independent_approval(): void
    {
        [$preparer, $reviewer] = $this->admins();
        $entityA = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/entities', ['reference' => 'ENT-IC-A', 'registered_name' => 'Intercompany Provider', 'functional_currency' => 'USD'])->json('data.id');
        $entityB = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/entities', ['reference' => 'ENT-IC-B', 'registered_name' => 'Intercompany Recipient', 'functional_currency' => 'USD'])->json('data.id');
        $agreement = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/intercompany/agreements', ['provider_entity_id' => $entityA, 'recipient_entity_id' => $entityB, 'agreement_type' => 'shared_marketing_services', 'currency' => 'USD', 'effective_from' => '2026-01-01'])->assertCreated()->json('data.id');
        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/intercompany/agreements/{$agreement}/approve")->assertUnprocessable();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/intercompany/agreements/{$agreement}/approve")->assertOk();
        $payload = ['source_entity_id' => $entityA, 'counterparty_entity_id' => $entityB, 'agreement_id' => $agreement, 'transaction_type' => 'service_invoice', 'currency' => 'USD', 'amount' => '5000', 'accounting_date' => '2026-01-31', 'idempotency_key' => 'synthetic-ic-5000'];
        $first = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/intercompany/transactions', $payload)->assertCreated()->json('data.id');
        $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/intercompany/transactions', $payload)->assertOk()->assertJsonPath('data.id', $first)->assertJsonPath('deduplicated', true);
        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/intercompany/transactions/{$first}/approve")->assertUnprocessable();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/intercompany/transactions/{$first}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
    }

    public function test_exchange_rate_approval_and_conversion_preserve_rate_version(): void
    {
        [$preparer, $reviewer] = $this->admins();
        foreach ([['code' => 'USD', 'name' => 'Synthetic dollar', 'symbol' => '$'], ['code' => 'MMK', 'name' => 'Synthetic kyat', 'symbol' => 'K']] as $currency) FinanceCurrency::firstOrCreate(['code' => $currency['code']], $currency + ['decimal_precision' => 2, 'is_active' => true, 'is_default' => false]);
        $rate = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/exchange-rates', ['base_currency' => 'USD', 'quote_currency' => 'MMK', 'rate' => '2000', 'effective_date' => '2026-01-01', 'rate_type' => 'transaction_date', 'source' => 'synthetic_test'])->assertCreated()->json('data.id');
        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/exchange-rates/{$rate}/approve")->assertUnprocessable();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/exchange-rates/{$rate}/approve")->assertOk()->assertJsonPath('data.approval_status', 'approved');
        $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/currency-conversion/preview', ['base_currency' => 'USD', 'quote_currency' => 'MMK', 'amount' => '1000', 'effective_date' => '2026-01-15'])->assertOk()->assertJsonPath('data.converted_amount', '2000000.00')->assertJsonPath('data.rate_direction', 'direct');
    }

    private function admins(): array
    {
        $role = Role::where('slug', 'super-admin')->firstOrFail();
        $preparer = User::factory()->create(['email_verified_at' => now()]); $preparer->roles()->attach($role);
        $reviewer = User::factory()->create(['email_verified_at' => now()]); $reviewer->roles()->attach($role);
        return [$preparer, $reviewer];
    }
}
