<?php

namespace App\Services;

use App\Models\FinanceAccountingAccount;
use App\Models\FinanceAccountingBook;
use App\Models\FinanceEntityMembership;
use App\Models\FinanceExchangeRate;
use App\Models\FinanceGroupAccount;
use App\Models\FinanceGroupAccountMapping;
use App\Models\FinanceIntercompanyAgreement;
use App\Models\FinanceIntercompanyTransaction;
use App\Models\FinanceLegalEntity;
use App\Models\FinanceOwnershipRelationship;
use App\Models\FinanceReportingGroup;
use App\Models\FinanceCurrency;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FinanceMultiEntityService
{
    public function __construct(private readonly FinanceMoney $money) {}

    public function entities(User $user): Builder
    {
        return $this->entityQuery($user)->withCount(['books', 'memberships'])->orderBy('registered_name');
    }

    public function createEntity(array $data, User $user): FinanceLegalEntity
    {
        return DB::transaction(function () use ($data, $user): FinanceLegalEntity {
            $entity = FinanceLegalEntity::create([
                'reference' => $data['reference'] ?? 'ENT-'.strtoupper(Str::random(8)),
                'registered_name' => $data['registered_name'],
                'trading_name' => $data['trading_name'] ?? null,
                'registration_reference' => $data['registration_reference'] ?? null,
                'country_code' => isset($data['country_code']) ? strtoupper($data['country_code']) : null,
                'jurisdiction' => $data['jurisdiction'] ?? null,
                'registered_address' => $data['registered_address'] ?? null,
                'functional_currency' => strtoupper($data['functional_currency']),
                'reporting_currency' => isset($data['reporting_currency']) ? strtoupper($data['reporting_currency']) : null,
                'fiscal_calendar' => $data['fiscal_calendar'] ?? 'calendar_year',
                'accounting_framework' => $data['accounting_framework'] ?? 'management_reporting',
                'status' => $data['status'] ?? 'active',
                'created_by' => $user->id,
            ]);
            FinanceEntityMembership::create(['entity_id' => $entity->id, 'user_id' => $user->id, 'role' => 'entity_admin', 'status' => 'active']);
            return $entity->loadCount(['books', 'memberships']);
        });
    }

    public function addMembership(FinanceLegalEntity $entity, int $userId, string $role): FinanceEntityMembership
    {
        return FinanceEntityMembership::updateOrCreate(['entity_id' => $entity->id, 'user_id' => $userId], ['role' => $role, 'status' => 'active']);
    }

    public function ownershipRelationships(User $user): Builder
    {
        return FinanceOwnershipRelationship::query()->with(['parent:id,reference,registered_name', 'investee:id,reference,registered_name'])
            ->whereIn('parent_entity_id', $this->entityQuery($user)->select('id'))
            ->whereIn('investee_entity_id', $this->entityQuery($user)->select('id'))
            ->latest('effective_from');
    }

    public function createOwnershipRelationship(array $data, User $user): FinanceOwnershipRelationship
    {
        $parent = $this->entity($user, (int) $data['parent_entity_id']);
        $investee = $this->entity($user, (int) $data['investee_entity_id']);
        if ($parent->is($investee)) throw ValidationException::withMessages(['investee_entity_id' => 'An entity cannot own itself.']);
        if ($this->wouldCreateCycle($parent->id, $investee->id)) throw ValidationException::withMessages(['investee_entity_id' => 'The ownership relationship would create a cycle.']);
        if (FinanceOwnershipRelationship::query()->where('parent_entity_id', $parent->id)->where('investee_entity_id', $investee->id)->where('effective_from', $data['effective_from'])->whereNotIn('status', ['rejected', 'archived'])->exists()) {
            throw ValidationException::withMessages(['effective_from' => 'An ownership version already exists for this entity pair and date.']);
        }
        return FinanceOwnershipRelationship::create([
            'parent_entity_id' => $parent->id, 'investee_entity_id' => $investee->id, 'relationship_type' => $data['relationship_type'] ?? 'subsidiary',
            'ownership_percentage' => $data['ownership_percentage'] ?? null, 'voting_percentage' => $data['voting_percentage'] ?? null,
            'control_assessment' => $data['control_assessment'] ?? null, 'acquisition_date' => $data['acquisition_date'] ?? null,
            'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null, 'status' => 'draft',
            'evidence' => $data['evidence'] ?? null, 'created_by' => $user->id,
        ]);
    }

    public function approveOwnership(FinanceOwnershipRelationship $relationship, User $user): FinanceOwnershipRelationship
    {
        $this->assertEntityIds($user, [$relationship->parent_entity_id, $relationship->investee_entity_id]);
        if ($relationship->created_by === $user->id) throw ValidationException::withMessages(['status' => 'Ownership relationships require independent approval.']);
        if ($relationship->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft ownership relationships can be approved.']);
        $relationship->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        return $relationship->fresh(['parent', 'investee']);
    }

    public function reportingGroups(User $user): Builder
    {
        $query = FinanceReportingGroup::query()->withCount('entities')->with('entities:id,reference,registered_name')->orderBy('name');
        if (! $user->hasRole('super-admin')) $query->whereHas('entities', fn (Builder $q) => $q->whereIn('finance_legal_entities.id', $this->entityQuery($user)->select('id')));
        return $query;
    }

    public function createReportingGroup(array $data, User $user): FinanceReportingGroup
    {
        $group = FinanceReportingGroup::create([
            'reference' => $data['reference'] ?? 'GRP-'.strtoupper(Str::random(8)), 'name' => $data['name'],
            'reporting_currency' => strtoupper($data['reporting_currency']), 'status' => $data['status'] ?? 'draft', 'created_by' => $user->id,
        ]);
        foreach ($data['entity_ids'] ?? [] as $entityId) $this->addGroupEntity($group, (int) $entityId, $data['effective_from'] ?? now()->toDateString(), $user, $data['consolidation_method'] ?? 'full');
        return $group->load('entities');
    }

    public function addGroupEntity(FinanceReportingGroup $group, int $entityId, string $effectiveFrom, User $user, string $method = 'full', ?string $ownershipPercentage = null): void
    {
        $entity = $this->entity($user, $entityId);
        if ($group->entities()->whereKey($entity->id)->wherePivot('effective_from', $effectiveFrom)->exists()) throw ValidationException::withMessages(['entity_id' => 'This entity is already present for the selected group version.']);
        $group->entities()->attach($entity->id, ['consolidation_method' => $method, 'ownership_percentage' => $ownershipPercentage, 'effective_from' => $effectiveFrom, 'status' => 'active']);
    }

    public function groupAccounts(User $user, int $groupId): Builder
    {
        $group = $this->group($user, $groupId);
        return $group->accounts()->orderBy('code')->getQuery();
    }

    public function createGroupAccount(array $data, User $user): FinanceGroupAccount
    {
        $group = $this->group($user, (int) $data['reporting_group_id']);
        return FinanceGroupAccount::create([
            'reporting_group_id' => $group->id, 'code' => $data['code'], 'name' => $data['name'], 'account_class' => $data['account_class'],
            'statement_section' => $data['statement_section'] ?? null, 'elimination_eligible' => $data['elimination_eligible'] ?? false,
            'status' => 'draft', 'version' => (int) ($data['version'] ?? 1), 'effective_from' => $data['effective_from'] ?? null,
        ]);
    }

    public function createMapping(array $data, User $user): FinanceGroupAccountMapping
    {
        $group = $this->group($user, (int) $data['reporting_group_id']);
        $entity = $this->entity($user, (int) $data['entity_id']);
        if (! $group->entities()->whereKey($entity->id)->wherePivot('status', 'active')->exists()) throw ValidationException::withMessages(['entity_id' => 'The entity must be an active member of the reporting group.']);
        $source = FinanceAccountingAccount::findOrFail($data['source_account_id']);
        if (! empty($data['accounting_book_id']) && (int) $source->book_id !== (int) $data['accounting_book_id']) throw ValidationException::withMessages(['accounting_book_id' => 'The selected source account does not belong to the selected book.']);
        if (! empty($data['accounting_book_id']) && (int) FinanceAccountingBook::whereKey($data['accounting_book_id'])->value('entity_id') !== $entity->id) throw ValidationException::withMessages(['accounting_book_id' => 'The accounting book is not assigned to the selected entity.']);
        $destination = $group->accounts()->findOrFail($data['group_account_id']);
        return FinanceGroupAccountMapping::create([
            'reporting_group_id' => $group->id, 'entity_id' => $entity->id, 'accounting_book_id' => $data['accounting_book_id'] ?? null,
            'source_account_id' => $source->id, 'group_account_id' => $destination->id, 'mapping_rule' => $data['mapping_rule'] ?? 'direct',
            'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null, 'status' => 'draft',
            'version' => (int) ($data['version'] ?? 1), 'created_by' => $user->id,
        ]);
    }

    public function approveMapping(FinanceGroupAccountMapping $mapping, User $user): FinanceGroupAccountMapping
    {
        $this->group($user, $mapping->reporting_group_id); $this->entity($user, $mapping->entity_id);
        if ($mapping->created_by === $user->id) throw ValidationException::withMessages(['status' => 'Account mappings require independent approval.']);
        if ($mapping->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft mappings can be approved.']);
        $mapping->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        return $mapping->fresh(['entity', 'sourceAccount', 'groupAccount']);
    }

    public function agreements(User $user): Builder
    {
        return FinanceIntercompanyAgreement::query()->with(['provider:id,reference,registered_name', 'recipient:id,reference,registered_name'])
            ->whereIn('provider_entity_id', $this->entityQuery($user)->select('id'))->whereIn('recipient_entity_id', $this->entityQuery($user)->select('id'))->latest();
    }

    public function createAgreement(array $data, User $user): FinanceIntercompanyAgreement
    {
        $provider = $this->entity($user, (int) $data['provider_entity_id']); $recipient = $this->entity($user, (int) $data['recipient_entity_id']);
        if ($provider->is($recipient)) throw ValidationException::withMessages(['recipient_entity_id' => 'An intercompany agreement requires two different legal entities.']);
        return FinanceIntercompanyAgreement::create([
            'reference' => $data['reference'] ?? 'ICA-'.strtoupper(Str::random(8)), 'provider_entity_id' => $provider->id, 'recipient_entity_id' => $recipient->id,
            'agreement_type' => $data['agreement_type'], 'service_description' => $data['service_description'] ?? null, 'pricing_methodology' => $data['pricing_methodology'] ?? null,
            'currency' => strtoupper($data['currency']), 'billing_terms' => $data['billing_terms'] ?? null, 'settlement_terms' => $data['settlement_terms'] ?? null,
            'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null, 'review_flags' => ['tax_review_required' => true, 'transfer_pricing_review_required' => true], 'status' => 'draft', 'created_by' => $user->id,
        ]);
    }

    public function approveAgreement(FinanceIntercompanyAgreement $agreement, User $user): FinanceIntercompanyAgreement
    {
        $this->assertEntityIds($user, [$agreement->provider_entity_id, $agreement->recipient_entity_id]);
        if ($agreement->created_by === $user->id) throw ValidationException::withMessages(['status' => 'Intercompany agreements require independent approval.']);
        if ($agreement->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft agreements can be approved.']);
        $agreement->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        return $agreement->fresh(['provider', 'recipient']);
    }

    public function intercompanyTransactions(User $user): Builder
    {
        return FinanceIntercompanyTransaction::query()->with(['sourceEntity:id,reference,registered_name', 'counterpartyEntity:id,reference,registered_name', 'agreement:id,reference'])
            ->whereIn('source_entity_id', $this->entityQuery($user)->select('id'))->whereIn('counterparty_entity_id', $this->entityQuery($user)->select('id'))->latest('accounting_date');
    }

    public function createIntercompanyTransaction(array $data, User $user): FinanceIntercompanyTransaction
    {
        $source = $this->entity($user, (int) $data['source_entity_id']); $counterparty = $this->entity($user, (int) $data['counterparty_entity_id']);
        if ($source->is($counterparty)) throw ValidationException::withMessages(['counterparty_entity_id' => 'An intercompany transaction requires two different legal entities.']);
        if (! empty($data['agreement_id'])) {
            $agreement = FinanceIntercompanyAgreement::whereKey($data['agreement_id'])->where('status', 'approved')->first();
            if (! $agreement || $agreement->provider_entity_id !== $source->id || $agreement->recipient_entity_id !== $counterparty->id) throw ValidationException::withMessages(['agreement_id' => 'The approved agreement does not cover this entity pair.']);
        }
        return FinanceIntercompanyTransaction::firstOrCreate(['idempotency_key' => $data['idempotency_key']], [
            'transaction_identifier' => $data['transaction_identifier'] ?? 'ICT-'.strtoupper(Str::random(10)), 'source_entity_id' => $source->id, 'counterparty_entity_id' => $counterparty->id,
            'agreement_id' => $data['agreement_id'] ?? null, 'transaction_type' => $data['transaction_type'], 'currency' => strtoupper($data['currency']), 'amount' => $this->money->normalize($data['amount']),
            'accounting_date' => $data['accounting_date'], 'source_document_reference' => $data['source_document_reference'] ?? null, 'reciprocal_reference' => $data['reciprocal_reference'] ?? null,
            'tax_treatment' => $data['tax_treatment'] ?? null, 'status' => 'draft', 'reconciliation_status' => 'unmatched', 'metadata' => $data['metadata'] ?? null, 'created_by' => $user->id,
        ])->load(['sourceEntity', 'counterpartyEntity', 'agreement']);
    }

    public function approveIntercompanyTransaction(FinanceIntercompanyTransaction $transaction, User $user): FinanceIntercompanyTransaction
    {
        $this->assertEntityIds($user, [$transaction->source_entity_id, $transaction->counterparty_entity_id]);
        if ($transaction->created_by === $user->id) throw ValidationException::withMessages(['status' => 'Intercompany transactions require independent approval.']);
        if ($transaction->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft transactions can be approved.']);
        $transaction->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        return $transaction->fresh(['sourceEntity', 'counterpartyEntity', 'agreement']);
    }

    public function exchangeRates(?string $base, ?string $quote): Builder
    {
        return FinanceExchangeRate::query()->when($base, fn (Builder $q) => $q->where('base_currency', strtoupper($base)))->when($quote, fn (Builder $q) => $q->where('quote_currency', strtoupper($quote)))->latest('effective_date');
    }

    public function createExchangeRate(array $data, User $user): FinanceExchangeRate
    {
        FinanceCurrency::where('code', strtoupper($data['base_currency']))->where('is_active', true)->firstOrFail(); FinanceCurrency::where('code', strtoupper($data['quote_currency']))->where('is_active', true)->firstOrFail();
        if (strtoupper($data['base_currency']) === strtoupper($data['quote_currency'])) throw ValidationException::withMessages(['quote_currency' => 'Source and target currencies must differ.']);
        $rate = FinanceExchangeRate::firstOrNew(['base_currency' => strtoupper($data['base_currency']), 'quote_currency' => strtoupper($data['quote_currency']), 'effective_date' => $data['effective_date']]);
        $rate->fill(['rate' => $data['rate'], 'source' => $data['source'] ?? 'manual', 'rate_type' => $data['rate_type'] ?? 'transaction_date', 'provider_reference' => $data['provider_reference'] ?? null, 'approval_status' => 'pending', 'approved_by' => null, 'approved_at' => null, 'version' => ((int) ($rate->version ?: 0)) + 1, 'created_by' => $user->id]);
        $rate->save();
        return $rate;
    }

    public function approveExchangeRate(FinanceExchangeRate $rate, User $user): FinanceExchangeRate
    {
        if ($rate->created_by === $user->id) throw ValidationException::withMessages(['approval_status' => 'Exchange rates require independent approval.']);
        if ($rate->approval_status !== 'pending') throw ValidationException::withMessages(['approval_status' => 'Only pending exchange rates can be approved.']);
        $rate->update(['approval_status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        return $rate->fresh();
    }

    public function convert(array $data): array
    {
        $base = strtoupper($data['base_currency']); $quote = strtoupper($data['quote_currency']); $amount = $this->money->normalize($data['amount']);
        if ($base === $quote) return ['original_amount' => $amount, 'original_currency' => $base, 'converted_amount' => $amount, 'target_currency' => $quote, 'rate' => '1.0000000000', 'rate_direction' => 'identity', 'rate_version' => null, 'effective_date' => $data['effective_date'], 'source' => 'identity'];
        $rate = FinanceExchangeRate::where('base_currency', $base)->where('quote_currency', $quote)->where('approval_status', 'approved')->whereDate('effective_date', '<=', $data['effective_date'])->latest('effective_date')->first();
        $direction = 'direct';
        if (! $rate) { $rate = FinanceExchangeRate::where('base_currency', $quote)->where('quote_currency', $base)->where('approval_status', 'approved')->whereDate('effective_date', '<=', $data['effective_date'])->latest('effective_date')->first(); $direction = 'inverse'; }
        if (! $rate || $this->money->compare((string) $rate->rate, '0') <= 0) throw ValidationException::withMessages(['rate' => 'No approved exchange rate is available for the requested date and direction.']);
        $applied = $direction === 'direct' ? (string) $rate->rate : bcdiv('1', (string) $rate->rate, 10);
        return ['original_amount' => $amount, 'original_currency' => $base, 'converted_amount' => $this->money->multiply($amount, $applied), 'target_currency' => $quote, 'rate' => $applied, 'rate_direction' => $direction, 'rate_version' => $rate->version, 'effective_date' => $rate->effective_date?->toDateString(), 'source' => $rate->source];
    }

    public function dashboard(User $user): array
    {
        $entities = $this->entityQuery($user)->where('status', 'active');
        $entityIds = (clone $entities)->select('id');
        $groups = FinanceReportingGroup::query()->whereHas('entities', fn (Builder $q) => $q->whereIn('finance_legal_entities.id', $entityIds));
        $unmatched = FinanceIntercompanyTransaction::whereIn('source_entity_id', $entityIds)->where('reconciliation_status', '!=', 'matched')->count();
        return ['metrics' => ['active_entities' => (clone $entities)->count(), 'active_reporting_groups' => $groups->where('status', 'active')->count(), 'pending_ownership_reviews' => FinanceOwnershipRelationship::whereIn('parent_entity_id', $entityIds)->where('status', 'draft')->count(), 'unmatched_intercompany_transactions' => $unmatched, 'approved_exchange_rates' => FinanceExchangeRate::where('approval_status', 'approved')->count(), 'consolidated_revenue' => null, 'consolidated_assets' => null, 'group_cash' => null], 'data_quality' => ['consolidated_amounts' => 'Unavailable: no approved reporting packages and consolidation run exist in this phase.', 'group_cash' => 'Unavailable: cash totals remain entity and bank-reconciliation scoped; no freely transferable group balance is inferred.', 'intercompany' => $unmatched ? 'Review required: '.$unmatched.' intercompany record(s) are not matched.' : 'No unmatched intercompany records in the authorized scope.'], 'scope' => ['entity_ids' => $entities->pluck('id'), 'reporting_cutoff' => null, 'currency' => null]];
    }

    public function entity(User $user, int $id): FinanceLegalEntity
    {
        return $this->entityQuery($user)->whereKey($id)->firstOrFail();
    }

    public function group(User $user, int $id): FinanceReportingGroup
    {
        $group = FinanceReportingGroup::with('entities')->whereKey($id)->firstOrFail();
        if (! $user->hasRole('super-admin') && ! $group->entities->pluck('id')->intersect($this->entityQuery($user)->pluck('id'))->count()) abort(403, 'You are not authorized for this reporting group.');
        return $group;
    }

    private function entityQuery(User $user): Builder
    {
        $query = FinanceLegalEntity::query();
        if (! $user->hasRole('super-admin')) $query->whereHas('memberships', fn (Builder $q) => $q->where('user_id', $user->id)->where('status', 'active'));
        return $query;
    }

    private function assertEntityIds(User $user, array $ids): void
    {
        foreach (array_unique(array_map('intval', $ids)) as $id) $this->entity($user, $id);
    }

    private function wouldCreateCycle(int $parentId, int $childId): bool
    {
        $frontier = [$childId]; $seen = [];
        while ($frontier) {
            $current = array_pop($frontier); if (isset($seen[$current])) continue; $seen[$current] = true;
            if ($current === $parentId) return true;
            $frontier = array_merge($frontier, FinanceOwnershipRelationship::where('parent_entity_id', $current)->whereNotIn('status', ['rejected', 'archived'])->pluck('investee_entity_id')->all());
        }
        return false;
    }
}
