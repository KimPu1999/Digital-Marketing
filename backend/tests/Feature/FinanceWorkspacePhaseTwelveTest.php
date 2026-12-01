<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseTwelveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_versioned_tax_policy_calculates_exclusive_and_inclusive_tax(): void
    {
        [$preparer, $reviewer] = $this->users();
        $jurisdiction = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/jurisdictions', [
            'code' => 'SYNTH-TEST', 'name' => 'Synthetic test jurisdiction', 'tax_authority' => 'Synthetic authority',
        ])->assertCreated()->json('data.id');

        $code = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/codes', [
            'jurisdiction_id' => $jurisdiction, 'code' => 'SYN-OUT-5', 'name' => 'Synthetic output tax', 'category' => 'sales', 'calculation_method' => 'percentage',
        ])->assertCreated()->json('data.id');
        $version = $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/codes/{$code}/versions", [
            'rate' => '5', 'effective_from' => '2026-01-01',
        ])->assertCreated()->json('data.id');
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/approve")->assertOk();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/activate")->assertOk();

        $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/tax/calculate', [
            'tax_code_version_id' => $version, 'amount' => '1000', 'currency' => 'USD', 'calculation_date' => '2026-01-15',
        ])->assertOk()->assertJsonPath('data.tax_amount', '50.00')->assertJsonPath('data.total_amount', '1050.00');

        $inclusiveCode = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/codes', [
            'jurisdiction_id' => $jurisdiction, 'code' => 'SYN-IN-5', 'name' => 'Synthetic inclusive tax', 'category' => 'sales', 'calculation_method' => 'percentage',
        ])->assertCreated()->json('data.id');
        $inclusiveVersion = $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/codes/{$inclusiveCode}/versions", [
            'rate' => '5', 'effective_from' => '2026-01-01', 'is_inclusive' => true,
        ])->assertCreated()->json('data.id');
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$inclusiveVersion}/approve")->assertOk();
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$inclusiveVersion}/activate")->assertOk();

        $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/tax/calculate', [
            'tax_code_version_id' => $inclusiveVersion, 'amount' => '1050', 'currency' => 'USD', 'calculation_date' => '2026-01-15',
        ])->assertOk()->assertJsonPath('data.taxable_amount', '1000.00')->assertJsonPath('data.tax_amount', '50.00')->assertJsonPath('data.total_amount', '1050.00');
    }

    public function test_tax_versions_require_independent_approval_and_reject_effective_overlap(): void
    {
        [$preparer, $reviewer] = $this->users();
        $jurisdiction = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/jurisdictions', ['code' => 'SYN-OVERLAP', 'name' => 'Overlap test'])->json('data.id');
        $code = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/codes', ['jurisdiction_id' => $jurisdiction, 'code' => 'SYN-OVERLAP-5', 'name' => 'Overlap tax', 'category' => 'sales', 'calculation_method' => 'percentage'])->json('data.id');
        $version = $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/codes/{$code}/versions", ['rate' => '5', 'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31'])->assertCreated()->json('data.id');

        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/approve")->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/codes/{$code}/versions", ['rate' => '7', 'effective_from' => '2026-06-01'])->assertUnprocessable()->assertJsonValidationErrors(['effective_from']);

        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/approve")->assertOk();
    }

    public function test_source_backed_tax_transaction_is_idempotent_and_dashboard_keeps_currencies_separate(): void
    {
        [$preparer, $reviewer] = $this->users();
        $jurisdiction = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/jurisdictions', ['code' => 'SYN-TX', 'name' => 'Transaction test'])->json('data.id');
        $code = $this->actingAs($preparer, 'sanctum')->postJson('/api/admin/finance/tax/codes', ['jurisdiction_id' => $jurisdiction, 'code' => 'SYN-TX-5', 'name' => 'Transaction tax', 'category' => 'sales', 'calculation_method' => 'percentage'])->json('data.id');
        $version = $this->actingAs($preparer, 'sanctum')->postJson("/api/admin/finance/tax/codes/{$code}/versions", ['rate' => '5', 'effective_from' => '2026-01-01'])->json('data.id');
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/approve");
        $this->actingAs($reviewer, 'sanctum')->postJson("/api/admin/finance/tax/code-versions/{$version}/activate");

        $payload = ['tax_code_version_id' => $version, 'amount' => '1000', 'currency' => 'USD', 'direction' => 'output', 'source_type' => 'synthetic.invoice', 'source_id' => 1001, 'idempotency_key' => 'synthetic-tax-1001'];
        $first = $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/tax/transactions', $payload)->assertCreated()->json('data.id');
        $second = $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/tax/transactions', $payload)->assertCreated()->json('data.id');
        $this->assertSame($first, $second);
        $this->actingAs($reviewer, 'sanctum')->getJson('/api/admin/finance/tax/dashboard')->assertOk()->assertJsonPath('data.metrics.output_tax_recognized.USD', '50.00');
    }

    /** @return array{0: User, 1: User} */
    private function users(): array
    {
        $preparer = User::factory()->create(['email_verified_at' => now()]);
        $reviewer = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::where('slug', 'super-admin')->firstOrFail();
        $preparer->roles()->attach($role);
        $reviewer->roles()->attach($role);
        return [$preparer, $reviewer];
    }
}
