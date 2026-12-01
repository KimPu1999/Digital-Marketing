<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceSubscription;
use App\Models\Service;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminServiceAssignmentController extends Controller
{
    public function clients(Request $request): mixed
    {
        $query = Client::query()->with('user:id,name,email')->latest();
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($builder) => $builder->where('full_name', 'like', $term)->orWhere('identifier', 'like', $term)->orWhere('email', 'like', $term));
        }

        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 100), 1), 100))]);
    }

    public function index(Request $request): mixed
    {
        $query = FinanceSubscription::query()->with(['items.service', 'items.package'])->whereNotNull('client_id')->latest();
        if ($request->filled('client_id')) $query->where('client_id', $request->integer('client_id'));
        if ($request->filled('client_visible')) $query->where('client_visible', $request->boolean('client_visible'));
        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 20), 1), 100))]);
    }

    public function store(Request $request): mixed
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_frequency' => ['required', 'in:one_time,monthly,annual'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['sometimes', 'in:pending,active,trialing,paused,completed,cancelled'],
            'client_visible' => ['sometimes', 'boolean'],
            'client_note' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:160'],
        ]);

        $client = Client::findOrFail($data['client_id']);
        $service = Service::findOrFail($data['service_id']);
        abort_if($service->status === 'archived', 422, 'Archived services cannot be assigned.');
        $externalId = 'service-assignment:'.hash('sha256', $data['idempotency_key']);

        $subscription = DB::transaction(function () use ($data, $client, $service, $externalId): FinanceSubscription {
            $existing = FinanceSubscription::where('external_id', $externalId)->first();
            if ($existing) return $existing->load(['items.service', 'items.package']);

            $duplicate = FinanceSubscription::query()->where('client_id', $client->id)->whereIn('status', ['pending', 'active', 'trialing', 'paused'])->whereHas('items', fn ($query) => $query->where('service_id', $service->id))->lockForUpdate()->first();
            abort_if($duplicate, 409, 'This service is already assigned to the client.');
            $subscription = FinanceSubscription::create([
                'number' => 'SUB-'.now()->format('Ymd').'-'.Str::upper(Str::random(7)),
                'client_id' => $client->id,
                'user_id' => $client->user_id,
                'package_id' => $data['package_id'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'currency' => strtoupper($data['currency']),
                'amount' => $data['amount'],
                'billing_frequency' => $data['billing_frequency'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'client_visible' => $data['client_visible'] ?? false,
                'external_id' => $externalId,
                'metadata' => ['client_note' => $data['client_note'] ?? null, 'assigned_service_id' => $service->id],
            ]);
            $subscription->items()->create(['service_id' => $service->id, 'package_id' => $data['package_id'] ?? null, 'description' => $service->title, 'quantity' => 1, 'unit_price' => $data['amount']]);
            return $subscription->load(['items.service', 'items.package']);
        });

        app(SecurityAuditService::class)->event($request, 'client_service.assignment.created', 'warning', null, ['subscription_id' => $subscription->id, 'client_id' => $client->id, 'service_id' => $service->id, 'client_visible' => $subscription->client_visible]);
        return response()->json(['data' => $subscription], $subscription->wasRecentlyCreated ? 201 : 200);
    }

    public function visibility(Request $request, int $subscription): mixed
    {
        $data = $request->validate(['client_visible' => ['required', 'boolean']]);
        $record = FinanceSubscription::whereNotNull('client_id')->findOrFail($subscription);
        $record->update(['client_visible' => $data['client_visible']]);
        app(SecurityAuditService::class)->event($request, 'client_service.visibility.updated', 'warning', null, ['subscription_id' => $record->id, 'client_visible' => $record->client_visible]);
        return response()->json(['data' => $record->fresh(['items.service', 'items.package'])]);
    }
}
