<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FinanceAssetAssignment;
use App\Models\FinanceAssetCategory;
use App\Models\FinanceAssetDepreciationOccurrence;
use App\Models\FinanceAssetPolicyVersion;
use App\Models\FinanceFixedAsset;
use App\Models\FinanceInventoryItem;
use App\Models\FinanceInventoryMovement;
use App\Models\FinanceInventoryWarehouse;
use App\Services\FinanceAssetInventoryService;
use Illuminate\Http\Request;

class AdminFinanceAssetController extends Controller
{
    public function __construct(private readonly FinanceAssetInventoryService $service) {}

    public function assetDashboard()
    {
        return response()->json(['data' => $this->service->dashboard()]);
    }

    public function categories(Request $request)
    {
        return response()->json(['data' => FinanceAssetCategory::with('policyVersions')->orderBy('code')->paginate($this->perPage($request))]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:40|unique:finance_asset_categories,code',
            'name' => 'required|string|max:180',
            'classification' => 'nullable|in:tangible,intangible,capital_work_in_progress',
            'capitalization_threshold' => 'nullable|numeric|min:0',
            'default_useful_life_months' => 'nullable|integer|min:1|max:1200',
            'default_residual_value' => 'nullable|numeric|min:0',
            'default_depreciation_method' => 'nullable|in:straight_line',
            'period_convention' => 'nullable|in:full_month,prorated',
            'effective_from' => 'nullable|date',
            'asset_account_id' => 'nullable|exists:finance_accounting_accounts,id',
            'accumulated_depreciation_account_id' => 'nullable|exists:finance_accounting_accounts,id',
            'depreciation_expense_account_id' => 'nullable|exists:finance_accounting_accounts,id',
        ]);

