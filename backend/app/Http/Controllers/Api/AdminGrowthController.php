<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BrandingVersion;
use App\Models\CommissionRecord;
use App\Models\FinanceCurrency;
use App\Models\FinanceExchangeRate;
use App\Models\MeteredUsageRecord;
use App\Models\Partner;
use App\Models\ReferralEvent;
use App\Models\ReferralLink;
use App\Models\SupportedLanguage;
use App\Models\TenantBranding;
use App\Models\TenantDomain;
use App\Models\TenantLocalization;
use App\Models\Translation;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminGrowthController extends Controller
{
    public function publicBranding(Request $request): mixed
    {
        $domain = strtolower(trim((string) ($request->query('domain') ?: $request->getHost())));
        $mapping = TenantDomain::where('domain', $domain)->where('status', 'active')->first();
        if (! $mapping) {
            return response()->json(['data' => ['available' => false, 'reason' => 'No verified active tenant domain mapping exists.']]);
        }
        return response()->json(['data' => ['available' => true, 'client_id' => $mapping->client_id, 'branding' => TenantBranding::where('client_id', $mapping->client_id)->first()]]);
    }

    public function branding(Request $request, int $clientId): mixed
    {
        return response()->json(['data' => TenantBranding::firstOrCreate(['client_id' => $clientId], ['brand_name' => 'Northstar Digital'])]);
    }

    public function updateBranding(Request $request, int $clientId): mixed
    {
        $data = $request->validate([
            'brand_name' => ['nullable', 'string', 'max:120'],
            'logo_path' => ['nullable', 'string', 'max:500'],
            'dark_logo_path' => ['nullable', 'string', 'max:500'],
            'favicon_path' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_preset' => ['sometimes', Rule::in(['system', 'modern', 'classic'])],
            'radius_preset' => ['sometimes', Rule::in(['compact', 'comfortable', 'rounded'])],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ]);
        $branding = TenantBranding::updateOrCreate(['client_id' => $clientId], $data + ['updated_by' => $request->user()->id]);
        if (($data['status'] ?? null) === 'published') {
            $this->snapshotBranding($branding, $request->user()->id);
        }
        app(SecurityAuditService::class)->event($request, 'growth.branding.updated', 'info', null, ['client_id' => $clientId, 'status' => $branding->status]);
        return response()->json(['data' => $branding->fresh()]);
    }

    public function brandingHistory(int $clientId): mixed
    {
        return response()->json(['data' => BrandingVersion::where('client_id', $clientId)->latest('version')->paginate(25)]);
    }

    public function domains(Request $request): mixed
    {
        $query = TenantDomain::with('client:id,full_name')->latest();
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeDomain(Request $request): mixed
    {
        $data = $request->validate(['client_id' => ['required', 'integer', 'exists:clients,id'], 'domain' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9.-]+$/i']]);
        $domain = strtolower(trim($data['domain']));
        abort_if(TenantDomain::where('domain', $domain)->exists(), 422, 'This domain is already registered.');
        $token = Str::random(48);
        $record = TenantDomain::create(['client_id' => $data['client_id'], 'domain' => $domain, 'status' => 'verification_required', 'verification_token_hash' => hash('sha256', $token)]);
        return response()->json(['data' => ['domain' => $record, 'verification_token' => $token, 'message' => 'Publish the token in the authorized DNS verification record. TLS activation remains infrastructure-dependent.']], 201);
    }

    public function verifyDomain(Request $request, TenantDomain $domain): mixed
    {
        $data = $request->validate(['verification_token' => ['required', 'string', 'max:120']]);
        abort_unless($domain->verification_token_hash && hash_equals($domain->verification_token_hash, hash('sha256', $data['verification_token'])), 422, 'The domain verification token is invalid.');
        $domain->update(['status' => 'verified', 'verified_at' => now(), 'verification_token_hash' => null]);
        app(SecurityAuditService::class)->event($request, 'growth.domain.verified', 'info', null, ['domain_id' => $domain->id, 'domain' => $domain->domain]);
        return response()->json(['data' => $domain->fresh()]);
    }

    public function localization(int $clientId): mixed
    {
        return response()->json(['data' => TenantLocalization::firstOrCreate(['client_id' => $clientId])]);
    }

    public function updateLocalization(Request $request, int $clientId): mixed
    {
        $data = $request->validate(['language' => ['required', 'string', 'max:10', 'exists:supported_languages,code'], 'currency' => ['required', 'string', 'size:3', 'exists:finance_currencies,code'], 'timezone' => ['required', 'timezone']]);
        return response()->json(['data' => TenantLocalization::updateOrCreate(['client_id' => $clientId], $data)]);
    }

    public function languages(): mixed
    {
        return response()->json(['data' => SupportedLanguage::orderBy('code')->get()]);
    }

    public function translations(Request $request): mixed
    {
        $query = Translation::query()->latest();
        if ($request->filled('language')) $query->where('language', $request->string('language'));
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('key', 'like', '%'.$request->string('search').'%')->orWhere('value', 'like', '%'.$request->string('search').'%'));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeTranslation(Request $request): mixed
    {
        $data = $request->validate(['language' => ['required', 'exists:supported_languages,code'], 'namespace' => ['required', 'string', 'max:80'], 'key' => ['required', 'string', 'max:255'], 'value' => ['required', 'string', 'max:10000']]);
        $translation = Translation::updateOrCreate(['language' => $data['language'], 'namespace' => $data['namespace'], 'key' => $data['key']], ['value' => strip_tags($data['value']), 'updated_by' => $request->user()->id]);
        return response()->json(['data' => $translation]);
    }

    public function currencies(): mixed
    {
        return response()->json(['data' => FinanceCurrency::where('is_active', true)->orderBy('code')->get()]);
    }

    public function exchangeRates(Request $request): mixed
    {
        $query = FinanceExchangeRate::latest('effective_date');
        if ($request->filled('base_currency')) $query->where('base_currency', strtoupper($request->string('base_currency')));
        if ($request->filled('quote_currency')) $query->where('quote_currency', strtoupper($request->string('quote_currency')));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeExchangeRate(Request $request): mixed
    {
        $data = $request->validate(['base_currency' => ['required', 'string', 'size:3', 'exists:finance_currencies,code'], 'quote_currency' => ['required', 'string', 'size:3', 'different:base_currency', 'exists:finance_currencies,code'], 'rate' => ['required', 'numeric', 'gt:0'], 'effective_date' => ['required', 'date'], 'source' => ['sometimes', Rule::in(['manual', 'provider'])]]);
        $rate = FinanceExchangeRate::updateOrCreate(['base_currency' => strtoupper($data['base_currency']), 'quote_currency' => strtoupper($data['quote_currency']), 'effective_date' => $data['effective_date']], $data + ['created_by' => $request->user()->id]);
        return response()->json(['data' => $rate], 201);
    }

    public function recordUsage(Request $request): mixed
    {
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'usage_type' => ['required', 'string', 'max:80'], 'quantity' => ['required', 'numeric', 'min:0'], 'unit' => ['nullable', 'string', 'max:30'], 'idempotency_key' => ['required', 'string', 'max:120'], 'period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start'], 'metadata' => ['nullable', 'array']]);
        $record = MeteredUsageRecord::firstOrCreate(['idempotency_key' => $data['idempotency_key']], $data);
        return response()->json(['data' => $record, 'deduplicated' => ! $record->wasRecentlyCreated], $record->wasRecentlyCreated ? 201 : 200);
    }

    public function usage(Request $request): mixed
    {
        $query = MeteredUsageRecord::latest();
        if ($request->filled('client_id')) $query->where('client_id', $request->integer('client_id'));
        if ($request->filled('usage_type')) $query->where('usage_type', $request->string('usage_type'));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function partners(Request $request): mixed
    {
        return response()->json(['data' => Partner::withCount('referralLinks')->latest()->paginate($this->perPage($request))]);
    }

    public function storePartner(Request $request): mixed
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'type' => ['required', Rule::in(['technology', 'marketing', 'agency', 'integration', 'referral', 'reseller'])], 'country' => ['nullable', 'string', 'size:2']]);
        $partner = Partner::create($data + ['user_id' => $request->user()->id, 'code' => Str::upper(Str::random(10)), 'status' => 'submitted']);
        app(SecurityAuditService::class)->event($request, 'growth.partner.submitted', 'info', null, ['partner_id' => $partner->id]);
        return response()->json(['data' => $partner], 201);
    }

    public function storeReferralLink(Request $request): mixed
    {
        $data = $request->validate(['partner_id' => ['nullable', 'exists:partners,id']]);
        return response()->json(['data' => ReferralLink::create($data + ['user_id' => $request->user()->id, 'code' => Str::upper(Str::random(12))])], 201);
    }

    public function recordReferralEvent(Request $request, ReferralLink $link): mixed
    {
        $data = $request->validate(['event_type' => ['required', Rule::in(['click', 'registration', 'qualified_payment'])], 'idempotency_key' => ['required', 'string', 'max:120'], 'referred_user_id' => ['nullable', 'exists:users,id'], 'metadata' => ['nullable', 'array']]);
        $event = ReferralEvent::firstOrCreate(['idempotency_key' => $data['idempotency_key']], $data + ['referral_link_id' => $link->id, 'occurred_at' => now()]);
        return response()->json(['data' => $event, 'deduplicated' => ! $event->wasRecentlyCreated], $event->wasRecentlyCreated ? 201 : 200);
    }

    public function commissions(Request $request): mixed
    {
        return response()->json(['data' => CommissionRecord::latest()->paginate($this->perPage($request))]);
    }

    public function growth(): mixed
    {
        $active = DB::table('finance_subscriptions')->whereIn('status', ['active', 'trialing'])->select('currency', DB::raw('count(*) as subscribers'), DB::raw('sum(amount) as recurring_value'))->groupBy('currency')->get();
        return response()->json(['data' => ['measured' => $active->isNotEmpty(), 'currency_breakdown' => $active, 'definitions' => ['mrr' => 'Sum of active/trialing subscription amounts grouped by currency; no cross-currency conversion is applied.', 'arr' => 'MRR multiplied by 12 within each currency.', 'paid_subscribers' => 'Subscriptions with active or trialing status.'], 'partner_count' => Partner::whereIn('status', ['approved', 'active'])->count(), 'referral_events' => ReferralEvent::whereIn('event_type', ['registration', 'qualified_payment'])->count()]]);
    }

    private function snapshotBranding(TenantBranding $branding, int $userId): void
    {
        $version = ((int) BrandingVersion::where('client_id', $branding->client_id)->max('version')) + 1;
        $branding->update(['version' => $version]);
        BrandingVersion::create(['client_id' => $branding->client_id, 'version' => $version, 'snapshot' => $branding->fresh()->toArray(), 'published_by' => $userId, 'published_at' => now()]);
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 25), 1), 100);
    }
}
