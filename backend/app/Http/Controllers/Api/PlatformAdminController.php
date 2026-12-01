<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinanceSubscription;
use App\Models\SecurityAlert;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                'total_agencies' => Client::where('type', 'agency')->count(), 'total_organizations' => DB::table('companies')->count(),
                'registered_users' => User::count(), 'active_users' => User::where('status', 'active')->count(),
                'active_subscriptions' => (clone $activeSubscriptions)->count(), 'trial_subscriptions' => (clone $subscriptions)->where('status', 'trialing')->count(),
                'outstanding_invoices' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->count(), 'confirmed_payments' => (clone $payments)->count(),
                'security_alerts' => SecurityAlert::whereNull('resolved_at')->count(),
            ],
            'recurring_revenue_by_currency' => $mrr, 'subscription_status' => $status, 'tenant_status' => $tenantStatus,
            'definitions' => ['mrr' => 'Active and trialing subscription amounts normalized to monthly values, grouped by currency; no cross-currency conversion.', 'arr' => 'MRR multiplied by 12 within each currency.', 'tenants' => 'Existing clients are the current tenant-like authoritative record until a dedicated tenant model is introduced.', 'confirmed_payments' => 'Finance payments with confirmed status only.'],
            'health' => app(AdminOperationsController::class)->overview()->getData(true)['data'] ?? null,
        ]]);
    }

    public function tenants(Request $request): mixed
    {
        $query = Client::query()->with('user:id,name,email')->withCount('contacts')->latest();
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->string('search').'%')->orWhere('identifier', 'like', '%'.$request->string('search').'%')->orWhere('email', 'like', '%'.$request->string('search').'%'));
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        if ($request->filled('type')) $query->where('type', $request->string('type'));
        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 25), 1), 100))]);
    }

    public function storeTenant(Request $request): mixed
    {
        $data = $request->validate(['full_name' => ['required', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:255'], 'type' => ['required', Rule::in(['individual', 'business', 'agency', 'partner'])], 'country' => ['nullable', 'string', 'size:2'], 'timezone' => ['nullable', 'timezone'], 'language' => ['nullable', 'string', 'max:10']]);
        $tenant = Client::create($data + ['identifier' => 'TEN-'.Str::upper(Str::random(10)), 'status' => 'prospect', 'source' => 'platform-admin']);
        app(SecurityAuditService::class)->event($request, 'platform.tenant.created', 'warning', $tenant, ['tenant_id' => $tenant->id]);
        return response()->json(['data' => $tenant], 201);
    }

    public function updateTenant(Request $request, Client $client): mixed
    {
        $data = $request->validate(['full_name' => ['sometimes', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:255'], 'status' => ['sometimes', Rule::in(['prospect', 'active', 'pending', 'suspended', 'archived'])], 'type' => ['sometimes', Rule::in(['individual', 'business', 'agency', 'partner'])], 'country' => ['nullable', 'string', 'size:2'], 'timezone' => ['nullable', 'timezone'], 'language' => ['nullable', 'string', 'max:10']]);
        $previous = $client->status;
        $client->update($data);
        app(SecurityAuditService::class)->event($request, 'platform.tenant.updated', 'warning', $client, ['tenant_id' => $client->id, 'previous_status' => $previous, 'status' => $client->status]);
        return response()->json(['data' => $client->fresh()]);
    }
}