        return response()->json(['data' => $this->service->createCategory($data, (int) $request->user()->id)], 201);
    }

    public function storePolicyVersion(Request $request, int $categoryId)
    {
        $data = $request->validate([
            'depreciation_method' => 'required|in:straight_line',
            'useful_life_months' => 'required|integer|min:1|max:1200',
            'residual_value' => 'nullable|numeric|min:0',
            'period_convention' => 'nullable|in:full_month,prorated',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
        ]);

        return response()->json(['data' => $this->service->createPolicyVersion(FinanceAssetCategory::findOrFail($categoryId), $data, (int) $request->user()->id)], 201);
    }

    public function approvePolicyVersion(Request $request, int $id)
    {
        return response()->json(['data' => $this->service->approvePolicyVersion(FinanceAssetPolicyVersion::findOrFail($id), (int) $request->user()->id)]);
    }

    public function activatePolicyVersion(int $id)
    {
        return response()->json(['data' => $this->service->activatePolicyVersion(FinanceAssetPolicyVersion::findOrFail($id))]);
    }

    public function assets(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:120', 'status' => 'nullable|string|max:50', 'category_id' => 'nullable|exists:finance_asset_categories,id', 'per_page' => 'nullable|integer|min:1|max:100']);
        $assets = FinanceFixedAsset::with(['category', 'policyVersion', 'custodian'])
            ->when(! empty($data['search']), fn ($query) => $query->where(function ($nested) use ($data): void {
                $term = '%'.$data['search'].'%';
                $nested->where('asset_code', 'like', $term)->orWhere('name', 'like', $term)->orWhere('serial_number', 'like', $term);
            }))
            ->when(isset($data['status']), fn ($query) => $query->where('operational_status', $data['status']))
            ->when(isset($data['category_id']), fn ($query) => $query->where('category_id', $data['category_id']))
            ->latest('id')->paginate($data['per_page'] ?? 25);

        return response()->json(['data' => $assets]);
    }

    public function storeAsset(Request $request)
    {
        $data = $request->validate([
            'asset_code' => 'required|string|max:80|unique:finance_fixed_assets,asset_code',
            'category_id' => 'required|exists:finance_asset_categories,id',
            'policy_version_id' => 'nullable|exists:finance_asset_policy_versions,id',
            'name' => 'required|string|max:180',
            'description' => 'nullable|string|max:10000',
            'brand' => 'nullable|string|max:120',
            'model' => 'nullable|string|max:120',
            'serial_number' => 'nullable|string|max:180',
            'legal_owner' => 'nullable|string|max:180',
            'legal_entity' => 'nullable|string|max:180',
            'supplier_id' => 'nullable|exists:finance_vendors,id',
            'purchase_order_reference' => 'nullable|string|max:120',
            'supplier_bill_reference' => 'nullable|string|max:120',
            'acquisition_date' => 'nullable|date',
            'acquisition_cost' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
        ]);

        return response()->json(['data' => $this->service->createAsset($data, (int) $request->user()->id)], 201);
    }

    public function showAsset(int $id)
    {
        return response()->json(['data' => FinanceFixedAsset::with(['category', 'policyVersion', 'custodian', 'assignments.custodian', 'depreciationOccurrences'])->findOrFail($id)]);
    }

    public function capitalizeAsset(Request $request, int $id)
    {
        $data = $request->validate(['capitalized_cost' => 'nullable|numeric|min:0', 'available_for_use_date' => 'required|date', 'capitalization_reference' => 'required|string|max:160', 'evidence_reference' => 'nullable|string|max:255']);
        return response()->json(['data' => $this->service->capitalizeAsset(FinanceFixedAsset::with(['category', 'policyVersion'])->findOrFail($id), $data, (int) $request->user()->id)]);
    }

    public function depreciation(int $id)
    {
        return response()->json(['data' => $this->service->depreciationSchedule(FinanceFixedAsset::with('policyVersion')->findOrFail($id))]);
    }

    public function depreciationSchedules(Request $request)
    {
        $perPage = $this->perPage($request);
        $assets = FinanceFixedAsset::with(['category', 'policyVersion'])
            ->where('accounting_status', 'capitalized')
            ->latest('id')
            ->paginate($perPage);

        $assets->setCollection($assets->getCollection()->map(function (FinanceFixedAsset $asset): array {
            $schedule = $this->service->depreciationSchedule($asset);

            return [
                'asset_id' => $asset->id,
                'asset_code' => $asset->asset_code,
                'asset_name' => $asset->name,
                'category' => $asset->category?->name,
                'currency' => $schedule['currency'],
                'method' => $schedule['method'],
                'useful_life_months' => $schedule['useful_life_months'],
                'depreciable_amount' => $schedule['depreciable_amount'],
                'monthly_amount' => $schedule['monthly_amount'],
                'scheduled_periods' => count($schedule['rows']),
                'posting_boundary' => $schedule['posting_boundary'],
            ];
        }));

        return response()->json(['data' => $assets]);
    }

    public function prepareDepreciation(Request $request, int $id)
    {
        $data = $request->validate(['period_start' => 'required|date', 'idempotency_key' => 'nullable|string|max:180']);
        return response()->json(['data' => $this->service->prepareDepreciation(FinanceFixedAsset::findOrFail($id), $data, (int) $request->user()->id)], 201);
    }

    public function assignments(Request $request)
    {
        return response()->json(['data' => FinanceAssetAssignment::with(['asset', 'custodian'])->latest('id')->paginate($this->perPage($request))]);
    }

    public function assign(Request $request, int $id)
    {
        $data = $request->validate(['custodian_id' => 'nullable|exists:users,id', 'department' => 'nullable|string|max:160', 'location' => 'nullable|string|max:160', 'assigned_at' => 'nullable|date', 'expected_return_at' => 'nullable|date|after_or_equal:assigned_at', 'condition_at_checkout' => 'nullable|string|max:80', 'acknowledgment_reference' => 'nullable|string|max:180']);
        return response()->json(['data' => $this->service->assignAsset(FinanceFixedAsset::findOrFail($id), $data, (int) $request->user()->id)], 201);
    }

    public function returnAsset(Request $request, int $assignmentId)
    {
        $data = $request->validate(['returned_at' => 'nullable|date', 'condition_at_return' => 'nullable|string|max:80']);
        return response()->json(['data' => $this->service->returnAsset(FinanceAssetAssignment::findOrFail($assignmentId), $data)]);
    }

    public function inventoryDashboard()
    {
        return response()->json(['data' => $this->service->dashboard()]);
    }

    public function inventoryItems(Request $request)
    {
        return response()->json(['data' => FinanceInventoryItem::withCount('movements')->orderBy('sku')->paginate($this->perPage($request))]);
    }

    public function storeInventoryItem(Request $request)
    {
        $data = $request->validate(['sku' => 'required|string|max:80|unique:finance_inventory_items,sku', 'name' => 'required|string|max:180', 'category' => 'nullable|string|max:120', 'description' => 'nullable|string|max:10000', 'barcode' => 'nullable|string|max:120|unique:finance_inventory_items,barcode', 'unit_of_measure' => 'nullable|string|max:30', 'tracking_method' => 'nullable|in:none,batch,serial', 'valuation_method' => 'nullable|in:fifo,weighted_average', 'reorder_level' => 'nullable|numeric|min:0', 'safety_stock' => 'nullable|numeric|min:0', 'legal_owner' => 'nullable|string|max:180']);
        return response()->json(['data' => $this->service->createInventoryItem($data, (int) $request->user()->id)], 201);
    }

    public function warehouses(Request $request)
    {
        return response()->json(['data' => FinanceInventoryWarehouse::orderBy('code')->paginate($this->perPage($request))]);
    }

    public function storeWarehouse(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:40|unique:finance_inventory_warehouses,code', 'name' => 'required|string|max:180', 'legal_entity' => 'nullable|string|max:180', 'branch' => 'nullable|string|max:180']);
        return response()->json(['data' => $this->service->createWarehouse($data, (int) $request->user()->id)], 201);
    }

    public function movements(Request $request)
    {
        return response()->json(['data' => FinanceInventoryMovement::with(['item', 'warehouse'])->latest('occurred_at')->latest('id')->paginate($this->perPage($request))]);
    }

    public function receiveInventory(Request $request)
    {
        $data = $request->validate(['item_id' => 'required|exists:finance_inventory_items,id', 'warehouse_id' => 'required|exists:finance_inventory_warehouses,id', 'quantity' => 'required|numeric|min:0.00000001', 'unit_cost' => 'required|numeric|min:0', 'currency' => 'required|string|size:3', 'source_type' => 'nullable|string|max:120', 'source_id' => 'nullable|integer', 'idempotency_key' => 'required|string|max:180', 'occurred_at' => 'nullable|date']);
        return response()->json(['data' => $this->service->receiveInventory($data, (int) $request->user()->id)], 201);
    }

    public function issueInventory(Request $request)
    {
        $data = $request->validate(['item_id' => 'required|exists:finance_inventory_items,id', 'warehouse_id' => 'required|exists:finance_inventory_warehouses,id', 'quantity' => 'required|numeric|min:0.00000001', 'currency' => 'required|string|size:3', 'source_type' => 'nullable|string|max:120', 'source_id' => 'nullable|integer', 'idempotency_key' => 'required|string|max:180', 'occurred_at' => 'nullable|date']);
        return response()->json(['data' => $this->service->issueInventory($data, (int) $request->user()->id)], 201);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 1), 100);
    }
}
