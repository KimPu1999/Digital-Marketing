<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceExpense;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\MarketingCampaign;
use App\Models\Project;
use App\Models\ProjectApproval;
use App\Models\ProjectTask;
use App\Models\QuoteRequest;
use App\Models\ResourceAllocation;
use Illuminate\Http\Request;

class AgencyDashboardController extends Controller
{
    public function overview(Request $request): mixed
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $scope = static function ($query) use ($from, $to): void {
            if ($from) $query->whereDate('created_at', '>=', $from);
            if ($to) $query->whereDate('created_at', '<=', $to);
        };
        $clients = Client::query(); $leads = Lead::query(); $quotes = QuoteRequest::query(); $campaigns = MarketingCampaign::query(); $projects = Project::query(); $tasks = ProjectTask::query()->whereNull('archived_at'); $invoices = FinanceInvoice::query(); $payments = FinancePayment::query()->where('status', 'confirmed'); $expenses = FinanceExpense::query();
        foreach ([$clients, $leads, $quotes, $campaigns, $projects, $tasks, $invoices, $payments, $expenses] as $query) $scope($query);
        $status = fn ($query): array => $query->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value): int => (int) $value)->toArray();
        $leadStatus = $status(clone $leads);
        foreach ($status(clone $quotes) as $key => $value) $leadStatus[$key] = ($leadStatus[$key] ?? 0) + $value;
        return response()->json(['data' => [
            'filters' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString(), 'timezone' => config('app.timezone')],
            'counts' => [
                'total_clients' => (clone $clients)->count(), 'active_clients' => (clone $clients)->where('status', 'active')->count(),
                'new_leads' => (clone $leads)->where('status', 'new')->count() + (clone $quotes)->where('status', 'new')->count(), 'qualified_leads' => (clone $leads)->where('status', 'qualified')->count() + (clone $quotes)->where('status', 'qualified')->count(),
                'active_campaigns' => (clone $campaigns)->whereIn('status', ['active', 'in_progress'])->count(), 'active_projects' => (clone $projects)->whereIn('status', ['active', 'in_progress'])->count(),
                'overdue_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', '<', today())->count(), 'pending_approvals' => ProjectApproval::where('status', 'pending')->count(),
                'outstanding_invoices' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->count(), 'confirmed_payments' => (clone $payments)->count(), 'approved_expenses' => (clone $expenses)->whereIn('status', ['approved', 'paid'])->count(),
            ],
            'leads_by_status' => $leadStatus,
            'projects_by_status' => $status(clone $projects), 'campaigns_by_status' => $status(clone $campaigns),
            'revenue_by_currency' => (clone $payments)->selectRaw('currency, SUM(amount) AS total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]),
            'expense_by_currency' => (clone $expenses)->whereIn('status', ['approved', 'paid'])->selectRaw('currency, SUM(amount) AS total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]),
            'utilization' => ['planned_hours' => (float) ResourceAllocation::whereBetween('starts_on', [$from ?? now()->startOfMonth()->toDateString(), $to ?? now()->endOfMonth()->toDateString()])->sum('planned_hours'), 'allocation_records' => ResourceAllocation::count()],
            'definitions' => ['revenue' => 'Confirmed finance payments grouped by original currency.', 'expenses' => 'Approved or paid finance expenses grouped by original currency.', 'utilization' => 'Recorded resource allocations only; it is not inferred availability or profitability.'],
        ]]);
    }
}
