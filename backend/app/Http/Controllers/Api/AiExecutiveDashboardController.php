<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinanceMoney;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiExecutiveDashboardController extends Controller
{
    public function overview(Request $request, FinanceMoney $money): JsonResponse
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        abort_if($from->gt($to), 422, 'The executive reporting start date must be before the end date.');
        $usage = DB::table('ai_usage_records')->whereBetween('created_at', [$from, $to]);
        $runs = DB::table('ai_agent_runs')->whereBetween('created_at', [$from, $to]);
        $campaignMetrics = DB::table('campaign_metrics')->whereDate('metric_date', '>=', $from->toDateString())->whereDate('metric_date', '<=', $to->toDateString());
        $spend = (clone $campaignMetrics)->whereIn('metric', ['spend', 'ad_spend', 'advertising_spend'])->get(['value', 'currency']);
        $roasRows = (clone $campaignMetrics)->get(['metric', 'value', 'currency']);
        $moneyByCurrency = function ($rows, string $field = 'value') use ($money): array {
            $result = [];
            foreach ($rows as $row) if ($row->currency) $result[$row->currency] = $money->add($result[$row->currency] ?? '0', (string) $row->{$field});
            return $result;
        };
        $campaignSpend = $moneyByCurrency($spend);
        $receivables = DB::table('finance_invoices')->whereIn('status', ['issued', 'partially_paid', 'overdue', 'paid'])->get(['total', 'paid_amount', 'credit_amount', 'currency']);
        $outstanding = [];
        foreach ($receivables as $invoice) {
            $balance = $money->subtract((string) $invoice->total, $money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if ($money->compare($balance, '0') > 0) $outstanding[$invoice->currency] = $money->add($outstanding[$invoice->currency] ?? '0', $balance);
        }
        $revenue = $moneyByCurrency(DB::table('finance_payments')->where('status', 'confirmed')->whereBetween('confirmed_at', [$from, $to])->get(['amount as value', 'currency']));
        $conversionValue = $moneyByCurrency($roasRows->whereIn('metric', ['attributed_value', 'conversion_value', 'revenue']));
        $roas = [];
        foreach (array_unique(array_merge(array_keys($campaignSpend), array_keys($conversionValue))) as $currency) $roas[$currency] = isset($campaignSpend[$currency], $conversionValue[$currency]) && $money->compare($campaignSpend[$currency], '0') !== 0 ? round((float) $conversionValue[$currency] / (float) $campaignSpend[$currency], 4) : null;
        $definitions = ['business_metrics' => 'Operational counts are read from CRM, marketing, project, and finance source records.', 'roas' => 'Provider-attributed value divided by campaign metric spend; it is not a causal or incremental-return claim.', 'ai_cost' => 'Estimated model usage cost from recorded AI usage; it is not a provider invoice.', 'health_score' => 'Not calculated. The dashboard does not fabricate an overall business health score.'];

        return response()->json(['data' => [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'timezone' => config('app.timezone')],
            'business' => ['active_clients' => DB::table('clients')->whereNull('deleted_at')->where('status', 'active')->count(), 'qualified_leads' => DB::table('leads')->whereNull('deleted_at')->whereBetween('created_at', [$from, $to])->where(fn ($q) => $q->where('status', 'qualified')->orWhere('qualification_status', 'qualified'))->count(), 'active_campaigns' => DB::table('marketing_campaigns')->whereNull('deleted_at')->whereIn('status', ['active', 'running', 'in_progress'])->count(), 'active_projects' => DB::table('projects')->whereNull('deleted_at')->whereNotIn('status', ['draft', 'completed', 'cancelled', 'archived'])->count(), 'upcoming_deadlines' => DB::table('projects')->whereNull('deleted_at')->whereNotIn('status', ['completed', 'cancelled', 'archived'])->whereBetween('expected_end_date', [today()->toDateString(), today()->addDays(14)->toDateString()])->count(), 'confirmed_cash_by_currency' => $revenue, 'outstanding_receivables_by_currency' => $outstanding, 'marketing_roas_by_currency' => $roas],
            'ai' => ['published_agents' => DB::table('ai_agents')->whereIn('status', ['active', 'published'])->where('is_active', true)->count(), 'running_executions' => (clone $runs)->whereIn('status', ['queued', 'planning', 'running', 'waiting_for_approval'])->count(), 'completed_executions' => (clone $runs)->where('status', 'completed')->count(), 'failed_executions' => (clone $runs)->whereIn('status', ['failed', 'timed_out', 'budget_exceeded'])->count(), 'pending_approvals' => DB::table('ai_approvals')->where('status', 'pending')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(), 'requests' => (clone $usage)->count(), 'estimated_cost_by_currency' => $moneyByCurrency((clone $usage)->get(['estimated_cost as value', 'currency'])), 'knowledge_documents' => DB::table('ai_documents')->count(), 'active_conversations' => DB::table('ai_conversations')->where('status', 'active')->count()],
            'sources' => ['finance' => ['status' => 'available', 'freshness' => 'transaction records'], 'marketing' => ['status' => $campaignMetrics->exists() ? 'available' : 'no_data', 'freshness' => 'campaign metrics'], 'ai_usage' => ['status' => $usage->exists() ? 'available' : 'no_data', 'freshness' => 'usage records'], 'providers' => DB::table('ai_providers')->get(['name', 'is_enabled', 'last_verified_at', 'last_error'])->map(fn ($provider) => ['name' => $provider->name, 'status' => $provider->last_verified_at ? 'verified' : ($provider->is_enabled ? 'enabled_unverified' : 'disabled'), 'last_verified_at' => $provider->last_verified_at, 'error' => $provider->last_error])->values()],
            'definitions' => $definitions,
            'generated_at' => Carbon::now()->toIso8601String(),
        ]]);
    }
}
