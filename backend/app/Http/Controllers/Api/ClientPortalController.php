<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinanceOrder;
use App\Models\FinancePayment;
use App\Models\FinancePaymentMethod;
use App\Models\FinancePaymentProof;
use App\Models\FinanceReceipt;
use App\Models\FinanceRefund;
use App\Models\FinanceSubscription;
use App\Models\MarketingCampaign;
use App\Models\MarketingReport;
use App\Models\Project;
use App\Services\FinanceMoney;
use App\Services\ClientContextService;
use App\Services\ClientMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientPortalController extends Controller
{
    public function __construct(private readonly FinanceMoney $money, private readonly ClientContextService $clientContext, private readonly ClientMembershipService $memberships) {}

    public function dashboard(Request $request)
    {
        $ids = $this->clientIds($request);
        $projects = $this->visibleProjects($ids);
        $campaigns = MarketingCampaign::whereIn('client_id', $ids);
        $invoices = FinanceInvoice::whereIn('client_id', $ids)->whereNotIn('status', ['draft', 'void']);
        $subscriptions = FinanceSubscription::whereIn('client_id', $ids)->whereIn('status', ['active', 'trialing']);
        $payments = FinancePayment::whereIn('client_id', $ids)->where('status', 'confirmed');
        $services = FinanceSubscription::whereIn('client_id', $ids)->where('client_visible', true)->whereIn('status', ['active', 'trialing']);
        $orders = DB::table('finance_orders')->whereIn('client_id', $ids);
        $documents = DB::table('project_documents')->whereIn('project_id', (clone $projects)->pluck('id'))->where('visibility', 'customer');
        $reports = MarketingReport::whereIn('client_id', $ids)->where('status', 'published');
        $campaignIds = (clone $campaigns)->pluck('id');
        $campaignMetrics = DB::table('campaign_metrics')->whereIn('campaign_id', $campaignIds)->select(['metric', 'currency', DB::raw('SUM(value) as value'), DB::raw('MAX(synchronized_at) as last_synchronized_at')])->groupBy('metric', 'currency')->get();
        $outstanding = (clone $invoices)->selectRaw('currency, SUM(total - paid_amount - credit_amount) AS total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]);
        $confirmed = (clone $payments)->selectRaw('currency, SUM(amount) AS total')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => (float) $row->total]);

        return response()->json(['data' => [
            'membership' => $this->membershipSummary($request->user(), $ids),
            'counts' => ['projects' => (clone $projects)->count(), 'active_projects' => (clone $projects)->whereIn('status', ['planning', 'active', 'in_review'])->count(), 'campaigns' => (clone $campaigns)->whereNotIn('status', ['draft', 'archived'])->count(), 'active_services' => (clone $services)->count(), 'orders' => (clone $orders)->count(), 'shared_documents' => (clone $documents)->count(), 'published_reports' => (clone $reports)->count(), 'pending_approvals' => DB::table('client_approval_requests')->whereIn('client_id', $ids)->where('status', 'pending')->count(), 'open_tickets' => DB::table('support_tickets')->whereIn('client_id', $ids)->whereIn('status', ['open', 'in_progress', 'waiting_for_customer', 'waiting_for_support'])->count(), 'outstanding_invoices' => (clone $invoices)->whereIn('status', ['issued', 'partially_paid', 'overdue'])->count(), 'confirmed_payments' => (clone $payments)->count()],
            'projects' => (clone $projects)->select(['id', 'identifier', 'name', 'status', 'start_date', 'expected_end_date', 'customer_summary'])->withCount('milestones')->latest()->limit(5)->get(),
            'invoices' => (clone $invoices)->select(['id', 'number', 'currency', 'total', 'paid_amount', 'credit_amount', 'status', 'due_date'])->latest()->limit(5)->get(),
            'subscriptions' => (clone $subscriptions)->select(['id', 'number', 'currency', 'amount', 'billing_frequency', 'status', 'next_billing_at'])->latest()->limit(5)->get(),
            'analytics' => $campaignMetrics,
            'financial' => ['outstanding_by_currency' => $outstanding, 'confirmed_by_currency' => $confirmed],
            'definitions' => ['analytics' => 'Aggregated campaign metrics from client-scoped campaign records; provider availability and synchronization time are preserved.', 'outstanding' => 'Issued, partially paid, and overdue invoice totals less paid amounts and credits.', 'confirmed_payments' => 'Finance payments with confirmed status only.'],
        ]]);
    }

    public function profile(Request $request)
    {
        return new UserResource($request->user()->load('roles'));
    }

    public function membership(Request $request)
    {
        $context = $this->clientContext->resolve($request);

        return response()->json([
            'account' => ['id' => $context['user']->id, 'status' => $context['user']->status, 'email_verified' => $context['user']->hasVerifiedEmail()],
            'membership' => $context['membership'],
            'organizations' => $this->clientContext->organizations($context),
            'selected_organization_id' => $context['current_client_id'],
            'capabilities' => ['can_create_tickets' => $context['membership']['can_create_tickets']],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:50'], 'company_name' => ['nullable', 'string', 'max:255'], 'timezone' => ['required', 'timezone'], 'language' => ['required', 'string', 'max:10']]);
        $request->user()->update($data);

        return new UserResource($request->user()->fresh()->load('roles'));
    }

    public function settings(Request $request)
    {
        $settings = DB::table('client_preferences')->where('user_id', $request->user()->id)->first();

        return response()->json(['data' => $settings ?: ['theme' => $request->user()->theme ?? 'system', 'timezone' => $request->user()->timezone ?? 'Asia/Yangon', 'language' => $request->user()->language ?? 'en', 'notification_preferences' => []]]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate(['theme' => ['sometimes', 'in:system,light,dark'], 'timezone' => ['sometimes', 'timezone'], 'language' => ['sometimes', 'string', 'max:10'], 'preferred_contact_method' => ['nullable', 'string', 'max:50'], 'notification_preferences' => ['nullable', 'array']]);
        DB::table('client_preferences')->updateOrInsert(['user_id' => $request->user()->id], $data + ['updated_at' => now(), 'created_at' => now()]);
        $request->user()->update(array_intersect_key($data, array_flip(['theme', 'timezone', 'language'])));

        return $this->settings($request);
    }

    public function memberships(Request $request)
    {
        $memberships = DB::table('client_memberships')->where('user_id', $request->user()->id)->orderBy('created_at')->get();
        $legacy = Client::where('user_id', $request->user()->id)->get(['id', 'identifier', 'full_name', 'company_id', 'membership_verified_at', 'status']);

        return response()->json(['data' => ['memberships' => $memberships, 'linked_clients' => $legacy], 'membership' => $this->memberships->summary($request->user())]);
    }

    public function projects(Request $request)
    {
        $query = $this->visibleProjects($this->clientIds($request))->select(['id', 'identifier', 'name', 'description', 'client_id', 'status', 'priority', 'start_date', 'expected_end_date', 'customer_summary', 'currency', 'client_visible'])->with(['milestones' => fn ($q) => $q->select(['id', 'project_id', 'name', 'target_date', 'status', 'completed_at'])->orderBy('target_date')]);
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()));
        $query->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->toString().'%'));

        return response()->json(['data' => $query->latest()->paginate($this->perPage($request))]);
    }

    public function services(Request $request)
    {
        $clientIds = $this->clientIds($request);

        return response()->json(['data' => FinanceSubscription::whereIn('client_id', $clientIds)->where('client_visible', true)->with(['items.service', 'items.package'])->whereIn('status', ['active', 'trialing', 'paused', 'completed'])->latest()->paginate($this->perPage($request))]);
    }

    public function service(Request $request, int $id)
    {
        $subscription = FinanceSubscription::whereIn('client_id', $this->clientIds($request))->where('client_visible', true)->whereIn('status', ['active', 'trialing', 'paused', 'completed'])->with(['items.service', 'items.package'])->findOrFail($id);
        return response()->json(['data' => $subscription]);
    }

    public function orders(Request $request)
    {
        $query = FinanceOrder::whereIn('client_id', $this->clientIds($request))
            ->with(['items.service:id,title,slug', 'items.package:id,name', 'invoice:id,order_id,number,status,total,paid_amount,due_date'])
            ->when($request->filled('status'), fn ($q) => $q->where('fulfillment_status', $request->string('status')->toString()))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')->toString()))
            ->when($request->filled('search'), fn ($q) => $q->where(function ($inner) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $inner->where('number', 'like', $term)->orWhereHas('items', fn ($items) => $items->where('description', 'like', $term));
            }))
            ->latest('ordered_at')->latest('id');

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function order(Request $request, int $id)
    {
        $order = FinanceOrder::whereIn('client_id', $this->clientIds($request))
            ->with(['items.service:id,title,slug', 'items.package:id,name', 'invoice:id,order_id,number,status,total,paid_amount,due_date'])
            ->whereKey($id)->firstOrFail();

        return response()->json(['data' => $order, 'actions' => [
            'can_request_cancellation' => in_array($order->fulfillment_status, ['pending', 'draft'], true),
        ]]);
    }

    public function project(Request $request, int $id)
    {
        $project = $this->visibleProjects($this->clientIds($request))->whereKey($id)->firstOrFail();

        return response()->json(['data' => $project->load(['milestones', 'deliverables' => fn ($query) => $query->where('customer_visible', true)->with('versions'), 'documents' => fn ($query) => $query->where('visibility', 'customer'), 'approvals'])]);
    }

    public function campaigns(Request $request)
    {
        $query = MarketingCampaign::whereIn('client_id', $this->clientIds($request))->whereNotIn('status', ['draft', 'archived'])->select(['id', 'client_id', 'project_id', 'name', 'campaign_type', 'status', 'start_date', 'end_date', 'customer_summary', 'objectives', 'channels'])->with(['objectives', 'channels'])->latest();

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function analytics(Request $request)
    {
        $campaignIds = MarketingCampaign::whereIn('client_id', $this->clientIds($request))->pluck('id');
        $query = DB::table('campaign_metrics')->whereIn('campaign_id', $campaignIds)->when($request->filled('from'), fn ($q) => $q->whereDate('metric_date', '>=', $request->date('from')))->when($request->filled('to'), fn ($q) => $q->whereDate('metric_date', '<=', $request->date('to')))->select(['metric', 'currency', DB::raw('SUM(value) as value'), DB::raw('MAX(synchronized_at) as last_synchronized_at')])->groupBy('metric', 'currency')->orderBy('metric');

        return response()->json(['data' => $query->get()]);
    }

    public function reports(Request $request)
    {
        $query = MarketingReport::whereIn('client_id', $this->clientIds($request))->where('status', 'published')->when($request->filled('campaign_id'), fn ($q) => $q->where('campaign_id', $request->integer('campaign_id')))->latest('published_at');

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function documents(Request $request)
    {
        $projectIds = Project::whereIn('client_id', $this->clientIds($request))->pluck('id');

        return response()->json(['data' => DB::table('project_documents')->whereIn('project_id', $projectIds)->where('visibility', 'customer')->latest()->paginate($this->perPage($request))]);
    }

    public function quotations(Request $request)
    {
        return response()->json(['data' => DB::table('crm_quotations')->whereIn('client_id', $this->clientIds($request))->whereIn('status', ['approved', 'sent', 'accepted', 'rejected', 'expired'])->latest()->paginate($this->perPage($request))]);
    }

    public function acceptQuotation(Request $request, int $id)
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $quote = DB::transaction(function () use ($request, $id, $data) {
            $quote = DB::table('crm_quotations')->whereIn('client_id', $this->clientIds($request))->where('id', $id)->lockForUpdate()->first();
            abort_unless($quote, 404);
            abort_if((int) $quote->version !== (int) $data['version'], 409, 'This quotation version is no longer current.');
            if ($quote->status === 'accepted') {
                return $quote;
            }
            abort_unless(in_array($quote->status, ['approved', 'sent'], true), 422, 'This quotation is not eligible for acceptance.');
            abort_if($quote->valid_until && now()->startOfDay()->gt($quote->valid_until), 422, 'This quotation has expired.');
            DB::table('crm_quotations')->where('id', $id)->update(['status' => 'accepted', 'accepted_at' => now(), 'updated_at' => now()]);

            return DB::table('crm_quotations')->find($id);
        });

        return response()->json(['data' => $quote]);
    }

    public function contracts(Request $request)
    {
        return response()->json(['data' => DB::table('finance_contracts')->whereIn('client_id', $this->clientIds($request))->whereIn('status', ['approved', 'sent', 'accepted', 'active', 'completed'])->latest()->paginate($this->perPage($request))]);
    }

    public function acceptContract(Request $request, int $id)
    {
        $contract = DB::table('finance_contracts')->whereIn('client_id', $this->clientIds($request))->where('id', $id)->whereIn('status', ['approved', 'sent'])->first();
        abort_unless($contract, 404);
        DB::table('finance_contracts')->where('id', $id)->update(['status' => 'accepted', 'accepted_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => DB::table('finance_contracts')->find($id)]);
    }

    public function invoices(Request $request)
    {
        $query = FinanceInvoice::whereIn('client_id', $this->clientIds($request))->whereNotIn('status', ['draft', 'void'])->with('items')->latest();
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()));

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function payments(Request $request)
    {
        return response()->json(['data' => FinancePayment::whereIn('client_id', $this->clientIds($request))->latest()->paginate($this->perPage($request))]);
    }

    public function paymentMethods(Request $request)
    {
        $currency = strtoupper($request->query('currency', 'USD'));
        $methods = FinancePaymentMethod::where('is_active', true)->where('is_visible', true)->orderBy('sort_order')->get()->filter(fn ($method) => ! $method->supported_currencies || in_array($currency, $method->supported_currencies, true))->values();

        return response()->json(['data' => $methods]);
    }

    public function paymentProofs(Request $request)
    {
        return response()->json(['data' => FinancePaymentProof::whereIn('client_id', $this->clientIds($request))->latest()->paginate($this->perPage($request))]);
    }

    public function submitPaymentProof(Request $request)
    {
        $data = $request->validate(['invoice_id' => ['required', 'integer', 'exists:finance_invoices,id'], 'payment_method_id' => ['required', 'integer', 'exists:finance_payment_methods,id'], 'amount' => ['required', 'numeric', 'gt:0'], 'currency' => ['required', 'string', 'size:3'], 'transfer_date' => ['required', 'date'], 'transaction_reference' => ['required', 'string', 'max:190'], 'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $clientIds = $this->clientIds($request);
        $invoice = FinanceInvoice::whereIn('client_id', $clientIds)->whereKey($data['invoice_id'])->whereNotIn('status', ['draft', 'void'])->firstOrFail();
        $paymentMethod = FinancePaymentMethod::query()->whereKey($data['payment_method_id'])->where('is_active', true)->where('is_visible', true)->firstOrFail();
        abort_if(FinancePaymentProof::where('client_id', $invoice->client_id)->where('transaction_reference', $data['transaction_reference'])->exists(), 422, 'This payment reference was already submitted.');
        abort_if(strtoupper($data['currency']) !== strtoupper($invoice->currency), 422, 'Payment currency must match the invoice currency.');
        $outstanding = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
        abort_if($this->money->compare((string) $data['amount'], $outstanding) > 0, 422, 'Payment amount exceeds the invoice balance.');
        $currency = strtoupper($data['currency']);
        abort_if($paymentMethod->supported_currencies && ! in_array($currency, $paymentMethod->supported_currencies, true), 422, 'This payment method does not support the invoice currency.');
        abort_if($paymentMethod->minimum_amount !== null && $this->money->compare((string) $data['amount'], (string) $paymentMethod->minimum_amount) < 0, 422, 'Payment amount is below the method minimum.');
        abort_if($paymentMethod->maximum_amount !== null && $this->money->compare((string) $data['amount'], (string) $paymentMethod->maximum_amount) > 0, 422, 'Payment amount exceeds the method maximum.');
        $file = $data['file'];
        $path = $file->store('client-payment-proofs', 'local');
        $proof = FinancePaymentProof::create(['client_id' => $invoice->client_id, 'user_id' => $request->user()->id, 'invoice_id' => $invoice->id, 'payment_method_id' => $data['payment_method_id'], 'amount' => $data['amount'], 'currency' => $currency, 'transfer_date' => $data['transfer_date'], 'transaction_reference' => $data['transaction_reference'], 'disk' => 'local', 'file_path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(), 'status' => 'submitted', 'submitted_at' => now(), 'notes' => $data['notes'] ?? null]);

        return response()->json(['data' => $proof], 201);
    }

    public function receipts(Request $request)
    {
        $paymentIds = FinancePayment::whereIn('client_id', $this->clientIds($request))->pluck('id');

        return response()->json(['data' => FinanceReceipt::whereIn('payment_id', $paymentIds)->latest()->paginate($this->perPage($request))]);
    }

    public function subscriptions(Request $request)
    {
        return response()->json(['data' => FinanceSubscription::whereIn('client_id', $this->clientIds($request))->with('items')->latest()->paginate($this->perPage($request))]);
    }

    public function refunds(Request $request)
    {
        $paymentIds = FinancePayment::whereIn('client_id', $this->clientIds($request))->pluck('id');

        return response()->json(['data' => FinanceRefund::whereIn('payment_id', $paymentIds)->latest()->paginate($this->perPage($request))]);
    }

    public function requestRefund(Request $request)
    {
        $data = $request->validate(['payment_id' => ['required', 'integer', 'exists:finance_payments,id'], 'invoice_id' => ['nullable', 'integer', 'exists:finance_invoices,id'], 'amount' => ['required', 'numeric', 'gt:0'], 'reason' => ['required', 'string', 'max:2000']]);
        $payment = FinancePayment::whereIn('client_id', $this->clientIds($request))->whereKey($data['payment_id'])->firstOrFail();
        abort_unless($payment->status === 'confirmed', 422, 'Only confirmed payments can be refunded.');
        $refunded = (string) FinanceRefund::where('payment_id', $payment->id)->whereNotIn('status', ['rejected', 'cancelled'])->sum('amount');
        abort_if($this->money->compare((string) $data['amount'], $this->money->subtract((string) $payment->amount, $refunded)) > 0, 422, 'Refund exceeds the remaining payment amount.');
        if (! empty($data['invoice_id'])) {
            abort_unless(FinanceInvoice::whereIn('client_id', $this->clientIds($request))->whereKey($data['invoice_id'])->exists(), 404);
        }
        $refund = FinanceRefund::create($data + ['number' => 'REF-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'currency' => $payment->currency, 'requested_by' => $request->user()->id, 'status' => 'requested']);

        return response()->json(['data' => $refund], 201);
    }

    public function approvals(Request $request)
    {
        return response()->json(['data' => DB::table('client_approval_requests')->whereIn('client_id', $this->clientIds($request))->latest()->paginate($this->perPage($request))]);
    }

    public function decideApproval(Request $request, int $id)
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected,changes_requested'], 'response' => ['nullable', 'string', 'max:4000'], 'version' => ['required', 'integer', 'min:1']]);
        $approval = DB::table('client_approval_requests')->whereIn('client_id', $this->clientIds($request))->where('id', $id)->first();
        abort_unless($approval, 404);
        abort_if($approval->status !== 'pending' || (int) $approval->version !== (int) $data['version'], 409, 'This approval request is no longer current.');
        DB::table('client_approval_requests')->where('id', $id)->update(['status' => $data['decision'], 'response' => $data['response'] ?? null, 'responded_by' => $request->user()->id, 'responded_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => DB::table('client_approval_requests')->find($id)]);
    }

    public function tickets(Request $request)
    {
        $context = $this->clientContext->resolve($request);
        $clientIds = $this->clientIds($request);
        $organizations = $this->clientContext->organizations($context);
        $tickets = DB::table('support_tickets')->whereIn('client_id', $clientIds);
        $stats = ['total' => (clone $tickets)->count()];
        foreach (['open', 'in_progress', 'waiting_for_customer', 'waiting_for_support', 'resolved', 'closed'] as $status) $stats[$status] = (clone $tickets)->where('status', $status)->count();

        return response()->json([
            'data' => $tickets->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->string('priority')))->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')))->when($request->filled('search'), function ($query) use ($request): void { $term = '%'.$request->string('search').'%'; $query->where(fn ($nested) => $nested->where('number', 'like', $term)->orWhere('subject', 'like', $term)); })->latest()->paginate($this->perPage($request)),
            'membership' => $context['membership'],
            'organizations' => $organizations,
            'capabilities' => ['can_create_tickets' => $this->memberships->canCreateTicket($request->user(), (int) ($context['current_client_id'] ?? 0))],
            'stats' => $stats,
        ]);
    }

    public function ticket(Request $request, int $id)
    {
        $ticket = DB::table('support_tickets')->whereIn('client_id', $this->clientIds($request))->where('id', $id)->first();
        abort_unless($ticket, 404);
        return response()->json(['data' => $ticket, 'replies' => DB::table('support_ticket_replies')->join('users', 'users.id', '=', 'support_ticket_replies.user_id')->where('ticket_id', $id)->where('is_internal', false)->orderBy('support_ticket_replies.created_at')->get(['support_ticket_replies.id', 'support_ticket_replies.body', 'support_ticket_replies.created_at', 'users.name as sender_name'])]);
    }

    public function replyToTicket(Request $request, int $id)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $ticket = DB::table('support_tickets')->whereIn('client_id', $this->clientIds($request))->where('id', $id)->first();
        abort_unless($ticket, 404);
        abort_if($ticket->status === 'closed', 422, 'Closed tickets cannot receive replies. Reopen the ticket through the support team.');
        $reply = DB::transaction(function () use ($data, $id, $ticket, $request) {
            $replyId = DB::table('support_ticket_replies')->insertGetId(['ticket_id' => $id, 'user_id' => $request->user()->id, 'body' => $data['body'], 'is_internal' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('support_tickets')->where('id', $id)->update(['status' => in_array($ticket->status, ['waiting_for_customer', 'resolved'], true) ? 'in_progress' : $ticket->status, 'updated_at' => now()]);
            if (DB::getSchemaBuilder()->hasTable('support_ticket_activity_logs')) DB::table('support_ticket_activity_logs')->insert(['ticket_id' => $id, 'user_id' => $request->user()->id, 'event' => 'customer_reply_sent', 'metadata' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
            return DB::table('support_ticket_replies')->find($replyId);
        });
        return response()->json(['data' => $reply], 201);
    }

    public function createTicket(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'max:10000'], 'category' => ['nullable', 'in:general,technical,account,website,project,marketing,billing,payment,subscription'], 'priority' => ['nullable', 'in:low,normal,high,urgent'], 'client_id' => ['nullable', 'integer']]);
        $clientIds = $this->clientIds($request);
        abort_if($clientIds->count() > 1 && ! $request->filled('client_id'), 422, 'Select the client organization for this ticket.');
        $clientId = $request->filled('client_id') ? $clientIds->first(fn ($id) => (int) $id === (int) $data['client_id']) : $clientIds->first();
        abort_if($request->filled('client_id') && ! $clientId, 403, 'The selected client organization is not part of your active membership.');
        abort_unless($clientId, 403, 'An active client membership is required before creating a support ticket.');
        abort_unless($this->memberships->canCreateTicket($request->user(), (int) $clientId), 403, 'A verified customer account with an active client membership is required before creating a support ticket.');
        unset($data['client_id']);
        $ticket = DB::transaction(fn () => DB::table('support_tickets')->insertGetId($data + ['number' => 'TKT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'client_id' => $clientId, 'user_id' => $request->user()->id, 'status' => 'open', 'category' => $data['category'] ?? 'general', 'priority' => $data['priority'] ?? 'normal', 'created_at' => now(), 'updated_at' => now()]));

        return response()->json(['data' => DB::table('support_tickets')->find($ticket)], 201);
    }

    private function clientIds(Request $request)
    {
        return $this->clientContext->resolve($request)['client_ids'];
    }

    private function visibleProjects($clientIds)
    {
        return Project::whereIn('client_id', $clientIds)->where(function ($query): void {
            // NULL is the legacy state; new agency workflows write an explicit publish/revoke decision.
            $query->where('client_visible', true)->orWhereNull('client_visible');
        })->whereNotIn('status', ['draft', 'archived', 'cancelled']);
    }

    private function membershipSummary($user, $ids): array
    {
        return $this->memberships->summary($user, $ids);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 20), 1), 100);
    }
}
