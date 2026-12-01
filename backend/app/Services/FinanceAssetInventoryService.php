<?php

namespace App\Services;

use App\Models\FinanceAssetAssignment;
use App\Models\FinanceAssetCategory;
use App\Models\FinanceAssetDepreciationOccurrence;
use App\Models\FinanceAssetPolicyVersion;
use App\Models\FinanceFixedAsset;
use App\Models\FinanceInventoryItem;
use App\Models\FinanceInventoryMovement;
use App\Models\FinanceInventoryValuationLayer;
use App\Models\FinanceInventoryWarehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FinanceAssetInventoryService
{
    public function __construct(private readonly FinanceMoney $money) {}

    public function createCategory(array $data, int $userId): FinanceAssetCategory
    {
        return DB::transaction(function () use ($data, $userId): FinanceAssetCategory {
            $category = FinanceAssetCategory::create([
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'classification' => $data['classification'] ?? 'tangible',
                'capitalization_threshold' => $this->money->normalize($data['capitalization_threshold'] ?? '0'),
                'default_useful_life_months' => $data['default_useful_life_months'] ?? null,
                'default_residual_value' => $this->money->normalize($data['default_residual_value'] ?? '0'),
                'default_depreciation_method' => $data['default_depreciation_method'] ?? 'straight_line',
                'asset_account_id' => $data['asset_account_id'] ?? null,
                'accumulated_depreciation_account_id' => $data['accumulated_depreciation_account_id'] ?? null,
                'depreciation_expense_account_id' => $data['depreciation_expense_account_id'] ?? null,
                'status' => 'active',
                'created_by' => $userId,
            ]);

            if (! empty($data['default_useful_life_months'])) {
                $category->policyVersions()->create([
                    'version' => 1,
                    'depreciation_method' => $data['default_depreciation_method'] ?? 'straight_line',
                    'useful_life_months' => (int) $data['default_useful_life_months'],
                    'residual_value' => $this->money->normalize($data['default_residual_value'] ?? '0'),
                    'period_convention' => $data['period_convention'] ?? 'full_month',
                    'effective_from' => $data['effective_from'] ?? now()->toDateString(),
                    'status' => 'draft',
                    'created_by' => $userId,
                ]);
            }

            return $category->load('policyVersions');
        });
    }

    public function createPolicyVersion(FinanceAssetCategory $category, array $data, int $userId): FinanceAssetPolicyVersion
    {
        $from = Carbon::parse($data['effective_from'])->toDateString();
        $to = isset($data['effective_to']) ? Carbon::parse($data['effective_to'])->toDateString() : null;
        if ($to && $to < $from) {
            throw ValidationException::withMessages(['effective_to' => 'The policy end date must be on or after the start date.']);
        }

        $version = (int) $category->policyVersions()->max('version') + 1;
        $overlap = $category->policyVersions()
            ->where('status', '!=', 'retired')
            ->whereDate('effective_from', '<=', $to ?? '9999-12-31')
            ->where(function ($query) use ($from): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $from);
            })
            ->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['effective_from' => 'The policy period overlaps an existing non-retired policy version.']);
        }

        return $category->policyVersions()->create([
            'version' => $version,
            'depreciation_method' => $data['depreciation_method'] ?? 'straight_line',
            'useful_life_months' => (int) $data['useful_life_months'],
            'residual_value' => $this->money->normalize($data['residual_value'] ?? '0'),
            'period_convention' => $data['period_convention'] ?? 'full_month',
            'effective_from' => $from,
            'effective_to' => $to,
            'status' => 'draft',
            'created_by' => $userId,
        ]);
    }

    public function approvePolicyVersion(FinanceAssetPolicyVersion $version, int $userId): FinanceAssetPolicyVersion
    {
        if ($version->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft policy versions can be approved.']);
        }
        if ((int) $version->created_by === $userId) {
            throw ValidationException::withMessages(['approved_by' => 'The policy creator cannot approve the same policy version.']);
        }
        $version->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now()]);

        return $version->fresh('category');
    }

    public function activatePolicyVersion(FinanceAssetPolicyVersion $version): FinanceAssetPolicyVersion
    {
        if ($version->status !== 'approved') {
            throw ValidationException::withMessages(['status' => 'Only approved policy versions can be activated.']);
        }
        $version->update(['status' => 'active']);

        return $version->fresh('category');
    }

    public function createAsset(array $data, int $userId): FinanceFixedAsset
    {
        $category = FinanceAssetCategory::findOrFail($data['category_id']);
        $policy = ! empty($data['policy_version_id']) ? FinanceAssetPolicyVersion::where('category_id', $category->id)->findOrFail($data['policy_version_id']) : null;
        if ($policy && $policy->status !== 'active') {
            throw ValidationException::withMessages(['policy_version_id' => 'Only an active asset policy can be selected for an asset.']);
        }
        $cost = $this->money->normalize($data['acquisition_cost'] ?? '0');

        return FinanceFixedAsset::create([
            'asset_code' => strtoupper($data['asset_code']),
            'qr_token' => 'asset_'.Str::lower(Str::random(32)),
            'category_id' => $category->id,
            'policy_version_id' => $policy?->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'legal_owner' => $data['legal_owner'] ?? null,
            'legal_entity' => $data['legal_entity'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'purchase_order_reference' => $data['purchase_order_reference'] ?? null,
            'supplier_bill_reference' => $data['supplier_bill_reference'] ?? null,
            'acquisition_date' => $data['acquisition_date'] ?? null,
            'acquisition_cost' => $cost,
            'capitalized_cost' => '0.00',
            'currency' => strtoupper($data['currency']),
            'useful_life_months' => $policy?->useful_life_months ?? $category->default_useful_life_months,
            'residual_value' => $policy?->residual_value ?? $category->default_residual_value,
            'depreciation_method' => $policy?->depreciation_method ?? $category->default_depreciation_method,
            'operational_status' => 'draft',
            'accounting_status' => 'not_recognized',
            'created_by' => $userId,
        ]);
    }

    public function capitalizeAsset(FinanceFixedAsset $asset, array $data, int $userId): FinanceFixedAsset
    {
        if ($asset->accounting_status === 'capitalized') {
            return $asset->fresh(['category', 'policyVersion']);
        }
        $threshold = (string) ($asset->category?->capitalization_threshold ?? '0');
        $cost = $this->money->normalize($data['capitalized_cost'] ?? (string) $asset->acquisition_cost);
        if ($this->money->compare($cost, $threshold) < 0) {
            throw ValidationException::withMessages(['capitalized_cost' => 'The amount is below the configured capitalization threshold.']);
        }
        if ($this->money->compare($cost, (string) $asset->acquisition_cost) > 0) {
            throw ValidationException::withMessages(['capitalized_cost' => 'Capitalized cost cannot exceed acquisition cost in this foundation.']);
        }
        if (! $asset->policy_version_id || $asset->policyVersion?->status !== 'active') {
            throw ValidationException::withMessages(['policy_version_id' => 'An active approved asset policy is required before capitalization.']);
        }
        $asset->update([
            'capitalized_cost' => $cost,
            'available_for_use_date' => $data['available_for_use_date'],
            'operational_status' => 'available',
            'accounting_status' => 'capitalized',
            'capitalization_reference' => $data['capitalization_reference'],
            'capitalization_evidence_reference' => $data['evidence_reference'] ?? null,
            'capitalized_by' => $userId,
            'capitalized_at' => now(),
        ]);

        return $asset->fresh(['category', 'policyVersion']);
    }

    public function depreciationSchedule(FinanceFixedAsset $asset, ?int $limit = null): array
    {
        if ($asset->accounting_status !== 'capitalized') {
            throw ValidationException::withMessages(['asset' => 'Only capitalized assets have a depreciation schedule.']);
        }
        $life = (int) $asset->useful_life_months;
        if ($life < 1 || ! $asset->available_for_use_date) {
            throw ValidationException::withMessages(['useful_life_months' => 'A positive useful life and available-for-use date are required.']);
        }
        if ($asset->depreciation_method !== 'straight_line') {
            throw ValidationException::withMessages(['depreciation_method' => 'Only straight-line preview is enabled in this foundation.']);
        }
        $cost = $this->money->normalize((string) $asset->capitalized_cost);
        $residual = $this->money->normalize((string) $asset->residual_value);
        $depreciable = $this->money->compare($cost, $residual) > 0 ? $this->money->subtract($cost, $residual) : '0.00';
        $monthly = $this->money->multiply($depreciable, bcdiv('1', (string) $life, 12));
        $rows = [];
        $opening = $cost;
        $start = Carbon::parse($asset->available_for_use_date)->startOfMonth();
        $rowLimit = min($limit ?? $life, $life);
        for ($index = 0; $index < $rowLimit; $index++) {
            $periodStart = $start->copy()->addMonths($index);
            $amount = $index === $life - 1 ? $this->money->subtract($opening, $residual) : $monthly;
            if ($this->money->compare($amount, $this->money->subtract($opening, $residual)) > 0) {
                $amount = $this->money->subtract($opening, $residual);
            }
            $closing = $this->money->subtract($opening, $amount);
            $rows[] = [
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodStart->copy()->endOfMonth()->toDateString(),
                'opening_carrying_amount' => $opening,
                'depreciation_amount' => $amount,
                'closing_carrying_amount' => $closing,
                'policy_version_id' => $asset->policy_version_id,
            ];
            $opening = $closing;
        }

        return [
            'asset_id' => $asset->id,
            'currency' => $asset->currency,
            'method' => $asset->depreciation_method,
            'useful_life_months' => $life,
            'depreciable_amount' => $depreciable,
            'monthly_amount' => $monthly,
            'rows' => $rows,
            'posting_boundary' => 'Preview only: no depreciation journal is posted by this milestone.',
        ];
    }

    public function prepareDepreciation(FinanceFixedAsset $asset, array $data, int $userId): FinanceAssetDepreciationOccurrence
    {
        $schedule = $this->depreciationSchedule($asset, $asset->useful_life_months);
        $row = collect($schedule['rows'])->firstWhere('period_start', Carbon::parse($data['period_start'])->toDateString());
        if (! $row) {
            throw ValidationException::withMessages(['period_start' => 'The selected period is outside the asset schedule.']);
        }
        $key = $data['idempotency_key'] ?? 'asset-depreciation-'.$asset->id.'-'.$row['period_start'];

        return FinanceAssetDepreciationOccurrence::firstOrCreate(['idempotency_key' => $key], [
            'asset_id' => $asset->id,
            'period_start' => $row['period_start'],
            'period_end' => $row['period_end'],
            'opening_carrying_amount' => $row['opening_carrying_amount'],
            'depreciation_amount' => $row['depreciation_amount'],
            'closing_carrying_amount' => $row['closing_carrying_amount'],
            'calculation_snapshot' => $row + ['method' => $schedule['method'], 'currency' => $asset->currency],
            'status' => 'prepared',
            'prepared_by' => $userId,
        ]);
    }

    public function assignAsset(FinanceFixedAsset $asset, array $data, int $userId): FinanceAssetAssignment
    {
        if ($asset->assignments()->whereNull('returned_at')->exists()) {
            throw ValidationException::withMessages(['asset' => 'This asset already has an active custody assignment.']);
        }
        $assignment = $asset->assignments()->create([
            'custodian_id' => $data['custodian_id'] ?? null,
            'department' => $data['department'] ?? null,
            'location' => $data['location'] ?? null,
            'assigned_at' => $data['assigned_at'] ?? now()->toDateString(),
            'expected_return_at' => $data['expected_return_at'] ?? null,
            'condition_at_checkout' => $data['condition_at_checkout'] ?? $asset->physical_condition,
            'acknowledgment_reference' => $data['acknowledgment_reference'] ?? null,
            'created_by' => $userId,
        ]);
        $asset->update(['custodian_id' => $data['custodian_id'] ?? null, 'department' => $data['department'] ?? $asset->department, 'location' => $data['location'] ?? $asset->location, 'operational_status' => 'in_use']);

        return $assignment->fresh(['asset', 'custodian']);
    }

    public function returnAsset(FinanceAssetAssignment $assignment, array $data): FinanceAssetAssignment
    {
        if ($assignment->returned_at) {
            return $assignment->fresh(['asset', 'custodian']);
        }
        $assignment->update(['returned_at' => $data['returned_at'] ?? now()->toDateString(), 'condition_at_return' => $data['condition_at_return'] ?? null]);
        $assignment->asset()->update(['custodian_id' => null, 'operational_status' => 'available']);

        return $assignment->fresh(['asset', 'custodian']);
    }

    public function createInventoryItem(array $data, int $userId): FinanceInventoryItem
    {
        return FinanceInventoryItem::create([
            'sku' => strtoupper($data['sku']),
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'unit_of_measure' => $data['unit_of_measure'] ?? 'unit',
            'tracking_method' => $data['tracking_method'] ?? 'none',
            'valuation_method' => $data['valuation_method'] ?? 'fifo',
            'reorder_level' => $data['reorder_level'] ?? 0,
            'safety_stock' => $data['safety_stock'] ?? 0,
            'legal_owner' => $data['legal_owner'] ?? null,
            'created_by' => $userId,
        ]);
    }

    public function createWarehouse(array $data, int $userId): FinanceInventoryWarehouse
    {
        return FinanceInventoryWarehouse::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'legal_entity' => $data['legal_entity'] ?? null,
            'branch' => $data['branch'] ?? null,
            'created_by' => $userId,
        ]);
    }

    public function receiveInventory(array $data, int $userId): FinanceInventoryMovement
    {
        return DB::transaction(function () use ($data, $userId): FinanceInventoryMovement {
            $existing = FinanceInventoryMovement::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load(['item', 'warehouse', 'valuationLayers']);
            }
            $item = FinanceInventoryItem::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            FinanceInventoryWarehouse::whereKey($data['warehouse_id'])->where('status', 'active')->firstOrFail();
            $quantity = $this->decimal($data['quantity']);
            if (bccomp($quantity, '0', 8) <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
            }
            $unitCost = $this->decimal($data['unit_cost'] ?? '0');
            if (bccomp($unitCost, '0', 8) < 0) {
                throw ValidationException::withMessages(['unit_cost' => 'Unit cost cannot be negative.']);
            }
            $total = $this->money->multiply($quantity, $unitCost);
            $movement = FinanceInventoryMovement::create([
                'item_id' => $item->id, 'warehouse_id' => $data['warehouse_id'], 'movement_type' => 'receipt',
                'quantity' => $quantity, 'unit_cost' => $unitCost, 'total_cost' => $total, 'currency' => strtoupper($data['currency']),
                'source_type' => $data['source_type'] ?? null, 'source_id' => $data['source_id'] ?? null,
                'idempotency_key' => $data['idempotency_key'], 'occurred_at' => $data['occurred_at'] ?? now()->toDateString(),
                'status' => 'posted', 'created_by' => $userId,
            ]);
            $movement->valuationLayers()->create([
                'item_id' => $item->id, 'warehouse_id' => $data['warehouse_id'], 'quantity_received' => $quantity,
                'quantity_remaining' => $quantity, 'unit_cost' => $unitCost, 'currency' => strtoupper($data['currency']),
                'received_at' => $data['occurred_at'] ?? now()->toDateString(),
            ]);

            return $movement->load(['item', 'warehouse', 'valuationLayers']);
        });
    }

    public function issueInventory(array $data, int $userId): FinanceInventoryMovement
    {
        return DB::transaction(function () use ($data, $userId): FinanceInventoryMovement {
            $existing = FinanceInventoryMovement::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load(['item', 'warehouse']);
            }
            $item = FinanceInventoryItem::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            FinanceInventoryWarehouse::whereKey($data['warehouse_id'])->where('status', 'active')->firstOrFail();
            $quantity = $this->decimal($data['quantity']);
            if (bccomp($quantity, '0', 8) <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
            }
            $layers = FinanceInventoryValuationLayer::where('item_id', $item->id)->where('warehouse_id', $data['warehouse_id'])->where('quantity_remaining', '>', 0)->orderBy('received_at')->orderBy('id')->lockForUpdate()->get();
            $available = '0';
            foreach ($layers as $layer) $available = bcadd($available, (string) $layer->quantity_remaining, 8);
            if (bccomp($available, $quantity, 8) < 0) {
                throw ValidationException::withMessages(['quantity' => 'The issue would create negative available inventory.']);
            }

            $remaining = $quantity;
            $average = null;
            if ($item->valuation_method === 'weighted_average') {
                $value = '0';
                foreach ($layers as $layer) $value = bcadd($value, bcmul((string) $layer->quantity_remaining, (string) $layer->unit_cost, 8), 8);
                $average = bcdiv($value, $available, 8);
            }
            $allocations = [];
            $total = '0';
            foreach ($layers as $layer) {
                if (bccomp($remaining, '0', 8) <= 0) break;
                $taken = bccomp((string) $layer->quantity_remaining, $remaining, 8) <= 0 ? (string) $layer->quantity_remaining : $remaining;
                $unitCost = $average ?? (string) $layer->unit_cost;
                $lineTotal = bcmul($taken, $unitCost, 8);
                $allocations[] = ['layer_id' => $layer->id, 'quantity' => $taken, 'unit_cost' => $unitCost, 'total_cost' => $this->money->round($lineTotal, 2)];
                $total = bcadd($total, $lineTotal, 8);
                $layer->update(['quantity_remaining' => bcsub((string) $layer->quantity_remaining, $taken, 8)]);
                $remaining = bcsub($remaining, $taken, 8);
            }
            $total = $this->money->round($total, 2);
            $unitCost = $this->money->normalize(bcdiv($total, $quantity, 8));
            if ($item->valuation_method === 'weighted_average') {
                $remainingQty = bcsub($available, $quantity, 8);
                if (bccomp($remainingQty, '0', 8) > 0) {
                    $remainingValue = bcsub($value, bcmul($total, '1', 8), 8);
                    $remainingUnitCost = bcdiv($remainingValue, $remainingQty, 8);
                    FinanceInventoryValuationLayer::where('item_id', $item->id)->where('warehouse_id', $data['warehouse_id'])->where('quantity_remaining', '>', 0)->update(['unit_cost' => $remainingUnitCost]);
                }
            }
            $movement = FinanceInventoryMovement::create([
                'item_id' => $item->id, 'warehouse_id' => $data['warehouse_id'], 'movement_type' => 'issue',
                'quantity' => $quantity, 'unit_cost' => $unitCost, 'total_cost' => $total, 'currency' => strtoupper($data['currency']),
                'source_type' => $data['source_type'] ?? null, 'source_id' => $data['source_id'] ?? null,
                'idempotency_key' => $data['idempotency_key'], 'valuation_snapshot' => ['method' => $item->valuation_method, 'allocations' => $allocations],
                'occurred_at' => $data['occurred_at'] ?? now()->toDateString(), 'status' => 'posted', 'created_by' => $userId,
            ]);

            return $movement->load(['item', 'warehouse']);
        });
    }

    public function dashboard(): array
    {
        $assets = FinanceFixedAsset::query()->where('accounting_status', 'capitalized')->get();
        $inventory = FinanceInventoryValuationLayer::query()->where('quantity_remaining', '>', 0)->get();
        $assetByCurrency = [];
        foreach ($assets as $asset) {
            $assetByCurrency[$asset->currency] ??= ['gross_cost' => '0.00', 'accumulated_depreciation' => '0.00', 'accumulated_impairment' => '0.00', 'net_carrying_amount' => '0.00'];
            $assetByCurrency[$asset->currency]['gross_cost'] = $this->money->add($assetByCurrency[$asset->currency]['gross_cost'], (string) $asset->capitalized_cost);
            $assetByCurrency[$asset->currency]['accumulated_depreciation'] = $this->money->add($assetByCurrency[$asset->currency]['accumulated_depreciation'], (string) $asset->accumulated_depreciation);
            $assetByCurrency[$asset->currency]['accumulated_impairment'] = $this->money->add($assetByCurrency[$asset->currency]['accumulated_impairment'], (string) $asset->accumulated_impairment);
            $assetByCurrency[$asset->currency]['net_carrying_amount'] = $this->money->subtract($assetByCurrency[$asset->currency]['gross_cost'], $this->money->add($assetByCurrency[$asset->currency]['accumulated_depreciation'], $assetByCurrency[$asset->currency]['accumulated_impairment']));
        }
        $inventoryByCurrency = [];
        foreach ($inventory as $layer) {
            $inventoryByCurrency[$layer->currency] ??= ['quantity' => '0.00000000', 'carrying_value' => '0.00'];
            $inventoryByCurrency[$layer->currency]['quantity'] = bcadd($inventoryByCurrency[$layer->currency]['quantity'], (string) $layer->quantity_remaining, 8);
            $inventoryByCurrency[$layer->currency]['carrying_value'] = $this->money->add($inventoryByCurrency[$layer->currency]['carrying_value'], $this->money->multiply((string) $layer->quantity_remaining, (string) $layer->unit_cost));
        }

        return [
            'metrics' => [
                'registered_assets' => FinanceFixedAsset::count(),
                'assets_in_use' => FinanceFixedAsset::where('operational_status', 'in_use')->count(),
                'available_assets' => FinanceFixedAsset::where('operational_status', 'available')->count(),
                'assigned_assets' => FinanceAssetAssignment::whereNull('returned_at')->count(),
                'assets_under_maintenance' => FinanceFixedAsset::where('operational_status', 'under_maintenance')->count(),
                'assets_awaiting_verification' => null,
                'gross_asset_cost' => $assetByCurrency ?: null,
                'accumulated_depreciation' => $assetByCurrency ? array_map(fn (array $row): string => $row['accumulated_depreciation'], $assetByCurrency) : null,
                'net_carrying_amount' => $assetByCurrency ? array_map(fn (array $row): string => $row['net_carrying_amount'], $assetByCurrency) : null,
                'inventory_carrying_value' => $inventoryByCurrency ?: null,
                'current_period_depreciation' => null,
                'pending_disposal_approvals' => null,
            ],
            'assets_by_currency' => $assetByCurrency,
            'inventory_by_currency' => $inventoryByCurrency,
            'data_quality' => [
                'asset_amounts' => $assets->isEmpty() ? 'Unavailable: no capitalized asset records exist.' : 'Derived from capitalized asset register records; no GL reconciliation is inferred.',
                'inventory_amounts' => $inventory->isEmpty() ? 'Unavailable: no posted inventory receipts remain in valuation layers.' : 'Derived from immutable valuation layers; supplier bills and GL control accounts are not inferred.',
                'depreciation' => 'Scheduled depreciation posting is disabled in this milestone.',
                'verification' => 'Physical verification campaigns are not implemented in this milestone.',
            ],
        ];
    }

    private function decimal(string|int|float $value): string
    {
        if (! is_numeric((string) $value)) {
            throw ValidationException::withMessages(['quantity' => 'Decimal values must be numeric.']);
        }

        return bcadd((string) $value, '0', 8);
    }
}
