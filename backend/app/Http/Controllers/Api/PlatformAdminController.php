<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinanceSubscription;
use App\Models\SecurityEvent;
use App\Models\TenantBranding;
use App\Models\TenantDomain;
use App\Models\TenantLocalization;
use App\Models\SecurityAlert;
use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\TenantLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlatformAdminController extends Controller
{
    public function overview(Request $request): mixed
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $scope = static function ($query) use ($from, $to): void {
            if ($from) $query->whereDate('created_at', '>=', $from);
            if ($to) $query->whereDate('created_at', '<=', $to);
        };
        $subscriptions = FinanceSubscription::query();
        $scope($subscriptions);
        $activeSubscriptions = (clone $subscriptions)->whereIn('status', ['active', 'trialing']);
        $mrr = (clone $activeSubscriptions)->selectRaw("currency, SUM(CASE WHEN billing_frequency = 'annual' THEN amount / 12 ELSE amount END) AS total")->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]);
        $status = (clone $subscriptions)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value): int => (int) $value);
        $tenantStatus = (clone Client::query())->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value): int => (int) $value);
        $payments = FinancePayment::query()->where('status', 'confirmed');
        $scope($payments);
        $invoices = FinanceInvoice::query();
        $scope($invoices);

        return response()->json(['data' => [
            'filters' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString(), 'timezone' => config('app.timezone')],
            'counts' => [
                'total_tenants' => Client::count(), 'active_tenants' => Client::where('status', 'active')->count(),
                'pending_tenants' => Client::whereIn('status', ['pending', 'prospect'])->count(), 'suspended_tenants' => Client::where('status', 'suspended')->count(),
                'archived_tenants' => Client::where('status', 'archived')->count(), 'new_tenants_this_month' => Client::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'total_agencies' => Client::where('type', 'agency')->count(), 'total_organizations' => DB::table('companies')->count(),
                'registered_users' => User::count(), 'active_users' => User::where('status', 'active')->count(),
                'active_subscriptions' => (clone $activeSubscriptions)->where('status', 'active')->count(), 'paid_subscriptions' => (clone $subscriptions)->where('status', 'active')->count(),
                'trial_subscriptions' => (clone $subscriptions)->where('status', 'trialing')->count(), 'trial_tenants' => Client::whereHas('subscriptions', fn ($query) => $query->where('status', 'trialing'))->count(),
                'past_due_subscriptions' => (clone $subscriptions)->where('status', 'past_due')->count(), 'expiring_trials' => (clone $subscriptions)->where('status', 'trialing')->whereBetween('next_billing_at', [now()->toDateString(), now()->addDays(14)->toDateString()])->count(),
                'outstanding_invoices' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->count(), 'confirmed_payments' => (clone $payments)->count(),
                'security_alerts' => SecurityAlert::whereNull('resolved_at')->count(),
            ],
            'recurring_revenue_by_currency' => $mrr, 'subscription_status' => $status, 'tenant_status' => $tenantStatus,
            'definitions' => ['mrr' => 'Active and trialing subscription amounts normalized to monthly values, grouped by currency; no cross-currency conversion.', 'arr' => 'MRR multiplied by 12 within each currency.', 'tenants' => 'Existing clients are the current tenant-like authoritative record until a dedicated tenant model is introduced.', 'confirmed_payments' => 'Finance payments with confirmed status only.', 'trial_expiry_window' => 'Trial subscriptions with a next billing date within the next 14 calendar days.', 'platform_billing_boundary' => 'These subscription and invoice figures describe SaaS platform billing only, not a tenant\'s internal finance workspace.'],
            'health' => app(AdminOperationsController::class)->overview()->getData(true)['data'] ?? null,
        ]]);
    }

    public function tenants(Request $request): mixed
    {
        $query = Client::query()->with(['user:id,name,email', 'company:id,name,legal_name'])->withCount(['contacts', 'memberships'])->with(['subscriptions' => fn ($subscription) => $subscription->select('id', 'client_id', 'package_id', 'status', 'currency', 'next_billing_at')])->latest();
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->string('search').'%')->orWhere('identifier', 'like', '%'.$request->string('search').'%')->orWhere('email', 'like', '%'.$request->string('search').'%'));
        if ($request->string('status')->toString() === 'trial') $query->whereHas('subscriptions', fn ($subscription) => $subscription->where('status', 'trialing'));
        elseif ($request->filled('status')) $query->where('status', $request->string('status'));
        if ($request->filled('type')) $query->where('type', $request->string('type'));
        if ($request->filled('country')) $query->where('country', $request->string('country'));
        if ($request->filled('created_from')) $query->whereDate('created_at', '>=', $request->date('created_from'));
        if ($request->filled('created_to')) $query->whereDate('created_at', '<=', $request->date('created_to'));
        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->string('direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';
        $query->reorder()->orderBy(in_array($sort, ['created_at', 'full_name', 'status', 'type', 'country'], true) ? $sort : 'created_at', $direction);
        $paginator = $query->paginate(min(max($request->integer('per_page', 25), 1), 100))->withQueryString();
        $paginator->getCollection()->transform(function (Client $tenant): array {
            $subscription = $tenant->subscriptions->sortByDesc('created_at')->first();
            return $tenant->toArray() + ['subscription_status' => $subscription?->status, 'plan_name' => $subscription?->package?->name, 'total_users' => (int) ($tenant->memberships_count ?? 0), 'active_users' => (int) DB::table('client_memberships')->where('client_id', $tenant->id)->where('status', 'active')->count(), 'workspace_status' => 'configuration_required'];
        });
        return response()->json(['data' => $paginator, 'status_counts' => ['all' => Client::count(), 'active' => Client::where('status', 'active')->count(), 'trial' => Client::whereHas('subscriptions', fn ($subscription) => $subscription->where('status', 'trialing'))->count(), 'pending' => Client::whereIn('status', ['pending', 'prospect'])->count(), 'suspended' => Client::where('status', 'suspended')->count(), 'archived' => Client::where('status', 'archived')->count()]]);
    }

    public function storeTenant(Request $request): mixed
    {
        $data = $request->validate(['identifier' => ['nullable', 'string', 'max:80', 'unique:clients,identifier'], 'full_name' => ['required', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:255'], 'type' => ['required', Rule::in(['individual', 'business', 'agency', 'partner'])], 'country' => ['nullable', 'string', 'size:2'], 'timezone' => ['nullable', 'timezone'], 'language' => ['nullable', 'string', 'max:10'], 'phone' => ['nullable', 'string', 'max:40'], 'website' => ['nullable', 'url:http,https', 'max:255'], 'industry' => ['nullable', 'string', 'max:120'], 'address' => ['nullable', 'string', 'max:5000'], 'company_name' => ['nullable', 'string', 'max:160'], 'registered_name' => ['nullable', 'string', 'max:160']]);
        $tenant = DB::transaction(function () use ($data): Client {
            $company = null;
            if (! empty($data['company_name']) || ! empty($data['registered_name'])) {
                $company = \App\Models\Company::create(['name' => $data['company_name'] ?? $data['registered_name'], 'legal_name' => $data['registered_name'] ?? null, 'industry' => $data['industry'] ?? null, 'website' => $data['website'] ?? null, 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'country' => $data['country'] ?? null, 'address' => $data['address'] ?? null]);
            }
            return Client::create(collect($data)->except(['company_name', 'registered_name'])->filter(fn ($value): bool => $value !== null)->all() + ['company_id' => $company?->id, 'identifier' => $data['identifier'] ?? 'TEN-'.Str::upper(Str::random(10)), 'status' => 'prospect', 'source' => 'platform-admin']);
        });
        app(SecurityAuditService::class)->event($request, 'platform.tenant.created', 'warning', null, ['tenant_id' => $tenant->id]);
        return response()->json(['data' => $tenant], 201);
    }

    public function updateTenant(Request $request, Client $client): mixed
    {
        $data = $request->validate(['full_name' => ['sometimes', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:255'], 'type' => ['sometimes', Rule::in(['individual', 'business', 'agency', 'partner'])], 'country' => ['nullable', 'string', 'size:2'], 'timezone' => ['nullable', 'timezone'], 'language' => ['nullable', 'string', 'max:10'], 'phone' => ['nullable', 'string', 'max:40'], 'website' => ['nullable', 'url:http,https', 'max:255'], 'industry' => ['nullable', 'string', 'max:120'], 'address' => ['nullable', 'string', 'max:5000'], 'company_name' => ['nullable', 'string', 'max:160'], 'registered_name' => ['nullable', 'string', 'max:160']]);
        $companyName = $data['company_name'] ?? null;
        $registeredName = $data['registered_name'] ?? null;
        $clientData = collect($data)->except(['company_name', 'registered_name'])->all();
        DB::transaction(function () use ($client, $clientData, $companyName, $registeredName): void {
            $client->update($clientData);
            if ($companyName !== null || $registeredName !== null) {
                $company = $client->company ?: \App\Models\Company::create(['name' => $companyName ?? $registeredName]);
                $company->update(['name' => $companyName ?? $company->name, 'legal_name' => $registeredName]);
                if ($client->company_id !== $company->id) $client->update(['company_id' => $company->id]);
            }
        });
        app(SecurityAuditService::class)->event($request, 'platform.tenant.updated', 'warning', null, ['tenant_id' => $client->id, 'fields' => array_keys($data)]);
        return response()->json(['data' => $client->fresh()]);
    }

    public function showTenant(Client $client): mixed
    {
        $subscription = $client->subscriptions()->with('package:id,name')->latest('created_at')->first();
        $membershipQuery = DB::table('client_memberships')->where('client_id', $client->id);
        $counts = ['members' => (clone $membershipQuery)->count(), 'active_members' => (clone $membershipQuery)->where('status', 'active')->count()];
        $membershipStatuses = (clone $membershipQuery)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value): int => (int) $value)->all();
        foreach (['projects' => 'projects', 'campaigns' => 'marketing_campaigns', 'invoices' => 'finance_invoices', 'support_tickets' => 'support_tickets'] as $key => $table) {
            $counts[$key] = Schema::hasTable($table) && Schema::hasColumn($table, 'client_id') ? DB::table($table)->where('client_id', $client->id)->count() : null;
        }
        $legalEntities = ['status' => 'unavailable', 'items' => [], 'reason' => 'Finance legal entities are not linked to a tenant/client in the current schema.'];
        $workspaceAccess = ['status' => 'configuration_required', 'items' => [], 'reason' => 'No authoritative tenant workspace entitlement registry is configured yet.'];
        $notConfigured = static fn (string $label): array => ['status' => 'not_configured', 'count' => null, 'reason' => "No tenant-scoped {$label} registry is configured yet."];
        $overview = [
            'membership_status' => [
                'total' => $counts['members'],
                'active' => $membershipStatuses['active'] ?? 0,
                'pending' => $membershipStatuses['pending'] ?? 0,
                'suspended' => $membershipStatuses['suspended'] ?? 0,
                'revoked' => $membershipStatuses['revoked'] ?? 0,
                'by_status' => $membershipStatuses,
            ],
            'resources' => [
                'users' => ['status' => 'available', 'count' => $counts['members'], 'reason' => 'Tenant membership records are the current authoritative user association.'],
                'employees' => $notConfigured('employee'),
                'legal_entities' => ['status' => $legalEntities['status'], 'count' => null, 'reason' => $legalEntities['reason']],
                'branches' => $notConfigured('branch'),
                'departments' => $notConfigured('department'),
                'teams' => $notConfigured('team'),
                'roles' => ['status' => 'platform_only', 'count' => null, 'reason' => 'The current roles and permissions registry is global; tenant-scoped role assignments are not implemented.'],
                'workspaces' => ['status' => $workspaceAccess['status'], 'count' => null, 'reason' => $workspaceAccess['reason']],
            ],
            'capacity' => ['status' => 'unavailable', 'used' => $counts['active_members'], 'limit' => null, 'reason' => 'The current subscription/package schema does not expose an authoritative tenant seat or workspace capacity.'],
            'confidential_data_boundary' => 'This overview excludes tenant internal ledger, payroll, bank, tax, and other confidential finance records.',
        ];
        return response()->json(['data' => ['tenant' => $client->load(['company', 'user:id,name,email']), 'owner' => $client->user, 'branding' => TenantBranding::where('client_id', $client->id)->first(), 'localization' => TenantLocalization::where('client_id', $client->id)->first(), 'domains' => TenantDomain::where('client_id', $client->id)->get(), 'counts' => $counts, 'overview' => $overview, 'subscription' => $subscription ? ['id' => $subscription->id, 'status' => $subscription->status, 'plan_name' => $subscription->package?->name, 'currency' => $subscription->currency, 'billing_frequency' => $subscription->billing_frequency, 'next_billing_at' => $subscription->next_billing_at?->toDateString()] : null, 'legal_entities' => $legalEntities, 'workspace_access' => $workspaceAccess, 'warnings' => array_values(array_filter([$client->status === 'prospect' ? 'Tenant has not completed activation.' : null, $client->user === null ? 'No linked portal owner account is configured.' : null, $counts['active_members'] === 0 ? 'No active tenant membership is configured.' : null]))]]);
    }

    public function tenantBilling(Client $client): mixed
    {
        $subscriptions = $client->subscriptions()->with('package:id,name')->latest('created_at')->get();
        $subscriptionIds = $subscriptions->pluck('id');
        $invoices = FinanceInvoice::query()->whereIn('subscription_id', $subscriptionIds)->latest('issue_date')->get(['id', 'number', 'subscription_id', 'status', 'currency', 'issue_date', 'due_date', 'total', 'paid_amount']);
        return response()->json(['data' => ['subscriptions' => $subscriptions, 'invoices' => $invoices, 'payments' => $invoices->isEmpty() ? [] : FinancePayment::query()->whereHas('allocations', fn ($query) => $query->whereIn('invoice_id', $invoices->pluck('id')))->latest('paid_at')->get(), 'boundary' => 'Platform SaaS subscriptions and invoices only. Tenant internal finance records are not included.', 'definitions' => ['subscription_revenue' => 'Authoritative finance_subscriptions records attached to this client.', 'invoice_scope' => 'Only invoices with a subscription_id attached to this client.']]]);
    }

    public function tenantWorkspaces(Client $client): mixed
    {
        return response()->json(['data' => ['tenant_id' => $client->id, 'status' => 'configuration_required', 'items' => [], 'reason' => 'The current platform has client portal and CRM surfaces, but no authoritative tenant workspace entitlement registry. No access is granted by this read-only endpoint.']]);
    }

    public function tenantActivity(Request $request, Client $client): mixed
    {
        $events = SecurityEvent::query()->where('event_type', 'like', 'platform.tenant.%')->where('metadata->tenant_id', $client->id)->with('actor:id,name,email')->latest('occurred_at')->paginate(min(max($request->integer('per_page', 25), 1), 100));
        return response()->json(['data' => $events, 'boundary' => 'Only platform tenant events carrying this tenant_id are shown; global security events are not exposed here.']);
    }

    public function tenantLifecycleImpact(Client $client, TenantLifecycleService $lifecycle): mixed
    {
        return response()->json(['data' => $lifecycle->impact($client)]);
    }

    public function activateTenant(Request $request, Client $client): mixed
    {
        return $this->transitionTenant($request, $client, ['prospect', 'pending', 'suspended'], 'active', 'platform.tenant.activated');
    }

    public function suspendTenant(Request $request, Client $client): mixed
    {
        return $this->transitionTenant($request, $client, ['active', 'pending', 'prospect'], 'suspended', 'platform.tenant.suspended');
    }

    public function restoreTenant(Request $request, Client $client): mixed
    {
        return $this->transitionTenant($request, $client, ['suspended', 'archived'], 'active', 'platform.tenant.restored');
    }

    public function archiveTenant(Request $request, Client $client): mixed
    {
        return $this->transitionTenant($request, $client, ['prospect', 'pending', 'active', 'suspended'], 'archived', 'platform.tenant.archived');
    }

    private function transitionTenant(Request $request, Client $client, array $allowedStatuses, string $newStatus, string $event): mixed
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'reason_category' => ['nullable', 'string', 'max:80'], 'expected_version' => ['nullable', 'integer', 'min:1']]);
        if (! in_array($client->status, $allowedStatuses, true)) return response()->json(['message' => "Tenant cannot transition from {$client->status} to {$newStatus}."], 422);
        $updated = app(TenantLifecycleService::class)->transition($client, $newStatus, $data['reason'], $data['reason_category'] ?? null, $request->user()->id, $data['expected_version'] ?? null);
        app(SecurityAuditService::class)->event($request, $event, 'warning', null, ['tenant_id' => $client->id, 'reason' => $data['reason'], 'resulting_status' => $newStatus]);
        return response()->json(['data' => $updated, 'message' => 'Tenant lifecycle state updated.', 'impact' => app(TenantLifecycleService::class)->impact($updated)]);
    }
}
