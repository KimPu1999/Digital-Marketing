<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingIntelligenceController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        abort_if($from->gt($to), 422, 'The reporting start date must be before the end date.');
        $clientId = $request->integer('client_id') ?: null;
        $currency = $request->filled('currency') ? strtoupper($request->string('currency')->toString()) : null;
        $campaigns = DB::table('marketing_campaigns')->whereNull('deleted_at')->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $campaignIds = (clone $campaigns)->pluck('id');
        $metrics = DB::table('campaign_metrics')->whereIn('campaign_id', $campaignIds)->whereDate('metric_date', '>=', $from->toDateString())->whereDate('metric_date', '<=', $to->toDateString())->when($currency, fn ($q) => $q->where('currency', $currency))->get(['campaign_id', 'channel', 'metric', 'value', 'currency', 'data_source', 'synchronized_at']);
        $sum = fn (array $names): ?float => $metrics->whereIn('metric', $names)->isEmpty() ? null : round((float) $metrics->whereIn('metric', $names)->sum('value'), 4);
        $impressions = $sum(['impressions']);
        $clicks = $sum(['clicks']);
        $spend = $sum(['spend', 'ad_spend', 'advertising_spend']);
        $providerConversions = $sum(['conversions', 'provider_conversions', 'ad_conversions']);
        $attributedRevenue = $sum(['attributed_value', 'conversion_value', 'revenue']);
        $ratio = fn (?float $numerator, ?float $denominator, float $factor = 1): ?float => $numerator === null || $denominator === null || $denominator == 0.0 ? null : round($numerator / $denominator * $factor, 4);
        $sessions = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $events = DB::table('analytics_events')->whereBetween('occurred_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $firstPartyConversions = DB::table('conversion_events')->whereBetween('occurred_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $leads = DB::table('leads')->whereNull('deleted_at')->whereBetween('created_at', [$from, $to]);
        $budget = DB::table('campaign_budgets')->whereIn('campaign_id', $campaignIds)->when($currency, fn ($q) => $q->where('currency', $currency))->select('currency', DB::raw('SUM(approved_budget) as approved'), DB::raw('SUM(actual_spend) as actual'))->groupBy('currency')->get()->mapWithKeys(fn ($row) => [$row->currency => ['approved' => (float) $row->approved, 'observed_spend' => (float) $row->actual]])->all();
        $adAccounts = DB::table('advertising_accounts')->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $sources = [
            ['name' => 'Campaign metrics', 'status' => $metrics->isNotEmpty() ? 'available' : 'no_data', 'last_sync' => $metrics->max('synchronized_at')],
            ['name' => 'Website analytics', 'status' => (clone $sessions)->exists() ? 'available' : 'no_data', 'last_sync' => null],
            ['name' => 'Advertising accounts', 'status' => (clone $adAccounts)->where('status', 'connected')->exists() ? 'connected' : 'configuration_required', 'last_sync' => (clone $adAccounts)->max('last_synced_at')],
            ['name' => 'SEO providers', 'status' => DB::table('seo_provider_connections')->where('status', 'connected')->exists() ? 'connected' : 'configuration_required', 'last_sync' => DB::table('seo_provider_connections')->max('last_synced_at')],
            ['name' => 'Social accounts', 'status' => DB::table('social_accounts')->where('connection_status', 'connected')->exists() ? 'connected' : 'configuration_required', 'last_sync' => null],
        ];
        $channelRows = $metrics->groupBy(fn ($row) => $row->channel ?: 'Unspecified')->map(fn ($rows, $channel) => ['channel' => $channel, 'impressions' => $rows->where('metric', 'impressions')->sum('value'), 'clicks' => $rows->where('metric', 'clicks')->sum('value'), 'spend' => $rows->whereIn('metric', ['spend', 'ad_spend', 'advertising_spend'])->sum('value'), 'provider_conversions' => $rows->whereIn('metric', ['conversions', 'provider_conversions', 'ad_conversions'])->sum('value')])->values();

        return response()->json(['data' => [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'client_id' => $clientId, 'currency' => $currency, 'timezone' => config('app.timezone')],
            'metrics' => ['impressions' => $impressions, 'sessions' => (clone $sessions)->count(), 'unique_visitors' => (clone $sessions)->whereNotNull('visitor_id')->distinct()->count('visitor_id') ?: null, 'clicks' => $clicks, 'leads' => (clone $leads)->count(), 'qualified_leads' => (clone $leads)->where(fn ($q) => $q->where('status', 'qualified')->orWhere('qualification_status', 'qualified'))->count(), 'first_party_conversions' => (clone $firstPartyConversions)->count(), 'provider_attributed_conversions' => $providerConversions, 'provider_attributed_revenue' => $attributedRevenue, 'ad_spend' => $spend, 'ctr' => $ratio($clicks, $impressions, 100), 'cpc' => $ratio($spend, $clicks), 'cpm' => $ratio($spend, $impressions, 1000), 'cpl' => $ratio($spend, (float) (clone $leads)->count()), 'cpa' => $ratio($spend, $providerConversions), 'roas' => $ratio($attributedRevenue, $spend), 'active_campaigns' => (clone $campaigns)->whereIn('status', ['active', 'running', 'in_progress'])->count(), 'analytics_events' => (clone $events)->count()],
            'channels' => $channelRows,
            'budget_by_currency' => $budget,
            'sources' => $sources,
            'seo' => ['projects' => DB::table('seo_projects')->count(), 'verified_properties' => DB::table('seo_website_properties')->where('ownership_status', 'verified')->count(), 'open_issues' => DB::table('seo_audit_issues')->whereIn('status', ['open', 'in_progress', 'needs_verification'])->count()],
            'social' => ['connected_accounts' => DB::table('social_accounts')->where('connection_status', 'connected')->count(), 'posts' => DB::table('social_posts')->whereBetween('created_at', [$from, $to])->count(), 'mentions' => DB::table('social_mentions')->count()],
            'email' => ['campaigns' => DB::table('email_campaigns')->whereBetween('created_at', [$from, $to])->count(), 'subscribers' => DB::table('email_subscribers')->where('consent_status', 'subscribed')->count()],
            'definitions' => ['provider_attributed_conversions' => 'Conversions reported by campaign/provider metric records; not deduplicated business acquisitions.', 'first_party_conversions' => 'Conversion events recorded by the first-party conversion event system.', 'roas' => 'Provider-attributed revenue divided by observed advertising spend; unavailable when either input is missing or zero.', 'freshness' => 'Provider freshness is shown per source; unavailable data is not estimated.'],
            'generated_at' => Carbon::now()->toIso8601String(),
        ]]);
    }
}
