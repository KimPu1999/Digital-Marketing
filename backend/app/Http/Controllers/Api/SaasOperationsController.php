<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaasOperationsController extends Controller
{
    public function overview(): JsonResponse
    {
        $subscriptionStatus = FinanceSubscription::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value): int => (int) $value)->all();
        $recurringByCurrency = FinanceSubscription::query()->whereIn('status', ['active', 'trialing'])->selectRaw("currency, SUM(CASE WHEN billing_frequency = 'annual' THEN amount / 12 ELSE amount END) AS mrr")->groupBy('currency')->get()->map(fn ($row): array => ['currency' => $row->currency, 'mrr' => (float) $row->mrr])->values();

        return response()->json(['data' => [
            'observed_at' => now()->toIso8601String(),
            'lifecycle' => ['tenants' => Client::count(), 'active_tenants' => Client::where('status', 'active')->count(), 'trialing' => (int) ($subscriptionStatus['trialing'] ?? 0), 'active_subscriptions' => (int) ($subscriptionStatus['active'] ?? 0), 'subscription_status' => $subscriptionStatus],
            'revenue' => ['measured' => $recurringByCurrency->isNotEmpty(), 'mrr_by_currency' => $recurringByCurrency, 'definition' => 'MRR is normalized from active and trialing finance subscriptions; currencies are not converted.'],
            'customer_success' => ['support_tickets' => $this->tableMetric('support_tickets', fn () => DB::table('support_tickets')->count()), 'open_support_tickets' => $this->tableMetric('support_tickets', fn () => DB::table('support_tickets')->whereIn('status', ['open', 'in_progress', 'waiting_for_support'])->count()), 'onboarding_completed' => $this->tableMetric('client_preferences', fn () => DB::table('client_preferences')->where('onboarding_completed', true)->count())],
            'usage' => ['measured' => Schema::hasTable('metered_usage_records'), 'records' => $this->tableMetric('metered_usage_records', fn () => DB::table('metered_usage_records')->count())],
            'reliability' => ['incidents_open' => $this->tableMetric('security_incidents', fn () => DB::table('security_incidents')->whereNull('resolved_at')->count()), 'backups_recorded' => $this->tableMetric('security_backup_records', fn () => DB::table('security_backup_records')->count()), 'api_samples' => $this->tableMetric('performance_request_metrics', fn () => DB::table('performance_request_metrics')->count()), 'releases_recorded' => $this->tableMetric('deployment_releases', fn () => DB::table('deployment_releases')->count())],
            'capabilities' => ['sandbox_billing' => 'configuration_required', 'provider_webhooks' => 'configuration_required', 'live_status_page' => 'not_configured', 'production_deployment' => 'approval_required'],
            'boundaries' => ['source_of_truth' => 'Existing finance, CRM, client portal, security, performance, and deployment records.', 'not_available' => 'Unavailable integrations are represented as null or configuration_required; no operational metric is fabricated.'],
        ]]);
    }

    private function tableMetric(string $table, callable $callback): ?int
    {
        return Schema::hasTable($table) ? (int) $callback() : null;
    }
}
