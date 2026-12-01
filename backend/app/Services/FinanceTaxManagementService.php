<?php

namespace App\Services;

use App\Models\FinanceTaxCode;
use App\Models\FinanceTaxCodeVersion;
use App\Models\FinanceTaxJurisdiction;
use App\Models\FinanceTaxRegistration;
use App\Models\FinanceTaxTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinanceTaxManagementService
{
    public function __construct(private readonly FinanceMoney $money) {}

    public function createJurisdiction(array $data): FinanceTaxJurisdiction
    {
        return FinanceTaxJurisdiction::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'country_code' => isset($data['country_code']) ? strtoupper($data['country_code']) : null,
            'tax_authority' => $data['tax_authority'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    public function createRegistration(array $data, int $userId): FinanceTaxRegistration
    {
        $jurisdiction = FinanceTaxJurisdiction::findOrFail($data['jurisdiction_id']);
        $from = Carbon::parse($data['effective_from'])->toDateString();
        $to = isset($data['effective_to']) ? Carbon::parse($data['effective_to'])->toDateString() : null;
        if ($to && $to < $from) {
            throw ValidationException::withMessages(['effective_to' => 'The registration expiry must be on or after the effective date.']);
        }

        return FinanceTaxRegistration::create([
            'jurisdiction_id' => $jurisdiction->id,
            'legal_entity_reference' => $data['legal_entity_reference'],
            'registration_reference' => $data['registration_reference'],
            'category' => $data['category'],
            'reporting_currency' => strtoupper($data['reporting_currency']),
            'filing_frequency' => $data['filing_frequency'] ?? null,
            'taxpayer_classification' => $data['taxpayer_classification'] ?? null,
            'effective_from' => $from,
            'effective_to' => $to,
            'verification_status' => $data['verification_status'] ?? 'pending',
            'supporting_document_reference' => $data['supporting_document_reference'] ?? null,
            'created_by' => $userId,
        ])->load('jurisdiction');
    }

    public function createCode(array $data, int $userId): FinanceTaxCode
    {
        FinanceTaxJurisdiction::findOrFail($data['jurisdiction_id']);
        $method = $data['calculation_method'];
        if ($method === 'bracket') {
            throw ValidationException::withMessages(['calculation_method' => 'Bracket calculations require a reviewed bracket policy and are not enabled in this foundation.']);
        }

        return FinanceTaxCode::create([
            'jurisdiction_id' => $data['jurisdiction_id'],
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'category' => $data['category'],
            'calculation_method' => $method,
            'taxable_base' => $data['taxable_base'] ?? 'line_total',
            'treatment' => $data['treatment'] ?? 'taxable',
            'recoverability_policy' => $data['recoverability_policy'] ?? 'not_applicable',
            'rounding_policy' => $data['rounding_policy'] ?? 'half_up',
            'accounting_account_id' => $data['accounting_account_id'] ?? null,
            'supporting_policy_reference' => $data['supporting_policy_reference'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'created_by' => $userId,
        ])->load('jurisdiction');
    }

    public function createVersion(FinanceTaxCode $code, array $data, int $userId): FinanceTaxCodeVersion
    {
        $method = $code->calculation_method;
        $rate = isset($data['rate']) ? $this->money->normalize($data['rate'], 8) : null;
        $fixed = isset($data['fixed_amount']) ? $this->money->normalize($data['fixed_amount'], 8) : null;
        if ($method === 'percentage' && $rate === null) {
            throw ValidationException::withMessages(['rate' => 'A percentage tax code version requires an approved rate.']);
        }
        if ($method === 'fixed' && $fixed === null) {
            throw ValidationException::withMessages(['fixed_amount' => 'A fixed tax code version requires an approved fixed amount.']);
        }
        if ($rate !== null && $this->money->compare($rate, '0') < 0) {
            throw ValidationException::withMessages(['rate' => 'The rate cannot be negative.']);
        }

        $from = Carbon::parse($data['effective_from'])->toDateString();
        $to = isset($data['effective_to']) ? Carbon::parse($data['effective_to'])->toDateString() : null;
        if ($to && $to < $from) {
            throw ValidationException::withMessages(['effective_to' => 'The version expiry must be on or after the effective date.']);
        }

        $overlap = $code->versions()
            ->where('status', '!=', 'retired')
            ->where(function (Builder $query) use ($from, $to): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $from);
            })
            ->where(function (Builder $query) use ($to): void {
                if ($to) {
                    $query->whereDate('effective_from', '<=', $to);
                } else {
                    $query->whereNotNull('effective_from');
                }
            })
            ->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['effective_from' => 'The effective date range overlaps a non-retired tax code version.']);
        }

        $nextVersion = ((int) $code->versions()->max('version')) + 1;
        return $code->versions()->create([
            'version' => $nextVersion,
            'rate' => $rate,
            'fixed_amount' => $fixed,
            'bracket_structure' => $data['bracket_structure'] ?? null,
            'effective_from' => $from,
            'effective_to' => $to,
            'is_inclusive' => (bool) ($data['is_inclusive'] ?? false),
            'status' => 'draft',
            'created_by' => $userId,
        ]);
    }

    public function approveVersion(FinanceTaxCodeVersion $version, int $userId): FinanceTaxCodeVersion
    {
        if ($version->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft tax code versions can be approved.']);
        }
        if ($version->created_by === $userId) {
            throw ValidationException::withMessages(['status' => 'Tax policy approval requires an independent reviewer.']);
        }
        $version->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now()]);
        return $version->fresh(['taxCode.jurisdiction']);
    }

    public function activateVersion(FinanceTaxCodeVersion $version): FinanceTaxCodeVersion
    {
        if ($version->status !== 'approved') {
            throw ValidationException::withMessages(['status' => 'Only approved tax code versions can be activated.']);
        }
        $version->taxCode()->update(['status' => 'active']);
        $version->update(['status' => 'active', 'activated_at' => now()]);
        return $version->fresh(['taxCode.jurisdiction']);
    }

    /** @return array<string, mixed> */
    public function calculate(array $data): array
    {
        $version = FinanceTaxCodeVersion::with('taxCode.jurisdiction')->findOrFail($data['tax_code_version_id']);
        if (! in_array($version->status, ['approved', 'active'], true)) {
            throw ValidationException::withMessages(['tax_code_version_id' => 'Only approved or active tax policy versions can calculate tax.']);
        }
        $at = isset($data['calculation_date']) ? Carbon::parse($data['calculation_date'])->toDateString() : now()->toDateString();
        if ($at < $version->effective_from->toDateString() || ($version->effective_to && $at > $version->effective_to->toDateString())) {
            throw ValidationException::withMessages(['calculation_date' => 'The selected tax policy version is not effective on the calculation date.']);
        }

        $amount = $this->money->normalize($data['amount']);
        $method = $version->taxCode->calculation_method;
        $treatment = $version->taxCode->treatment;
        $taxable = $amount;
        $tax = '0.00';
        $inclusive = (bool) $version->is_inclusive;

        if (in_array($treatment, ['exempt', 'zero_rated'], true)) {
            $inclusive = false;
        } elseif ($method === 'percentage') {
            $rate = (string) $version->rate;
            if ($inclusive) {
                $divisor = bcadd('1', bcdiv($rate, '100', 8), 8);
                $taxable = $this->money->round(bcdiv($amount, $divisor, 8), 2);
                $tax = $this->money->subtract($amount, $taxable);
            } else {
                $tax = $this->money->percentage($taxable, $rate);
            }
        } elseif ($method === 'fixed') {
            $tax = $this->money->round((string) $version->fixed_amount, 2);
        } elseif ($method !== 'zero') {
            throw ValidationException::withMessages(['tax_code_version_id' => 'This tax calculation method is not enabled by the current policy engine.']);
        }

        return [
            'tax_code' => $version->taxCode->code,
            'tax_code_version_id' => $version->id,
            'policy_version' => $version->taxCode->code.'.v'.$version->version,
            'jurisdiction' => $version->taxCode->jurisdiction->code,
            'category' => $version->taxCode->category,
            'treatment' => $treatment,
            'calculation_method' => $method,
            'currency' => strtoupper($data['currency']),
            'input_amount' => $amount,
            'taxable_amount' => $taxable,
            'tax_amount' => $tax,
            'total_amount' => $inclusive ? $amount : $this->money->add($taxable, $tax),
            'inclusive' => $inclusive,
            'calculation_date' => $at,
            'rounding_policy' => $version->taxCode->rounding_policy,
            'evidence' => 'Calculated from the selected approved tax code version; no statutory filing or payment was performed.',
        ];
    }

    public function recordTransaction(array $data, int $userId): FinanceTaxTransaction
    {
        if (! empty($data['idempotency_key'])) {
            $existing = FinanceTaxTransaction::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) return $existing->load(['taxCodeVersion.taxCode', 'registration']);
        }
        $calculation = $this->calculate($data);
        $tax = $calculation['tax_amount'];
        $recoverable = $data['recoverable_amount'] ?? ($calculation['category'] === 'purchase' && $this->taxCodeAllowsFullRecovery((int) $data['tax_code_version_id']) ? $tax : '0.00');
        $recoverable = $this->money->normalize($recoverable);
        if ($this->money->compare($recoverable, $tax) > 0) {
            throw ValidationException::withMessages(['recoverable_amount' => 'Recoverable tax cannot exceed the calculated tax amount.']);
        }
        $registration = null;
        if (! empty($data['registration_id'])) $registration = FinanceTaxRegistration::findOrFail($data['registration_id']);

        return DB::transaction(fn () => FinanceTaxTransaction::create([
            'registration_id' => $registration?->id,
            'tax_code_version_id' => $calculation['tax_code_version_id'],
            'category' => $calculation['category'],
            'direction' => $data['direction'],
            'source_type' => $data['source_type'],
            'source_id' => $data['source_id'] ?? null,
            'source_reference' => $data['source_reference'] ?? null,
            'currency' => $calculation['currency'],
            'taxable_amount' => $calculation['taxable_amount'],
            'tax_amount' => $tax,
            'recoverable_amount' => $recoverable,
            'nonrecoverable_amount' => $this->money->subtract($tax, $recoverable),
            'recognized_at' => $data['recognized_at'] ?? now(),
            'status' => 'recognized',
            'calculation_snapshot' => $calculation,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'created_by' => $userId,
        ]))->load(['taxCodeVersion.taxCode', 'registration']);
    }

    /** @return array<string, mixed> */
    public function dashboard(array $filters = []): array
    {
        $query = FinanceTaxTransaction::query()->whereIn('status', ['recognized', 'adjusted']);
        $query->when(! empty($filters['from']), fn ($builder) => $builder->whereDate('recognized_at', '>=', $filters['from']));
        $query->when(! empty($filters['to']), fn ($builder) => $builder->whereDate('recognized_at', '<=', $filters['to']));
        $query->when(! empty($filters['currency']), fn ($builder) => $builder->where('currency', strtoupper($filters['currency'])));
        $transactions = $query->get();
        $byCurrency = [];
        foreach ($transactions as $transaction) {
            $currency = $transaction->currency;
            $byCurrency[$currency] ??= ['output_tax' => '0.00', 'recoverable_input_tax' => '0.00', 'withholding_tax' => '0.00', 'nonrecoverable_input_tax' => '0.00', 'transactions' => 0];
            $byCurrency[$currency]['transactions']++;
            if ($transaction->direction === 'output') $byCurrency[$currency]['output_tax'] = $this->money->add($byCurrency[$currency]['output_tax'], (string) $transaction->tax_amount);
            if ($transaction->direction === 'input') {
                $byCurrency[$currency]['recoverable_input_tax'] = $this->money->add($byCurrency[$currency]['recoverable_input_tax'], (string) $transaction->recoverable_amount);
                $byCurrency[$currency]['nonrecoverable_input_tax'] = $this->money->add($byCurrency[$currency]['nonrecoverable_input_tax'], (string) $transaction->nonrecoverable_amount);
            }
            if ($transaction->direction === 'withholding') $byCurrency[$currency]['withholding_tax'] = $this->money->add($byCurrency[$currency]['withholding_tax'], (string) $transaction->tax_amount);
        }

        return [
            'metrics' => [
                'output_tax_recognized' => $this->currencyValues($byCurrency, 'output_tax'),
                'eligible_recoverable_input_tax' => $this->currencyValues($byCurrency, 'recoverable_input_tax'),
                'withholding_tax_liabilities' => $this->currencyValues($byCurrency, 'withholding_tax'),
                'recognized_transaction_count' => $transactions->count() ?: null,
                'active_tax_codes' => FinanceTaxCodeVersion::where('status', 'active')->count() ?: null,
                'verified_registrations' => FinanceTaxRegistration::where('verification_status', 'verified')->count() ?: null,
            ],
            'by_currency' => $byCurrency,
            'filters' => ['from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null, 'currency' => $filters['currency'] ?? null],
            'data_quality' => [
                'tax_returns' => 'Unavailable until verified tax reporting periods and return preparation records are configured.',
                'deadlines' => 'Unavailable until approved tax reporting calendar records are configured.',
                'net_payable' => 'Output tax, recoverable input tax, and withholding remain separate by currency; no cross-category offset is inferred.',
            ],
        ];
    }

    private function taxCodeAllowsFullRecovery(int $versionId): bool
    {
        return FinanceTaxCodeVersion::with('taxCode')->findOrFail($versionId)->taxCode->recoverability_policy === 'full';
    }

    /** @return array<string, string> */
    private function currencyValues(array $values, string $key): array
    {
        $result = [];
        foreach ($values as $currency => $row) if ($row[$key] !== '0.00') $result[$currency] = $row[$key];
        return $result;
    }
}
