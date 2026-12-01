<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommerceLoyaltyProgram;
use App\Models\CommercePointsLedger;
use App\Models\CommerceProductObservation;
use App\Models\CommercePromotionDraft;
use App\Models\CommerceProviderDefinition;
use App\Models\CommerceStore;
use App\Models\CommerceSyncRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCommerceController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json(['data' => [
            'providers' => CommerceProviderDefinition::count(), 'stores' => CommerceStore::count(),
            'verified_stores' => CommerceStore::where('status', 'verified')->count(),
            'product_observations' => CommerceProductObservation::count(),
            'pending_syncs' => CommerceSyncRun::whereIn('status', ['pending', 'configuration_required'])->count(),
            'loyalty_programs' => CommerceLoyaltyProgram::count(),
            'promotion_drafts' => CommercePromotionDraft::count(),
        ]]);
    }

    public function providers(): JsonResponse { return response()->json(['data' => CommerceProviderDefinition::orderBy('name')->get()]); }
    public function stores(): JsonResponse { return response()->json(['data' => CommerceStore::with('provider')->latest()->paginate(50)]); }

    public function storeStore(Request $request): JsonResponse
    {
        $data = $request->validate(['provider_definition_id' => ['required', 'exists:commerce_provider_definitions,id'], 'client_id' => ['nullable', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'store_url' => ['nullable', 'url:http,https'], 'external_store_id' => ['nullable', 'string', 'max:255'], 'currency' => ['nullable', 'string', 'size:3'], 'timezone' => ['nullable', 'timezone']]);
        $store = CommerceStore::firstOrCreate(['provider_definition_id' => $data['provider_definition_id'], 'client_id' => $data['client_id'] ?? null, 'external_store_id' => $data['external_store_id'] ?? null], $data + ['status' => 'verification_required']);
        return response()->json(['data' => $store->load('provider'), 'message' => 'Store saved as verification_required; no credential was stored.'], $store->wasRecentlyCreated ? 201 : 200);
    }

    public function verifyStore(int $store): JsonResponse
    {
        $record = CommerceStore::findOrFail($store);
        return response()->json(['data' => ['status' => 'configuration_required', 'store' => $record, 'message' => 'An official adapter, credential/OAuth validation, and approved scopes are required. No external request was made.']], 422);
    }

    public function syncStore(int $store): JsonResponse
    {
        $record = CommerceStore::findOrFail($store);
        $run = CommerceSyncRun::create(['commerce_store_id' => $record->id, 'resource' => 'catalog', 'status' => 'configuration_required', 'error' => 'Provider adapter and credentials are not configured; no external request was made.']);
        return response()->json(['data' => $run], 422);
    }

    public function products(Request $request): JsonResponse { return response()->json(['data' => CommerceProductObservation::with('store')->latest('observed_at')->paginate(50)]); }
    public function storeProduct(Request $request): JsonResponse
    {
        $data = $request->validate(['commerce_store_id' => ['required', 'exists:commerce_stores,id'], 'external_product_id' => ['required', 'string', 'max:255'], 'sku' => ['nullable', 'string', 'max:255'], 'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'category' => ['nullable', 'string', 'max:255'], 'currency' => ['nullable', 'string', 'size:3'], 'price' => ['nullable', 'numeric', 'min:0'], 'availability' => ['nullable', 'string', 'max:80'], 'source' => ['nullable', 'in:provider,manual,csv'], 'payload_metadata' => ['nullable', 'array']]);
        $product = CommerceProductObservation::updateOrCreate(['commerce_store_id' => $data['commerce_store_id'], 'external_product_id' => $data['external_product_id']], $data + ['status' => 'unverified', 'observed_at' => now()]);
        return response()->json(['data' => $product, 'message' => 'Observation stored separately from authoritative finance orders.'], $product->wasRecentlyCreated ? 201 : 200);
    }

    public function loyalty(): JsonResponse { return response()->json(['data' => CommerceLoyaltyProgram::withCount('ledger')->latest()->paginate(50)]); }
    public function storeLoyalty(Request $request): JsonResponse
    {
        $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'points_currency' => ['nullable', 'string', 'max:40'], 'redemption_value' => ['nullable', 'numeric', 'min:0']]);
        return response()->json(['data' => CommerceLoyaltyProgram::create($data + ['status' => 'draft', 'approval_status' => 'not_submitted'])], 201);
    }
    public function addPoints(Request $request, int $program): JsonResponse
    {
        CommerceLoyaltyProgram::findOrFail($program);
        $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'customer_reference' => ['required', 'string', 'max:255'], 'points' => ['required', 'integer'], 'entry_type' => ['required', 'string', 'max:80'], 'idempotency_key' => ['required', 'string', 'max:255'], 'reason' => ['nullable', 'string'], 'metadata' => ['nullable', 'array']]);
        $entry = CommercePointsLedger::firstOrCreate(['idempotency_key' => $data['idempotency_key']], $data + ['loyalty_program_id' => $program, 'status' => 'pending']);
        return response()->json(['data' => $entry, 'message' => 'Ledger entry remains pending until loyalty policy and financial reconciliation are approved.'], $entry->wasRecentlyCreated ? 201 : 200);
    }

    public function promotions(): JsonResponse { return response()->json(['data' => CommercePromotionDraft::with('store')->latest()->paginate(50)]); }
    public function storePromotion(Request $request): JsonResponse
    {
        $data = $request->validate(['commerce_store_id' => ['nullable', 'exists:commerce_stores,id'], 'client_id' => ['nullable', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'promotion_type' => ['required', 'string', 'max:80'], 'rules' => ['nullable', 'array']]);
        return response()->json(['data' => CommercePromotionDraft::create($data + ['status' => 'draft', 'approval_status' => 'not_submitted'])], 201);
    }
    public function submitPromotion(int $promotion): JsonResponse
    {
        $draft = CommercePromotionDraft::findOrFail($promotion);
        $draft->update(['status' => 'pending_approval', 'approval_status' => 'pending']);
        return response()->json(['data' => $draft->fresh()]);
    }
    public function publishPromotion(int $promotion): JsonResponse
    {
        $draft = CommercePromotionDraft::findOrFail($promotion);
        if ($draft->approval_status !== 'approved') return response()->json(['status' => 'approval_required', 'message' => 'Promotion publication is blocked until approval is recorded.'], 422);
        return response()->json(['status' => 'configuration_required', 'message' => 'A verified provider adapter is required before external promotion mutation. No mutation was made.'], 422);
    }
}
