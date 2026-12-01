<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FinanceEntityMembership;
use App\Models\FinanceExchangeRate;
use App\Models\FinanceGroupAccountMapping;
use App\Models\FinanceIntercompanyAgreement;
use App\Models\FinanceIntercompanyTransaction;
use App\Models\FinanceLegalEntity;
use App\Models\FinanceOwnershipRelationship;
use App\Services\FinanceMultiEntityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminFinanceMultiEntityController extends Controller
{
    public function __construct(private readonly FinanceMultiEntityService $service) {}

    public function dashboard(Request $request): mixed { return response()->json(['data' => $this->service->dashboard($request->user())]); }

    public function entities(Request $request): mixed { return response()->json(['data' => $this->service->entities($request->user())->paginate($this->pageSize($request))]); }

    public function storeEntity(Request $request): mixed
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:80', 'unique:finance_legal_entities,reference'], 'registered_name' => ['required', 'string', 'max:200'], 'trading_name' => ['nullable', 'string', 'max:200'], 'registration_reference' => ['nullable', 'string', 'max:160'], 'country_code' => ['nullable', 'string', 'size:2'], 'jurisdiction' => ['nullable', 'string', 'max:120'], 'registered_address' => ['nullable', 'string', 'max:2000'], 'functional_currency' => ['required', 'string', 'size:3'], 'reporting_currency' => ['nullable', 'string', 'size:3'], 'fiscal_calendar' => ['nullable', 'string', 'max:80'], 'accounting_framework' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['draft', 'active'])]]);
        return response()->json(['data' => $this->service->createEntity($data, $request->user())], 201);
    }

    public function memberships(Request $request, int $entity): mixed
    {
        $model = $this->service->entity($request->user(), $entity);
        return response()->json(['data' => $model->memberships()->with('user:id,name,email')->latest()->paginate($this->pageSize($request))]);
    }

    public function storeMembership(Request $request, int $entity): mixed
    {
        $this->service->entity($request->user(), $entity);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'role' => ['required', Rule::in(['viewer', 'preparer', 'approver', 'entity_admin'])]]);
        return response()->json(['data' => $this->service->addMembership(FinanceLegalEntity::findOrFail($entity), (int) $data['user_id'], $data['role'])], 201);
    }

    public function ownership(Request $request): mixed { return response()->json(['data' => $this->service->ownershipRelationships($request->user())->paginate($this->pageSize($request))]); }

    public function storeOwnership(Request $request): mixed
    {
        $data = $request->validate(['parent_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id'], 'investee_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id', 'different:parent_entity_id'], 'relationship_type' => ['required', Rule::in(['subsidiary', 'associate', 'joint_arrangement', 'investment'])], 'ownership_percentage' => ['nullable', 'numeric', 'gte:0', 'lte:100'], 'voting_percentage' => ['nullable', 'numeric', 'gte:0', 'lte:100'], 'control_assessment' => ['nullable', 'string', 'max:1000'], 'acquisition_date' => ['nullable', 'date'], 'effective_from' => ['required', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'evidence' => ['nullable', 'array']]);
        return response()->json(['data' => $this->service->createOwnershipRelationship($data, $request->user())], 201);
    }

    public function approveOwnership(Request $request, int $id): mixed { return response()->json(['data' => $this->service->approveOwnership(FinanceOwnershipRelationship::findOrFail($id), $request->user())]); }

    public function reportingGroups(Request $request): mixed { return response()->json(['data' => $this->service->reportingGroups($request->user())->paginate($this->pageSize($request))]); }

    public function storeReportingGroup(Request $request): mixed
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:80', 'unique:finance_reporting_groups,reference'], 'name' => ['required', 'string', 'max:160'], 'reporting_currency' => ['required', 'string', 'size:3'], 'status' => ['nullable', Rule::in(['draft', 'active'])], 'entity_ids' => ['nullable', 'array'], 'entity_ids.*' => ['integer', 'exists:finance_legal_entities,id'], 'effective_from' => ['nullable', 'date'], 'consolidation_method' => ['nullable', Rule::in(['full', 'proportionate', 'equity'])]]);
        return response()->json(['data' => $this->service->createReportingGroup($data, $request->user())], 201);
    }

    public function addReportingGroupEntity(Request $request, int $group): mixed
    {
        $model = $this->service->group($request->user(), $group);
        $data = $request->validate(['entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id'], 'effective_from' => ['required', 'date'], 'consolidation_method' => [Rule::requiredIf(fn () => true), Rule::in(['full', 'proportionate', 'equity'])], 'ownership_percentage' => ['nullable', 'numeric', 'gte:0', 'lte:100']]);
        $this->service->addGroupEntity($model, (int) $data['entity_id'], $data['effective_from'], $request->user(), $data['consolidation_method'], $data['ownership_percentage'] ?? null);
        return response()->json(['data' => $model->fresh('entities')]);
    }

    public function groupAccounts(Request $request, int $group): mixed { return response()->json(['data' => $this->service->groupAccounts($request->user(), $group)->paginate($this->pageSize($request))]); }

    public function storeGroupAccount(Request $request): mixed
    {
        $data = $request->validate(['reporting_group_id' => ['required', 'integer', 'exists:finance_reporting_groups,id'], 'code' => ['required', 'string', 'max:40'], 'name' => ['required', 'string', 'max:160'], 'account_class' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])], 'statement_section' => ['nullable', 'string', 'max:120'], 'elimination_eligible' => ['nullable', 'boolean'], 'version' => ['nullable', 'integer', 'min:1'], 'effective_from' => ['nullable', 'date']]);
        return response()->json(['data' => $this->service->createGroupAccount($data, $request->user())], 201);
    }

    public function mappings(Request $request, int $group): mixed { $this->service->group($request->user(), $group); return response()->json(['data' => FinanceGroupAccountMapping::with(['entity:id,reference,registered_name', 'sourceAccount:id,book_id,code,name', 'groupAccount:id,code,name'])->where('reporting_group_id', $group)->latest()->paginate($this->pageSize($request))]); }

    public function storeMapping(Request $request): mixed
    {
        $data = $request->validate(['reporting_group_id' => ['required', 'integer', 'exists:finance_reporting_groups,id'], 'entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id'], 'accounting_book_id' => ['nullable', 'integer', 'exists:finance_accounting_books,id'], 'source_account_id' => ['required', 'integer', 'exists:finance_accounting_accounts,id'], 'group_account_id' => ['required', 'integer', 'exists:finance_group_accounts,id'], 'mapping_rule' => ['nullable', Rule::in(['direct', 'allocation'])], 'effective_from' => ['required', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'], 'version' => ['nullable', 'integer', 'min:1']]);
        return response()->json(['data' => $this->service->createMapping($data, $request->user())], 201);
    }

    public function approveMapping(Request $request, int $id): mixed { return response()->json(['data' => $this->service->approveMapping(FinanceGroupAccountMapping::findOrFail($id), $request->user())]); }

    public function agreements(Request $request): mixed { return response()->json(['data' => $this->service->agreements($request->user())->paginate($this->pageSize($request))]); }

    public function storeAgreement(Request $request): mixed
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:80', 'unique:finance_intercompany_agreements,reference'], 'provider_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id'], 'recipient_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id', 'different:provider_entity_id'], 'agreement_type' => ['required', 'string', 'max:80'], 'service_description' => ['nullable', 'string', 'max:2000'], 'pricing_methodology' => ['nullable', 'string', 'max:120'], 'currency' => ['required', 'string', 'size:3'], 'billing_terms' => ['nullable', 'string', 'max:160'], 'settlement_terms' => ['nullable', 'string', 'max:160'], 'effective_from' => ['required', 'date'], 'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from']]);
        return response()->json(['data' => $this->service->createAgreement($data, $request->user())], 201);
    }

    public function approveAgreement(Request $request, int $id): mixed { return response()->json(['data' => $this->service->approveAgreement(FinanceIntercompanyAgreement::findOrFail($id), $request->user())]); }

    public function intercompanyTransactions(Request $request): mixed { return response()->json(['data' => $this->service->intercompanyTransactions($request->user())->paginate($this->pageSize($request))]); }

    public function storeIntercompanyTransaction(Request $request): mixed
    {
        $data = $request->validate(['transaction_identifier' => ['nullable', 'string', 'max:100', 'unique:finance_intercompany_transactions,transaction_identifier'], 'source_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id'], 'counterparty_entity_id' => ['required', 'integer', 'exists:finance_legal_entities,id', 'different:source_entity_id'], 'agreement_id' => ['nullable', 'integer', 'exists:finance_intercompany_agreements,id'], 'transaction_type' => ['required', 'string', 'max:80'], 'currency' => ['required', 'string', 'size:3'], 'amount' => ['required', 'numeric', 'gt:0'], 'accounting_date' => ['required', 'date'], 'source_document_reference' => ['nullable', 'string', 'max:160'], 'reciprocal_reference' => ['nullable', 'string', 'max:160'], 'tax_treatment' => ['nullable', 'string', 'max:160'], 'idempotency_key' => ['required', 'string', 'max:120'], 'metadata' => ['nullable', 'array']]);
        $model = $this->service->createIntercompanyTransaction($data, $request->user());
        return response()->json(['data' => $model, 'deduplicated' => ! $model->wasRecentlyCreated], $model->wasRecentlyCreated ? 201 : 200);
    }

    public function approveIntercompanyTransaction(Request $request, int $id): mixed { return response()->json(['data' => $this->service->approveIntercompanyTransaction(FinanceIntercompanyTransaction::findOrFail($id), $request->user())]); }

    public function exchangeRates(Request $request): mixed { return response()->json(['data' => $this->service->exchangeRates($request->string('base_currency')->toString() ?: null, $request->string('quote_currency')->toString() ?: null)->paginate($this->pageSize($request))]); }

    public function storeExchangeRate(Request $request): mixed
    {
        $data = $request->validate(['base_currency' => ['required', 'string', 'size:3', 'exists:finance_currencies,code'], 'quote_currency' => ['required', 'string', 'size:3', 'different:base_currency', 'exists:finance_currencies,code'], 'rate' => ['required', 'numeric', 'gt:0'], 'effective_date' => ['required', 'date'], 'source' => ['nullable', 'string', 'max:80'], 'rate_type' => ['required', Rule::in(['transaction_date', 'settlement', 'period_average', 'period_end', 'historical_equity', 'budget', 'forecast'])], 'provider_reference' => ['nullable', 'string', 'max:160']]);
        return response()->json(['data' => $this->service->createExchangeRate($data, $request->user())], 201);
    }

    public function approveExchangeRate(Request $request, int $id): mixed { return response()->json(['data' => $this->service->approveExchangeRate(FinanceExchangeRate::findOrFail($id), $request->user())]); }

    public function convertCurrency(Request $request): mixed
    {
        $data = $request->validate(['base_currency' => ['required', 'string', 'size:3'], 'quote_currency' => ['required', 'string', 'size:3'], 'amount' => ['required', 'numeric'], 'effective_date' => ['required', 'date']]);
        return response()->json(['data' => $this->service->convert($data)]);
    }

    private function pageSize(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
