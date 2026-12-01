<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\Lead;
use App\Models\MarketingCampaign;
use App\Models\PortfolioProject;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectTask;
use App\Models\QuoteRequest;
use App\Models\Service;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $dateFilter = static function ($query) use ($from, $to): void {
            if ($from) $query->whereDate('created_at', '>=', $from);
            if ($to) $query->whereDate('created_at', '<=', $to);
        };
        $leads = Lead::query();
        $quotes = QuoteRequest::query();
        $dateFilter($leads);
        $dateFilter($quotes);
        $recentLeads = (clone $leads)->latest()->limit(5)->get()->map(fn (Lead $lead) => [
            'id' => $lead->id,
            'type' => 'lead',
            'name' => $lead->full_name,
            'email' => $lead->email,
            'company_name' => $lead->company_name,
            'status' => $lead->status,
            'follow_up_at' => $lead->follow_up_at,
            'created_at' => $lead->created_at,
        ]);
        $recentQuotes = (clone $quotes)->with('service')->latest()->limit(5)->get()->map(fn (QuoteRequest $quote) => [
            'id' => $quote->id,
            'type' => 'quote_request',
            'name' => $quote->full_name,
            'email' => $quote->email,
            'company_name' => $quote->company_name,
            'service' => $quote->service?->title,
            'status' => $quote->status,
            'follow_up_at' => $quote->follow_up_at,
            'created_at' => $quote->created_at,
        ]);

        $statusCounts = [];
        foreach ([$this->statusTotals(clone $leads), $this->statusTotals(clone $quotes)] as $totals) {
            foreach ($totals as $status => $total) $statusCounts[$status] = ($statusCounts[$status] ?? 0) + $total;
        }
        $serviceCounts = (clone $quotes)->with('service:id,title')->get()->groupBy(fn (QuoteRequest $quote) => $quote->service?->title ?? 'Unspecified')->map->count()->toArray();
        $projects = Project::query(); $tasks = ProjectTask::query()->whereNull('archived_at'); $campaigns = MarketingCampaign::query(); $clients = Client::query(); $invoices = FinanceInvoice::query(); $payments = FinancePayment::query()->where('status', 'confirmed');
        foreach ([$projects, $tasks, $campaigns, $clients, $invoices, $payments] as $query) $dateFilter($query);
        $recentActivity = ProjectActivity::with(['project:id,name', 'actor:id,name'])->latest()->limit(8)->get()->map(fn (ProjectActivity $activity): array => ['id' => $activity->id, 'type' => 'project', 'title' => $activity->description ?? $activity->event_type, 'project' => $activity->project?->name, 'actor' => $activity->actor?->name, 'created_at' => $activity->created_at, 'route' => $activity->project ? '/admin/projects/detail/'.$activity->project_id : '/admin/projects']);

        return response()->json([
            'data' => [
                'filters' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString(), 'timezone' => config('app.timezone')],
                'counts' => [
                    'total_leads' => (clone $leads)->count() + (clone $quotes)->count(),
                    'new_leads' => (clone $leads)->where('status', 'new')->count() + (clone $quotes)->where('status', 'new')->count(),
                    'qualified_leads' => (clone $leads)->where('status', 'qualified')->count() + (clone $quotes)->where('status', 'qualified')->count(),
                    'published_services' => Service::where('status', 'published')->count(),
                    'published_blog_posts' => BlogPost::where('status', 'published')->count(),
                    'published_portfolio_projects' => PortfolioProject::where('status', 'published')->count(),
                    'active_clients' => (clone $clients)->where('status', 'active')->count(),
                    'active_campaigns' => (clone $campaigns)->whereIn('status', ['active', 'in_progress'])->count(),
                    'active_projects' => (clone $projects)->whereIn('status', ['active', 'in_progress'])->count(),
                    'open_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->count(),
                    'overdue_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', '<', today())->count(),
                    'outstanding_invoices' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->count(),
                    'confirmed_payments' => (clone $payments)->count(),
                ],
                'leads_by_status' => $statusCounts,
                'leads_by_service' => $serviceCounts,
                'follow_ups_due' => (clone $leads)->whereNotNull('follow_up_at')->where('follow_up_at', '<=', now())->count() + (clone $quotes)->whereNotNull('follow_up_at')->where('follow_up_at', '<=', now())->count(),
                'recent_inquiries' => $recentLeads->concat($recentQuotes)->sortByDesc('created_at')->values()->take(8)->values(),
                'tasks' => (clone $tasks)->with('project:id,name')->whereNotIn('status', ['completed', 'cancelled'])->orderByRaw('due_date is null, due_date asc')->limit(8)->get(['id', 'project_id', 'title', 'status', 'priority', 'due_date'])->map(fn (ProjectTask $task): array => ['id' => $task->id, 'title' => $task->title, 'status' => $task->status, 'priority' => $task->priority, 'due_date' => $task->due_date, 'project' => $task->project?->name, 'route' => '/admin/projects/detail/'.$task->project_id]),
                'activity' => $recentActivity,
                'financial' => ['confirmed_payment_total_by_currency' => (clone $payments)->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]), 'outstanding_invoice_total_by_currency' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->selectRaw('currency, SUM(total - paid_amount - credit_amount) as total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total])],
            ],
        ]);
    }

    private function statusTotals($query): array
    {
        return $query->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total)->toArray();
    }
}
