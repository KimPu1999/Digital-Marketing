<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessIntelligenceService
{
    public function __construct(private readonly FinanceMoney $money) {}

    /** @return array<string, array<string, mixed>> */
    public function metricRegistry(): array
    {
        $definitions = [
            'confirmed_payments' => $this->definition('Confirmed customer payments', 'finance_payments', 'sum', 'currency', 'confirmed_at', 'finance.dashboard.read'),
            'invoiced_sales' => $this->definition('Invoiced sales', 'finance_invoices', 'sum', 'currency', 'created_at', 'finance.dashboard.read'),
            'outstanding_receivables' => $this->definition('Outstanding receivables', 'finance_invoices', 'sum', 'currency', null, 'finance.dashboard.read'),
            'cash_expenses' => $this->definition('Cash expenses', 'finance_expenses', 'sum', 'currency', 'paid_at', 'finance.dashboard.read'),
            'active_clients' => $this->definition('Active clients', 'clients', 'distinct_count', 'count', null, 'crm.read'),
            'new_clients' => $this->definition('New clients', 'clients', 'count', 'count', 'created_at', 'crm.read'),
            'qualified_leads' => $this->definition('Qualified leads', 'leads', 'count', 'count', 'created_at', 'crm.read'),
            'won_opportunities' => $this->definition('Won opportunities', 'deals', 'count', 'count', 'won_at', 'crm.read'),
            'active_projects' => $this->definition('Active projects', 'projects', 'count', 'count', null, 'projects.read'),
            'completed_projects' => $this->definition('Completed projects', 'projects', 'count', 'count', 'actual_completion_date', 'projects.read'),
            'overdue_projects' => $this->definition('Overdue projects', 'projects', 'count', 'count', 'expected_end_date', 'projects.read'),
            'active_campaigns' => $this->definition('Active campaigns', 'marketing_campaigns', 'count', 'count', null, 'marketing.read'),
            'marketing_spend' => $this->definition('Verified marketing spend', 'campaign_metrics', 'sum', 'currency', 'metric_date', 'marketing.read'),
            'active_subscriptions' => $this->definition('Active subscriptions', 'finance_subscriptions', 'count', 'count', null, 'finance.subscriptions.read'),
            'monthly_recurring_revenue' => $this->definition('Monthly recurring revenue', 'finance_subscriptions', 'sum', 'currency', null, 'finance.subscriptions.read'),
            'open_support_tickets' => $this->definition('Open support tickets', 'support_tickets', 'count', 'count', null, 'support.read'),
            'analytics_events' => $this->definition('Tracked analytics events', 'analytics_events', 'count', 'count', 'occurred_at', 'analytics.events.view'),
            'sessions' => $this->definition('Analytics sessions', 'analytics_sessions', 'count', 'count', 'started_at', 'analytics.view'),
            'conversion_events' => $this->definition('Conversion events', 'conversion_events', 'count', 'count', 'occurred_at', 'analytics.conversions.manage'),
        ];

        $registry = [];
        foreach ($definitions as $key => $definition) {
            $registry[$key] = array_merge($definition, ['key' => $key]);
        }

        return $registry;
    }

    /** @return array<string, mixed> */
    public function dashboard(Request $request): array
    {
        [$from, $to] = $this->period($request);
        $previous = $this->previousPeriod($from, $to);
        $current = $this->metrics($from, $to, $request);
        $prior = $this->metrics($previous[0], $previous[1], $request);

        $kpis = [];
        foreach ($this->metricRegistry() as $key => $definition) {
            $value = $current[$key] ?? null;
            $before = $prior[$key] ?? null;
            $kpis[$key] = [
                'value' => $value,
                'previous' => $before,
                'change' => $this->change($value, $before),
                'definition' => $definition,
                'available' => $value !== null,
            ];
        }

        $leads = $current['leads_created'] ?? 0;
        $converted = $current['converted_leads'] ?? 0;
        $kpis['lead_conversion_rate'] = [
            'value' => $leads > 0 ? round(($converted / $leads) * 100, 2) : null,
            'previous' => ($prior['leads_created'] ?? 0) > 0 ? round((($prior['converted_leads'] ?? 0) / $prior['leads_created']) * 100, 2) : null,
            'change' => null,
            'definition' => $this->definition('Lead conversion rate', 'leads', 'ratio_of_aggregated_values', 'percent', 'created_at', 'crm.read') + ['numerator' => 'converted_leads', 'denominator' => 'leads_created'],
            'available' => $leads > 0,
        ];

        return [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'client_id' => $request->integer('client_id') ?: null, 'currency' => $request->filled('currency') ? strtoupper($request->string('currency')->toString()) : null],
            'comparison' => ['from' => $previous[0]->toDateString(), 'to' => $previous[1]->toDateString(), 'mode' => $request->string('comparison', 'previous_period')->toString()],
            'kpis' => $kpis,
            'trends' => $this->trends($from, $to, $request),
            'availability' => $this->availability($current),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function section(string $section, Request $request): array
    {
        $dashboard = $this->dashboard($request);
        $keys = match ($section) {
            'finance' => ['confirmed_payments', 'invoiced_sales', 'outstanding_receivables', 'cash_expenses', 'monthly_recurring_revenue'],
            'crm', 'customers', 'leads', 'sales' => ['active_clients', 'new_clients', 'qualified_leads', 'won_opportunities', 'lead_conversion_rate'],
            'projects', 'tasks', 'team' => ['active_projects', 'completed_projects', 'overdue_projects'],
            'marketing' => ['active_campaigns', 'marketing_spend'],
            'subscriptions' => ['active_subscriptions', 'monthly_recurring_revenue'],
            'support' => ['open_support_tickets'],
            default => array_keys($dashboard['kpis']),
        };
        $dashboard['section'] = $section;
        $dashboard['kpis'] = array_intersect_key($dashboard['kpis'], array_flip($keys));

        return $dashboard;
    }

    /** @return array<string, mixed> */
    public function reportPreview(array $configuration, Request $request): array
    {
        $metrics = $configuration['metrics'] ?? array_keys($this->metricRegistry());
        $unknown = array_diff($metrics, array_keys($this->metricRegistry()));
        abort_if($unknown, 422, 'The report contains unsupported metrics.');
        $result = $this->dashboard($request);
        $result['kpis'] = array_intersect_key($result['kpis'], array_flip($metrics));
        $result['report'] = ['dimensions' => $configuration['dimensions'] ?? [], 'filters' => $configuration['filters'] ?? []];

        return $result;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function period(Request $request): array
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        abort_if($from->gt($to), 422, 'The analytics start date must be before the end date.');

        return [$from, $to];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function previousPeriod(Carbon $from, Carbon $to): array
    {
        $days = max(1, $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
        $previousTo = $from->copy()->subDay()->endOfDay();

        return [$previousTo->copy()->subDays($days - 1)->startOfDay(), $previousTo];
    }

    /** @return array<string, mixed> */
    private function metrics(Carbon $from, Carbon $to, Request $request): array
    {
        $currency = $request->filled('currency') ? strtoupper($request->string('currency')->toString()) : null;
        $clientId = $request->integer('client_id') ?: null;
        $metrics = [];

        $payments = DB::table('finance_payments')->where('status', 'confirmed')->whereBetween('confirmed_at', [$from, $to])->when($currency, fn ($q) => $q->where('currency', $currency))->when($clientId, fn ($q) => $q->where('client_id', $clientId))->get(['amount', 'currency']);
        $metrics['confirmed_payments'] = $this->groupMoney($payments);

        $invoices = DB::table('finance_invoices')->where('status', '!=', 'void')->whereBetween('created_at', [$from, $to])->when($currency, fn ($q) => $q->where('currency', $currency))->when($clientId, fn ($q) => $q->where('client_id', $clientId))->get(['total', 'paid_amount', 'credit_amount', 'currency', 'due_date']);
        $metrics['invoiced_sales'] = $this->groupMoney($invoices, 'total');
        $outstanding = [];
        foreach ($invoices as $invoice) {
            $balance = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if ($this->money->compare($balance, '0') > 0) {
                $outstanding[$invoice->currency] = $this->money->add($outstanding[$invoice->currency] ?? '0', $balance);
            }
        }
        $metrics['outstanding_receivables'] = $outstanding ?: null;

        $expenses = DB::table('finance_expenses')->where('status', 'paid')->whereBetween('paid_at', [$from, $to])->when($currency, fn ($q) => $q->where('currency', $currency))->when($clientId, fn ($q) => $q->where('client_id', $clientId))->get(['amount', 'currency']);
        $metrics['cash_expenses'] = $this->groupMoney($expenses);

        $clientQuery = DB::table('clients')->whereNull('deleted_at');
        $metrics['active_clients'] = (clone $clientQuery)->where('status', 'active')->count();
        $metrics['new_clients'] = (clone $clientQuery)->whereBetween('created_at', [$from, $to])->count();

        $leadQuery = DB::table('leads')->whereNull('deleted_at')->whereBetween('created_at', [$from, $to]);
        $metrics['leads_created'] = (clone $leadQuery)->count();
        $metrics['qualified_leads'] = (clone $leadQuery)->where(function ($q): void {
            $q->where('status', 'qualified')->orWhere('qualification_status', 'qualified');
        })->count();
        $metrics['converted_leads'] = (clone $leadQuery)->whereNotNull('converted_at')->count();

        $deals = DB::table('deals')->whereNull('deleted_at')->whereBetween('created_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId))->get(['won_at', 'lost_at']);
        $metrics['won_opportunities'] = $deals->whereNotNull('won_at')->count();

        $projectQuery = DB::table('projects')->whereNull('deleted_at')->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $metrics['active_projects'] = (clone $projectQuery)->whereNotIn('status', ['draft', 'completed', 'cancelled', 'archived'])->count();
        $metrics['completed_projects'] = (clone $projectQuery)->where('status', 'completed')->whereBetween('actual_completion_date', [$from->toDateString(), $to->toDateString()])->count();
        $metrics['overdue_projects'] = (clone $projectQuery)->whereNotIn('status', ['completed', 'cancelled', 'archived'])->whereDate('expected_end_date', '<', today())->count();

        $campaignQuery = DB::table('marketing_campaigns')->whereNull('deleted_at')->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $metrics['active_campaigns'] = (clone $campaignQuery)->whereIn('status', ['active', 'running', 'in_progress'])->count();
        $spend = DB::table('campaign_metrics')->whereIn('metric', ['spend', 'ad_spend', 'advertising_spend'])->whereBetween('metric_date', [$from->toDateString(), $to->toDateString()])->when($currency, fn ($q) => $q->where('currency', $currency))->when($clientId, fn ($q) => $q->whereIn('campaign_id', (clone $campaignQuery)->select('id')))->get(['value', 'currency']);
        $metrics['marketing_spend'] = $this->groupMoney($spend, 'value');

        $subscriptions = DB::table('finance_subscriptions')->whereIn('status', ['active', 'trialing'])->when($currency, fn ($q) => $q->where('currency', $currency))->when($clientId, fn ($q) => $q->where('client_id', $clientId))->get(['amount', 'currency', 'billing_frequency']);
        $metrics['active_subscriptions'] = $subscriptions->count();
        $mrr = [];
        foreach ($subscriptions as $subscription) {
            $monthly = $subscription->billing_frequency === 'annual' ? bcdiv((string) $subscription->amount, '12', 8) : (string) $subscription->amount;
            $mrr[$subscription->currency] = $this->money->add($mrr[$subscription->currency] ?? '0', $monthly);
        }
        $metrics['monthly_recurring_revenue'] = $mrr ?: null;

        $metrics['open_support_tickets'] = DB::table('support_tickets')->whereIn('status', ['open', 'in_progress', 'waiting_for_customer', 'waiting_for_support'])->when($clientId, fn ($q) => $q->where('client_id', $clientId))->count();

        $eventQuery = DB::table('analytics_events')->whereBetween('occurred_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId));
        $metrics['analytics_events'] = (clone $eventQuery)->count();
        $metrics['sessions'] = DB::table('analytics_sessions')->whereBetween('started_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId))->count();
        $metrics['conversion_events'] = DB::table('conversion_events')->whereBetween('occurred_at', [$from, $to])->when($clientId, fn ($q) => $q->where('client_id', $clientId))->count();

        return $metrics;
    }

    /** @return array<string, array<string, mixed>> */
    private function trends(Carbon $from, Carbon $to, Request $request): array
    {
        $currency = $request->filled('currency') ? strtoupper($request->string('currency')->toString()) : null;
        $payments = DB::table('finance_payments')->where('status', 'confirmed')->whereBetween('confirmed_at', [$from, $to])->when($currency, fn ($q) => $q->where('currency', $currency))->get(['confirmed_at', 'currency', 'amount']);
        $trends = [];
        foreach ($payments as $payment) {
            if (! $payment->confirmed_at || ! $payment->currency) {
                continue;
            }
            $period = Carbon::parse($payment->confirmed_at)->format('Y-m');
            $key = $period.'|'.$payment->currency;
            $trends[$key] ??= ['period' => $period, 'metric' => 'confirmed_payments', 'currency' => $payment->currency, 'value' => '0'];
            $trends[$key]['value'] = $this->money->add($trends[$key]['value'], (string) $payment->amount);
        }
        usort($trends, fn (array $left, array $right): int => [$left['period'], $left['currency']] <=> [$right['period'], $right['currency']]);

        return array_values($trends);
    }

    /** @return array<string, mixed> */
    private function availability(array $metrics): array
    {
        $available = [];
        foreach ($this->metricRegistry() as $key => $definition) {
            $available[$key] = ['available' => ($metrics[$key] ?? null) !== null, 'source' => $definition['data_source'], 'freshness' => $definition['freshness']];
        }

        return $available;
    }

    private function change(mixed $value, mixed $previous): ?float
    {
        if (! is_numeric($value) || ! is_numeric($previous) || (float) $previous === 0.0) {
            return null;
        }

        return round((((float) $value - (float) $previous) / abs((float) $previous)) * 100, 2);
    }

    /** @return array<string, string>|null */
    private function groupMoney(iterable $rows, string $field = 'amount'): ?array
    {
        $result = [];
        foreach ($rows as $row) {
            if (! $row->currency) {
                continue;
            }
            $result[$row->currency] = $this->money->add($result[$row->currency] ?? '0', (string) $row->{$field});
        }

        return $result ?: null;
    }

    /** @return array<string, mixed> */
    private function definition(string $name, string $source, string $aggregation, string $unit, ?string $dateField, string $permission): array
    {
        return ['key' => str($name)->snake()->toString(), 'name' => $name, 'description' => $name.' calculated from authoritative '.$source.' records.', 'data_source' => $source, 'aggregation' => $aggregation, 'unit' => $unit, 'currency_behavior' => $unit === 'currency' ? 'group_by_currency' : 'none', 'date_field' => $dateField, 'dimensions' => ['date', 'client', 'currency'], 'required_permission' => $permission, 'freshness' => 'live', 'definition_version' => 1];
    }
}
