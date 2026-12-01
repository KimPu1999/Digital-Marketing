<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseThirteenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_asset_policy_capitalization_depreciation_and_custody_are_controlled(): void
    {
        [$admin, $approver] = $this->admins();
        $category = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/asset-categories', [
            'code' => 'COMPUTERS', 'name' => 'Computers', 'capitalization_threshold' => '500.00',
            'default_useful_life_months' => 60, 'default_residual_value' => '0.00',
        ])->assertCreated()->json('data');
        $policyId = $category['policy_versions'][0]['id'];

        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/asset-policy-versions/{$policyId}/approve")->assertUnprocessable();
        $this->actingAs($approver, 'sanctum')->postJson("/api/admin/finance/asset-policy-versions/{$policyId}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($approver, 'sanctum')->postJson("/api/admin/finance/asset-policy-versions/{$policyId}/activate")->assertOk()->assertJsonPath('data.status', 'active');

        $asset = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/assets', [
            'asset_code' => 'AST-0001', 'category_id' => $category['id'], 'policy_version_id' => $policyId,
            'name' => 'Synthetic laptop', 'acquisition_cost' => '6000.00', 'currency' => 'USD',
            'acquisition_date' => '2026-01-01',
        ])->assertCreated()->json('data');
        $assetId = $asset['id'];

        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/assets/{$assetId}/capitalize", [
            'available_for_use_date' => '2026-01-01', 'capitalization_reference' => 'CAP-0001',
        ])->assertOk()->assertJsonPath('data.accounting_status', 'capitalized');

        $schedule = $this->actingAs($admin, 'sanctum')->getJson("/api/admin/finance/assets/{$assetId}/depreciation")->assertOk()->json('data');
        $this->assertSame('100.00', $schedule['monthly_amount']);
        $this->assertSame('100.00', $schedule['rows'][0]['depreciation_amount']);
        $occurrence = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/assets/{$assetId}/depreciation/prepare", ['period_start' => '2026-01-01'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/assets/{$assetId}/depreciation/prepare", ['period_start' => '2026-01-01'])->assertCreated()->assertJsonPath('data.id', $occurrence['id']);

        $assignment = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/assets/{$assetId}/assign", ['custodian_id' => $approver->id, 'location' => 'Yangon office'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/assets/{$assetId}/assign", ['custodian_id' => $admin->id])->assertUnprocessable();
        $returned = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/finance/asset-assignments/{$assignment['id']}/return", ['condition_at_return' => 'good'])->assertOk()->json('data.returned_at');
        $this->assertStringStartsWith(now()->toDateString(), $returned);
    }

    public function test_fifo_weighted_average_and_negative_inventory_controls_are_source_backed(): void
    {
        [$admin] = $this->admins();
        $warehouse = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/warehouses', ['code' => 'MAIN', 'name' => 'Main warehouse'])->assertCreated()->json('data');
        $fifo = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/items', ['sku' => 'PAPER-FIFO', 'name' => 'Paper FIFO', 'valuation_method' => 'fifo'])->assertCreated()->json('data');
        $weighted = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/items', ['sku' => 'PAPER-WA', 'name' => 'Paper weighted average', 'valuation_method' => 'weighted_average'])->assertCreated()->json('data');

        foreach ([['item_id' => $fifo['id'], 'key' => 'fifo-1', 'quantity' => '100', 'unit_cost' => '10'], ['item_id' => $fifo['id'], 'key' => 'fifo-2', 'quantity' => '50', 'unit_cost' => '12'], ['item_id' => $weighted['id'], 'key' => 'wa-1', 'quantity' => '100', 'unit_cost' => '10'], ['item_id' => $weighted['id'], 'key' => 'wa-2', 'quantity' => '50', 'unit_cost' => '12']] as $item) {
            $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/receipts', [
                'item_id' => $item['item_id'], 'warehouse_id' => $warehouse['id'], 'quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'], 'currency' => 'USD', 'idempotency_key' => $item['key'],
            ])->assertCreated();
        }

        $fifoIssue = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/issues', [
            'item_id' => $fifo['id'], 'warehouse_id' => $warehouse['id'], 'quantity' => '120', 'currency' => 'USD', 'idempotency_key' => 'fifo-issue',
        ])->assertCreated()->json('data');
        $this->assertSame('1240.00', $fifoIssue['total_cost']);

        $weightedIssue = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/issues', [
            'item_id' => $weighted['id'], 'warehouse_id' => $warehouse['id'], 'quantity' => '120', 'currency' => 'USD', 'idempotency_key' => 'wa-issue',
        ])->assertCreated()->json('data');
        $this->assertSame('1280.00', $weightedIssue['total_cost']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/issues', [
            'item_id' => $fifo['id'], 'warehouse_id' => $warehouse['id'], 'quantity' => '31', 'currency' => 'USD', 'idempotency_key' => 'fifo-overdraw',
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/inventory/issues', [
            'item_id' => $fifo['id'], 'warehouse_id' => $warehouse['id'], 'quantity' => '1', 'currency' => 'USD', 'idempotency_key' => 'fifo-duplicate',
        ])->assertCreated();
    }

    public function test_asset_and_inventory_dashboards_preserve_missing_data_boundaries(): void
    {
        [$admin] = $this->admins();
        $assetDashboard = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/assets/dashboard')->assertOk()->json('data');
        $this->assertNull($assetDashboard['metrics']['gross_asset_cost']);
        $this->assertStringContainsString('Unavailable', $assetDashboard['data_quality']['asset_amounts']);
        $inventoryDashboard = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/inventory/dashboard')->assertOk()->json('data');
        $this->assertNull($inventoryDashboard['metrics']['inventory_carrying_value']);
    }

    private function admins(): array
    {
        $role = Role::where('slug', 'super-admin')->firstOrFail();
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach($role);
        $approver = User::factory()->create(['email_verified_at' => now()]);
        $approver->roles()->attach($role);

        return [$admin, $approver];
    }
}
