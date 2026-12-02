<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmQuotation;
use App\Models\FinanceBillingSetting;
use App\Models\FinanceContract;
use App\Models\FinanceCreditNote;
use App\Models\FinanceCurrency;
use App\Models\FinanceDiscount;
use App\Models\FinanceExpense;
use App\Models\FinanceExpenseCategory;
use App\Models\FinanceInvoice;
use App\Models\FinancePackagePrice;
use App\Models\FinancePayment;
use App\Models\FinancePaymentAllocation;
use App\Models\FinancePaymentMethod;
use App\Models\FinancePaymentProof;
use App\Models\FinancePaymentVerification;
use App\Models\FinancePlanningBudget;
use App\Models\FinanceAccountingAccount;
use App\Models\FinanceAccountingBook;
use App\Models\FinanceAccountingJournal;
use App\Models\FinanceRefund;
use App\Models\FinanceSubscription;
use App\Models\FinanceTaxRate;
use App\Models\FinanceTaxCode;
use App\Models\FinanceTaxCodeVersion;
use App\Models\FinanceTaxJurisdiction;
use App\Models\FinanceTaxRegistration;
use App\Models\FinanceTaxTransaction;
use App\Models\FinanceTransaction;
use App\Models\FinanceVendor;
use App\Models\FinanceBankAccount;
use App\Models\FinanceBankInstitution;
use App\Models\FinanceBankTransaction;
use App\Models\FinanceBankStatementImport;
use App\Models\FinanceBankReconciliation;
use App\Models\FinanceInternalTransfer;
use App\Models\Package;
use App\Models\Service;
use App\Services\FinanceInvoiceService;
use App\Services\FinanceCreditNoteService;
use App\Services\FinanceExpenseService;
use App\Services\FinanceMoney;
use App\Services\FinanceSupplierService;
use App\Services\FinanceReceivableService;
use App\Services\FinanceBankAccountService;
use App\Services\FinanceRevenueService;
use App\Services\FinancePlanningService;
use App\Services\FinanceAccountingService;
use App\Services\FinanceTaxManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminFinanceController extends Controller
{
    public function __construct(private readonly FinanceInvoiceService $invoiceService, private readonly FinanceCreditNoteService $creditNoteService, private readonly FinanceExpenseService $expenseService, private readonly FinanceMoney $money, private readonly FinanceSupplierService $supplierService, private readonly FinanceReceivableService $receivableService, private readonly FinanceBankAccountService $bankAccountService, private readonly FinanceRevenueService $revenueService, private readonly FinancePlanningService $planningService, private readonly FinanceAccountingService $accountingService, private readonly FinanceTaxManagementService $taxService) {}

    public function dashboard(Request $request)
    {
        $from = $request->date('from')?->startOfDay() ?? now()->subMonths(11)->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $currency = $request->filled('currency') ? strtoupper($request->string('currency')->toString()) : null;
        $invoiceQuery = FinanceInvoice::query()->where('status', '!=', 'void')->whereBetween('created_at', [$from, $to]);
        $paymentQuery = FinancePayment::query()->where('status', 'confirmed')->whereBetween('confirmed_at', [$from, $to]);
        $expenseQuery = FinanceExpense::query()->whereIn('status', ['approved', 'paid'])->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()]);
        foreach ([$invoiceQuery, $paymentQuery, $expenseQuery] as $query) {
            $query->when($currency, fn ($builder) => $builder->where('currency', $currency));
            $query->when($request->filled('client_id'), fn ($builder) => $builder->where('client_id', $request->integer('client_id')));
        }
        $invoiced = $invoiceQuery->get(['currency', 'total', 'paid_amount', 'credit_amount', 'due_date', 'status', 'project_id', 'client_id']);
        // Aging is a point-in-time balance, so it must include older open invoices
        // even when the reporting period starts later.
        $agingInvoices = FinanceInvoice::query()
            ->where('status', '!=', 'void')
            ->where('created_at', '<=', $to)
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->get(['currency', 'total', 'paid_amount', 'credit_amount', 'due_date', 'status']);
        $payments = $paymentQuery->get(['id', 'currency', 'amount', 'confirmed_at']);
        $expenses = $expenseQuery->get(['currency', 'amount', 'paid_at', 'expense_date']);
        $byCurrency = [];
        $billedStatuses = ['approved', 'issued', 'partially_paid', 'paid', 'overdue'];
        foreach ($invoiced as $invoice) {
            $currencyCode = $invoice->currency;
            $byCurrency[$currencyCode] ??= ['invoiced' => '0', 'billed' => '0', 'confirmed_payments' => '0', 'unallocated' => '0', 'outstanding' => '0', 'overdue' => '0', 'expenses' => '0', 'direct_project_costs' => '0', 'gross_profit' => '0', 'operating_profit' => '0', 'net_cash_flow' => '0'];
            $byCurrency[$currencyCode]['invoiced'] = $this->money->add($byCurrency[$currencyCode]['invoiced'], (string) $invoice->total);
            if (in_array($invoice->status, $billedStatuses, true)) $byCurrency[$currencyCode]['billed'] = $this->money->add($byCurrency[$currencyCode]['billed'], (string) $invoice->total);
            $balance = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if (in_array($invoice->status, $billedStatuses, true) && $this->money->compare($balance, '0') > 0) {
                $byCurrency[$currencyCode]['outstanding'] = $this->money->add($byCurrency[$currencyCode]['outstanding'], $balance);
                if ($invoice->due_date && $invoice->due_date->isPast()) {
                    $byCurrency[$currencyCode]['overdue'] = $this->money->add($byCurrency[$currencyCode]['overdue'], $balance);
                }
            }
        }
        foreach ($payments as $payment) {
            $byCurrency[$payment->currency] ??= ['invoiced' => '0', 'billed' => '0', 'confirmed_payments' => '0', 'unallocated' => '0', 'outstanding' => '0', 'overdue' => '0', 'expenses' => '0', 'direct_project_costs' => '0', 'gross_profit' => '0', 'operating_profit' => '0', 'net_cash_flow' => '0'];
            $byCurrency[$payment->currency]['confirmed_payments'] = $this->money->add($byCurrency[$payment->currency]['confirmed_payments'], (string) $payment->amount);
        }
        foreach ($expenses as $expense) {
            $byCurrency[$expense->currency] ??= ['invoiced' => '0', 'billed' => '0', 'confirmed_payments' => '0', 'unallocated' => '0', 'outstanding' => '0', 'overdue' => '0', 'expenses' => '0', 'direct_project_costs' => '0', 'gross_profit' => '0', 'operating_profit' => '0', 'net_cash_flow' => '0'];
            $byCurrency[$expense->currency]['expenses'] = $this->money->add($byCurrency[$expense->currency]['expenses'], (string) $expense->amount);
            if ($expense->project_id) $byCurrency[$expense->currency]['direct_project_costs'] = $this->money->add($byCurrency[$expense->currency]['direct_project_costs'], (string) $expense->amount);
        }
        $allocatedByCurrency = FinancePaymentAllocation::query()
            ->join('finance_payments', 'finance_payments.id', '=', 'finance_payment_allocations.payment_id')
            ->whereIn('finance_payment_allocations.payment_id', $payments->pluck('id'))
            ->groupBy('finance_payments.currency')
            ->pluck(DB::raw('SUM(finance_payment_allocations.amount)'), 'finance_payments.currency');
        foreach ($byCurrency as $code => $totals) {
            $byCurrency[$code]['unallocated'] = $this->money->subtract($totals['confirmed_payments'], (string) ($allocatedByCurrency[$code] ?? '0'));
        }
        foreach ($byCurrency as $code => $totals) {
            $byCurrency[$code]['gross_profit'] = $this->money->subtract($totals['billed'], $totals['direct_project_costs']);
            $byCurrency[$code]['operating_profit'] = $this->money->subtract($totals['billed'], $totals['expenses']);
            $byCurrency[$code]['net_cash_flow'] = $this->money->subtract($totals['confirmed_payments'], $totals['expenses']);
        }
        $aging = [];
        foreach ($agingInvoices as $invoice) {
            $balance = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if (! in_array($invoice->status, $billedStatuses, true) || $this->money->compare($balance, '0') <= 0) continue;
            $bucket = ! $invoice->due_date || $invoice->due_date->isAfter($to) ? 'current' : ($invoice->due_date->diffInDays($to) <= 30 ? '1_30' : ($invoice->due_date->diffInDays($to) <= 60 ? '31_60' : '61_plus'));
            $aging[$invoice->currency] ??= ['current' => '0', '1_30' => '0', '31_60' => '0', '61_plus' => '0'];
            $aging[$invoice->currency][$bucket] = $this->money->add($aging[$invoice->currency][$bucket], $balance);
        }
        $approvedHours = (float) DB::table('project_time_entries')->where('approval_status', 'approved')->whereNotNull('ended_at')->whereBetween('started_at', [$from, $to])->sum('duration_minutes') / 60;
        $pendingApprovals = FinancePaymentProof::whereIn('status', ['submitted', 'under_review'])->count() + FinanceExpense::whereIn('status', ['submitted', 'under_review', 'pending_approval'])->count() + FinanceInvoice::where('status', 'pending_approval')->count();
        $activeSubscriptions = FinanceSubscription::where('status', 'active')->when($currency, fn ($query) => $query->where('currency', $currency))->get(['amount', 'billing_frequency', 'currency']);
        $mrrByCurrency = [];
        foreach ($activeSubscriptions as $subscription) {
            $monthly = $subscription->billing_frequency === 'annual' ? bcdiv((string) $subscription->amount, '12', 8) : (string) $subscription->amount;
            $mrrByCurrency[$subscription->currency] = $this->money->add($mrrByCurrency[$subscription->currency] ?? '0', $monthly);
        }
        $arrByCurrency = array_map(fn (string $value): string => $this->money->multiply($value, '12'), $mrrByCurrency);
        $trends = [];
        foreach ($payments as $payment) {
            $month = optional($payment->confirmed_at)->format('Y-m');
            if (! $month) {
                continue;
            }
            $trends[$month] ??= ['month' => $month, 'payments' => '0', 'expenses' => '0'];
            $trends[$month]['payments'] = $this->money->add($trends[$month]['payments'], (string) $payment->amount);
        }
        foreach ($expenses as $expense) {
            $month = optional($expense->expense_date)->format('Y-m');
            $trends[$month] ??= ['month' => $month, 'payments' => '0', 'expenses' => '0'];
            $trends[$month]['expenses'] = $this->money->add($trends[$month]['expenses'], (string) $expense->amount);
        }

        return response()->json(['data' => ['filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'currency' => $currency, 'timezone' => config('app.timezone')], 'by_currency' => $byCurrency, 'aging' => $aging, 'kpis' => ['recognized_revenue' => null, 'total_invoiced' => $this->sumCurrency($byCurrency, 'invoiced'), 'billed_revenue' => $this->sumCurrency($byCurrency, 'billed'), 'confirmed_payments' => $this->sumCurrency($byCurrency, 'confirmed_payments'), 'unallocated_payments' => $this->sumCurrency($byCurrency, 'unallocated'), 'outstanding_receivables' => $this->sumCurrency($byCurrency, 'outstanding'), 'overdue_receivables' => $this->sumCurrency($byCurrency, 'overdue'), 'approved_expenses' => $this->sumCurrency($byCurrency, 'expenses'), 'direct_project_costs' => $this->sumCurrency($byCurrency, 'direct_project_costs'), 'gross_profit' => $this->sumCurrency($byCurrency, 'gross_profit'), 'operating_profit' => $this->sumCurrency($byCurrency, 'operating_profit'), 'net_cash_flow' => $this->sumCurrency($byCurrency, 'net_cash_flow'), 'approved_billable_hours' => round($approvedHours, 2), 'pending_financial_approvals' => $pendingApprovals, 'pending_payment_verification' => FinancePaymentProof::whereIn('status', ['submitted', 'under_review'])->count(), 'active_subscriptions' => $activeSubscriptions->count(), 'monthly_recurring_revenue' => $currency ? ($mrrByCurrency[$currency] ?? '0') : (count($mrrByCurrency) === 1 ? array_values($mrrByCurrency)[0] : null), 'annual_recurring_revenue' => $currency ? ($arrByCurrency[$currency] ?? '0') : (count($arrByCurrency) === 1 ? array_values($arrByCurrency)[0] : null), 'mrr_by_currency' => $mrrByCurrency, 'arr_by_currency' => $arrByCurrency], 'trends' => array_values($trends), 'currency_warning' => count($byCurrency) > 1 && ! $currency ? 'Totals are grouped by currency and are not combined.' : null, 'definitions' => ['recognized_revenue' => 'Unavailable: no authoritative revenue-recognition journal/projection exists in the current schema.', 'billed_revenue' => 'Non-draft, non-void invoice totals in the selected period.', 'unallocated_payments' => 'Confirmed payments in the selected period less their authoritative allocations; customer balances are not recognized revenue.', 'gross_profit' => 'Billed revenue less approved/paid project-linked expenses; labor cost is excluded when no approved cost rate exists.', 'net_cash_flow' => 'Confirmed cash collections less approved/paid expenses; not a bank balance.']]]);
    }

    public function packages(Request $request)
    {
        return response()->json(['data' => Package::with(['features', 'financePrices'])->orderBy('display_order')->orderBy('name')->paginate($this->perPage($request))]);
    }

    public function pricing(Request $request)
    {
        return response()->json(['data' => [
            'packages' => Package::with('financePrices')->orderBy('display_order')->orderBy('name')->get(),
            'services' => Service::query()
                ->select(['id', 'title', 'slug', 'pricing_model', 'currency', 'base_price', 'hourly_rate', 'fixed_price', 'monthly_price', 'annual_price'])
                ->orderBy('title')
                ->get(),
        ]]);
    }

    public function storePackage(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'slug' => 'required|string|max:160|unique:packages,slug', 'description' => 'nullable|string', 'pricing_model' => 'required|string|max:50', 'status' => 'nullable|in:draft,published,archived', 'currency' => 'required|string|size:3', 'billing_frequency' => 'required|in:one_time,monthly,annual', 'price' => 'nullable|numeric|min:0', 'setup_fee' => 'nullable|numeric|min:0', 'features' => 'nullable|array', 'price_version' => 'nullable|array']);
        $features = $data['features'] ?? [];
        $priceVersion = $data['price_version'] ?? null;
        unset($data['features'], $data['price_version']);
        $package = DB::transaction(function () use ($data, $features, $priceVersion): Package {
            $package = Package::create($data + ['status' => $data['status'] ?? 'draft', 'is_visible' => true]);
            foreach ($features as $index => $feature) {
                $package->features()->create(['label' => (string) $feature, 'sort_order' => $index]);
            }
            if ($priceVersion) {
                FinancePackagePrice::create(['package_id' => $package->id, 'currency' => strtoupper($priceVersion['currency'] ?? $package->currency), 'billing_frequency' => $priceVersion['billing_frequency'] ?? $package->billing_frequency, 'price' => $priceVersion['price'], 'setup_fee' => $priceVersion['setup_fee'] ?? 0, 'trial_days' => $priceVersion['trial_days'] ?? 0, 'effective_from' => $priceVersion['effective_from'] ?? now()->toDateString()]);
            }

            return $package->load(['features', 'financePrices']);
        });

        return response()->json(['data' => $package], 201);
    }

    public function updatePackage(Request $request, int $id)
    {
        $package = Package::findOrFail($id);
        $data = $request->validate(['name' => 'sometimes|string|max:160', 'description' => 'nullable|string', 'status' => 'sometimes|in:draft,published,archived', 'is_visible' => 'sometimes|boolean', 'features' => 'sometimes|array', 'price_version' => 'sometimes|array']);
        $features = $data['features'] ?? null;
        $priceVersion = $data['price_version'] ?? null;
        unset($data['features'], $data['price_version']);
        DB::transaction(function () use ($package, $data, $features, $priceVersion): void {
            $package->update($data);
            if ($features !== null) {
                $package->features()->delete();
                foreach ($features as $index => $feature) {
                    $package->features()->create(['label' => (string) $feature, 'sort_order' => $index]);
                }
            }
            if ($priceVersion) {
                FinancePackagePrice::create(['package_id' => $package->id, 'currency' => strtoupper($priceVersion['currency'] ?? $package->currency), 'billing_frequency' => $priceVersion['billing_frequency'] ?? $package->billing_frequency, 'price' => $priceVersion['price'], 'setup_fee' => $priceVersion['setup_fee'] ?? 0, 'trial_days' => $priceVersion['trial_days'] ?? 0, 'effective_from' => $priceVersion['effective_from'] ?? now()->toDateString()]);
            }
        });

        return response()->json(['data' => $package->fresh(['features', 'financePrices'])]);
    }

    public function quotations(Request $request)
    {
        $query = CrmQuotation::with(['client', 'company', 'items', 'creator'])->latest();
        $query->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()));
        $query->when($request->filled('currency'), fn ($builder) => $builder->where('currency', strtoupper($request->string('currency')->toString())));
        $query->when($request->filled('client_id'), fn ($builder) => $builder->where('client_id', $request->integer('client_id')));
        $query->when($request->filled('from'), fn ($builder) => $builder->whereDate('issue_date', '>=', $request->date('from')));
        $query->when($request->filled('to'), fn ($builder) => $builder->whereDate('issue_date', '<=', $request->date('to')));
        $query->when($request->filled('search'), fn ($builder) => $builder->where(function ($nested) use ($request): void {
            $term = '%'.$request->string('search')->toString().'%';
            $nested->where('number', 'like', $term)->orWhereHas('client', fn ($client) => $client->where('full_name', 'like', $term));
        }));

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeQuotation(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'company_id' => 'nullable|exists:companies,id', 'deal_id' => 'nullable|exists:deals,id', 'currency' => 'required|string|size:3', 'discount' => 'nullable|numeric|min:0', 'tax_amount' => 'nullable|numeric|min:0', 'expiry_date' => 'nullable|date', 'payment_terms' => 'nullable|string|max:255', 'scope_description' => 'nullable|string', 'notes' => 'nullable|string|max:10000', 'items' => 'required|array|min:1', 'items.*.service_id' => 'nullable|exists:services,id', 'items.*.package_id' => 'nullable|exists:packages,id', 'items.*.description' => 'required|string|max:255', 'items.*.quantity' => 'required|numeric|min:0.01', 'items.*.unit_price' => 'required|numeric|min:0']);
        $items = $data['items'];
        unset($data['items']);
        $subtotal = '0';
        foreach ($items as $item) {
            $subtotal = $this->money->add($subtotal, $this->money->multiply((string) $item['quantity'], (string) $item['unit_price']));
        }
        $discount = $this->money->normalize((string) ($data['discount'] ?? 0));
        $tax = $this->money->normalize((string) ($data['tax_amount'] ?? 0));
        if ($this->money->compare($discount, $this->money->add($subtotal, $tax)) > 0) {
            throw ValidationException::withMessages(['discount' => 'Quotation discount cannot exceed the subtotal plus tax.']);
        }
        $data['currency'] = strtoupper($data['currency']);
        $total = $this->money->subtract($this->money->add($subtotal, $tax), $discount);
        $quote = DB::transaction(function () use ($request, $data, $items, $subtotal, $discount, $tax, $total): CrmQuotation {
            $quote = CrmQuotation::create($data + ['number' => 'QT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'created_by' => $request->user()->id, 'issue_date' => now()->toDateString(), 'valid_until' => $data['expiry_date'] ?? null, 'subtotal' => $subtotal, 'discount' => $discount, 'tax_amount' => $tax, 'total' => $total, 'status' => 'draft']);
            foreach ($items as $item) {
                $quote->items()->create($item + ['currency' => strtoupper($data['currency'])]);
            }

            return $quote->load('items');
        });

        return response()->json(['data' => $quote], 201);
    }

    public function updateQuotation(Request $request, int $id)
    {
        $quote = CrmQuotation::findOrFail($id);
        abort_if(in_array($quote->status, ['accepted', 'converted', 'cancelled'], true), 422, 'Accepted or converted quotations cannot be edited.');
        $data = $request->validate(['status' => 'sometimes|in:draft,in_review,approved,sent,accepted,rejected,expired,converted,cancelled', 'expiry_date' => 'nullable|date', 'payment_terms' => 'nullable|string|max:255', 'scope_description' => 'nullable|string', 'notes' => 'nullable|string|max:10000']);
        if (isset($data['expiry_date'])) {
            $data['valid_until'] = $data['expiry_date'];
        }
        unset($data['expiry_date']);
        if (($data['status'] ?? null) === 'approved') {
            $data += ['approved_by' => $request->user()->id, 'approved_at' => now()];
        }
        if (($data['status'] ?? null) === 'sent') {
            $data['sent_at'] = now();
        }
        if (($data['status'] ?? null) === 'accepted') {
            $data['accepted_at'] = now();
        }
        $quote->update($data);

        return response()->json(['data' => $quote->fresh('items')]);
    }

    public function contracts(Request $request)
    {
        $query = FinanceContract::latest();
        $query->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()));
        $query->when($request->filled('currency'), fn ($builder) => $builder->where('currency', strtoupper($request->string('currency')->toString())));
        $query->when($request->filled('client_id'), fn ($builder) => $builder->where('client_id', $request->integer('client_id')));

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeContract(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'company_id' => 'nullable|exists:companies,id', 'quotation_id' => 'nullable|exists:crm_quotations,id', 'project_id' => 'nullable|exists:projects,id', 'currency' => 'required|string|size:3', 'approved_amount' => 'required|numeric|min:0', 'scope' => 'nullable|string', 'terms' => 'nullable|string', 'payment_terms' => 'nullable|string|max:255', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date']);
        $contract = FinanceContract::create($data + ['number' => 'CON-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'created_by' => $request->user()->id]);

        return response()->json(['data' => $contract], 201);
    }

    public function orders(Request $request)
    {
        $query = DB::table('finance_orders')->latest();
        $query->when($request->filled('payment_status'), fn ($builder) => $builder->where('payment_status', $request->string('payment_status')->toString()));
        $query->when($request->filled('fulfillment_status'), fn ($builder) => $builder->where('fulfillment_status', $request->string('fulfillment_status')->toString()));
        $query->when($request->filled('currency'), fn ($builder) => $builder->where('currency', strtoupper($request->string('currency')->toString())));
        $query->when($request->filled('client_id'), fn ($builder) => $builder->where('client_id', $request->integer('client_id')));

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeOrder(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'company_id' => 'nullable|exists:companies,id', 'quotation_id' => 'nullable|exists:crm_quotations,id', 'contract_id' => 'nullable|exists:finance_contracts,id', 'currency' => 'required|string|size:3', 'items' => 'required|array|min:1', 'items.*.description' => 'required|string|max:255', 'items.*.quantity' => 'required|numeric|min:0.01', 'items.*.unit_price' => 'required|numeric|min:0']);
        $items = $data['items'];
        unset($data['items']);
        $subtotal = '0';
        foreach ($items as $item) {
            $subtotal = $this->money->add($subtotal, $this->money->multiply((string) $item['quantity'], (string) $item['unit_price']));
        }
        $existingOrder = ! empty($data['quotation_id']) ? DB::table('finance_orders')->where('quotation_id', $data['quotation_id'])->first() : null;
        if ($existingOrder) {
            return response()->json(['data' => $existingOrder]);
        }
        $order = DB::transaction(function () use ($request, $data, $items, $subtotal) {
            $order = DB::table('finance_orders')->insertGetId($data + ['number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'subtotal' => $subtotal, 'total' => $subtotal, 'ordered_at' => now()->toDateString(), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($items as $item) {
                DB::table('finance_order_items')->insert($item + ['order_id' => $order, 'total' => $this->money->multiply((string) $item['quantity'], (string) $item['unit_price']), 'created_at' => now(), 'updated_at' => now()]);
            }

            return DB::table('finance_orders')->where('id', $order)->first();
        });

        return response()->json(['data' => $order], 201);
    }

    public function invoices(Request $request)
    {
        $query = FinanceInvoice::with('items')->latest();
        $query->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()));
        $query->when($request->filled('currency'), fn ($builder) => $builder->where('currency', strtoupper($request->string('currency')->toString())));
        $query->when($request->filled('client_id'), fn ($builder) => $builder->where('client_id', $request->integer('client_id')));
        $query->when($request->filled('from'), fn ($builder) => $builder->whereDate('issue_date', '>=', $request->date('from')));
        $query->when($request->filled('to'), fn ($builder) => $builder->whereDate('issue_date', '<=', $request->date('to')));
        $query->when($request->filled('search'), fn ($builder) => $builder->where('number', 'like', '%'.$request->string('search')->toString().'%'));

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'company_id' => 'nullable|exists:companies,id', 'order_id' => 'nullable|exists:finance_orders,id', 'quotation_id' => 'nullable|exists:crm_quotations,id', 'contract_id' => 'nullable|exists:finance_contracts,id', 'project_id' => 'nullable|exists:projects,id', 'currency' => 'required|string|size:3', 'issue_date' => 'nullable|date', 'due_date' => 'nullable|date', 'notes' => 'nullable|string', 'payment_instructions' => 'nullable|string', 'items' => 'required|array|min:1', 'items.*.service_id' => 'nullable|exists:services,id', 'items.*.package_id' => 'nullable|exists:packages,id', 'items.*.description' => 'required|string|max:255', 'items.*.quantity' => 'required|numeric|min:0.01', 'items.*.unit_price' => 'required|numeric|min:0', 'items.*.discount_amount' => 'nullable|numeric|min:0', 'items.*.tax_amount' => 'nullable|numeric|min:0']);

        return response()->json(['data' => $this->invoiceService->createInvoice($data, $request->user())], 201);
    }

    public function issueInvoice(Request $request, int $id)
    {
        return response()->json(['data' => $this->invoiceService->issue(FinanceInvoice::with('items')->findOrFail($id))]);
    }

    public function payments(Request $request)
    {
        return response()->json(['data' => FinancePayment::latest()->paginate($this->perPage($request))]);
    }

    public function recordPayment(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'user_id' => 'nullable|exists:users,id', 'payment_method_id' => 'nullable|exists:finance_payment_methods,id', 'provider' => 'nullable|string|max:80', 'external_transaction_id' => 'nullable|string|max:190', 'transaction_reference' => 'nullable|string|max:190', 'amount' => 'required|numeric|gt:0', 'currency' => 'required|string|size:3', 'paid_at' => 'nullable|date', 'idempotency_key' => 'nullable|string|max:190']);
        $payment = ($data['idempotency_key'] ?? null)
            ? FinancePayment::firstOrCreate(['idempotency_key' => $data['idempotency_key']], $data + ['reference' => 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)), 'status' => 'pending'])
            : FinancePayment::create($data + ['reference' => 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)), 'status' => 'pending']);

        return response()->json(['data' => $payment], 201);
    }

    public function confirmPayment(Request $request, int $id)
    {
        return response()->json(['data' => $this->invoiceService->confirm(FinancePayment::findOrFail($id), $request->user())]);
    }

    public function allocatePayment(Request $request, int $id)
    {
        $data = $request->validate(['invoice_id' => 'required|exists:finance_invoices,id', 'amount' => 'required|numeric|gt:0']);
        $allocation = $this->invoiceService->allocate(FinancePayment::findOrFail($id), FinanceInvoice::findOrFail($data['invoice_id']), (string) $data['amount'], $request->user());

        return response()->json(['data' => $allocation->load(['payment', 'invoice'])]);
    }

    public function paymentMethods(Request $request)
    {
        return response()->json(['data' => FinancePaymentMethod::orderBy('sort_order')->paginate($this->perPage($request))]);
    }

    public function storePaymentMethod(Request $request)
    {
        $data = $request->validate(['display_name' => 'required|string|max:120', 'method_type' => 'required|string|max:50', 'provider' => 'nullable|string|max:80', 'bank_name' => 'nullable|string|max:120', 'account_holder' => 'nullable|string|max:160', 'account_number' => 'nullable|string|max:160', 'instructions' => 'nullable|string', 'supported_currencies' => 'nullable|array', 'minimum_amount' => 'nullable|numeric|min:0', 'maximum_amount' => 'nullable|numeric|gte:minimum_amount', 'is_visible' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer|min:0']);

        return response()->json(['data' => FinancePaymentMethod::create($data)], 201);
    }

    public function paymentProofs(Request $request)
    {
        return response()->json(['data' => FinancePaymentProof::latest()->paginate($this->perPage($request))]);
    }

    public function verifyPaymentProof(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected,additional_evidence_required', 'notes' => 'nullable|string|max:5000']);

        return DB::transaction(function () use ($request, $id, $data) {
            $proof = FinancePaymentProof::query()->lockForUpdate()->findOrFail($id);
            abort_if($proof->status === 'approved', 422, 'This payment proof has already been approved.');
            $proof->update(['status' => $data['status'], 'notes' => $data['notes'] ?? $proof->notes]);
            FinancePaymentVerification::updateOrCreate(['payment_proof_id' => $proof->id], ['reviewer_id' => $request->user()->id, 'status' => $data['status'], 'notes' => $data['notes'] ?? null, 'reviewed_at' => now()]);
            if ($data['status'] === 'approved') {
                $payment = FinancePayment::firstOrCreate(['transaction_reference' => $proof->transaction_reference], ['reference' => 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)), 'client_id' => $proof->client_id, 'user_id' => $proof->user_id, 'payment_method_id' => $proof->payment_method_id, 'amount' => $proof->amount, 'currency' => $proof->currency, 'status' => 'pending', 'paid_at' => $proof->transfer_date]);
                $this->invoiceService->confirm($payment, $request->user());
            }

            return response()->json(['data' => $proof->fresh()]);
        });
    }

    public function receipts(Request $request)
    {
        return response()->json(['data' => DB::table('finance_receipts')->latest()->paginate($this->perPage($request))]);
    }

    public function subscriptions(Request $request)
    {
        return response()->json(['data' => FinanceSubscription::latest()->paginate($this->perPage($request))]);
    }

    public function storeSubscription(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'user_id' => 'nullable|exists:users,id', 'package_id' => 'nullable|exists:packages,id', 'currency' => 'required|string|size:3', 'amount' => 'required|numeric|min:0', 'billing_frequency' => 'required|in:monthly,annual', 'trial_days' => 'integer|min:0|max:365', 'starts_at' => 'nullable|date']);
        $starts = $data['starts_at'] ?? now()->toDateString();
        $next = $data['billing_frequency'] === 'annual' ? now()->parse($starts)->addYear()->toDateString() : now()->parse($starts)->addMonth()->toDateString();

        return response()->json(['data' => FinanceSubscription::create($data + ['number' => 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'starts_at' => $starts, 'next_billing_at' => $next, 'status' => 'active'])], 201);
    }

    public function refunds(Request $request)
    {
        return response()->json(['data' => FinanceRefund::latest()->paginate($this->perPage($request))]);
    }

    public function creditNotes(Request $request)
    {
        $query = FinanceCreditNote::query()->with(['invoice', 'items'])->latest();
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()));
        $query->when($request->filled('invoice_id'), fn ($q) => $q->where('invoice_id', $request->integer('invoice_id')));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeCreditNote(Request $request)
    {
        $data = $request->validate(['invoice_id' => 'required|exists:finance_invoices,id', 'amount' => 'required|numeric|gt:0', 'currency' => 'required|string|size:3', 'reason' => 'required|string|max:255', 'items' => 'nullable|array', 'items.*.invoice_item_id' => 'required|exists:finance_invoice_items,id', 'items.*.quantity' => 'nullable|numeric|gt:0', 'items.*.total' => 'required|numeric|gt:0']);
        return response()->json(['data' => $this->creditNoteService->createDraft(FinanceInvoice::findOrFail($data['invoice_id']), $data, $request->user())], 201);
    }

    public function submitCreditNote(int $id)
    {
        return response()->json(['data' => $this->creditNoteService->submit(FinanceCreditNote::findOrFail($id))]);
    }

    public function approveCreditNote(Request $request, int $id)
    {
        return response()->json(['data' => $this->creditNoteService->approve(FinanceCreditNote::findOrFail($id), $request->user())]);
    }

    public function issueCreditNote(Request $request, int $id)
    {
        return response()->json(['data' => $this->creditNoteService->issue(FinanceCreditNote::findOrFail($id), $request->user())]);
    }

    public function requestRefund(Request $request)
    {
        $data = $request->validate(['payment_id' => 'required|exists:finance_payments,id', 'invoice_id' => 'nullable|exists:finance_invoices,id', 'amount' => 'required|numeric|gt:0', 'currency' => 'required|string|size:3', 'reason' => 'nullable|string|max:5000']);
        $payment = FinancePayment::findOrFail($data['payment_id']);
        $refunded = (string) FinanceRefund::where('payment_id', $payment->id)->whereIn('status', ['requested', 'approved', 'processed'])->sum('amount');
        if ($this->money->compare($this->money->add($refunded, (string) $data['amount']), (string) $payment->amount) > 0) {
            throw ValidationException::withMessages(['amount' => 'Refund cannot exceed the confirmed payment balance.']);
        }

        return response()->json(['data' => FinanceRefund::create($data + ['number' => 'REF-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'requested_by' => $request->user()->id])], 201);
    }

    public function expenses(Request $request)
    {
        $query = FinanceExpense::with(['category', 'vendor'])->latest();
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()));
        $query->when($request->filled('currency'), fn ($q) => $q->where('currency', strtoupper($request->string('currency')->toString())));
        $query->when($request->filled('from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->date('from')));
        $query->when($request->filled('to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->date('to')));
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate(['category_id' => 'nullable|exists:finance_expense_categories,id', 'vendor_id' => 'nullable|exists:finance_vendors,id', 'client_id' => 'nullable|exists:clients,id', 'project_id' => 'nullable|exists:projects,id', 'campaign_id' => 'nullable|exists:marketing_campaigns,id', 'employee_id' => 'nullable|exists:users,id', 'description' => 'required|string|max:255', 'business_purpose' => 'nullable|string|max:5000', 'amount' => 'nullable|numeric|gt:0', 'net_amount' => 'nullable|numeric|gt:0', 'tax_amount' => 'nullable|numeric|min:0', 'currency' => 'required|string|size:3', 'payment_source' => 'nullable|in:company_paid,employee_paid', 'billable' => 'nullable|boolean', 'expense_date' => 'required|date', 'notes' => 'nullable|string', 'idempotency_key' => 'nullable|string|max:255|unique:finance_expenses,idempotency_key']);
        return response()->json(['data' => $this->expenseService->createDraft($data, $request->user())], 201);
    }

    public function approveExpense(Request $request, int $id)
    {
        return response()->json(['data' => $this->expenseService->approve(FinanceExpense::findOrFail($id), $request->user())]);
    }

    public function submitExpense(int $id)
    {
        return response()->json(['data' => $this->expenseService->submit(FinanceExpense::findOrFail($id))]);
    }

    public function expenseCategories(Request $request)
    {
        return response()->json(['data' => FinanceExpenseCategory::with('children')->whereNull('archived_at')->orderBy('name')->paginate($this->perPage($request))]);
    }

    public function storeExpenseCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'slug' => 'required|string|max:160|unique:finance_expense_categories,slug', 'code' => 'nullable|string|max:40|unique:finance_expense_categories,code', 'parent_id' => 'nullable|exists:finance_expense_categories,id', 'description' => 'nullable|string', 'receipt_required' => 'boolean', 'reimbursement_eligible' => 'boolean']);
        return response()->json(['data' => $this->expenseService->createCategory($data)], 201);
    }

    public function currencies(Request $request)
    {
        return response()->json(['data' => FinanceCurrency::orderBy('code')->paginate($this->perPage($request))]);
    }

    public function storeCurrency(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|size:3|unique:finance_currencies,code', 'name' => 'required|string|max:100', 'symbol' => 'required|string|max:8', 'decimal_precision' => 'required|integer|min:0|max:4', 'is_active' => 'boolean', 'is_default' => 'boolean']);
        if ($data['is_default'] ?? false) {
            FinanceCurrency::query()->update(['is_default' => false]);
        }

        return response()->json(['data' => FinanceCurrency::create([...$data, 'code' => strtoupper($data['code'])])], 201);
    }

    public function taxes(Request $request)
    {
        return response()->json(['data' => FinanceTaxRate::latest()->paginate($this->perPage($request))]);
    }

    public function storeTax(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'code' => 'required|string|max:50|unique:finance_tax_rates,code', 'rate' => 'required|numeric|min:0|max:100', 'jurisdiction' => 'nullable|string|max:120', 'is_inclusive' => 'boolean', 'effective_from' => 'nullable|date', 'effective_to' => 'nullable|date', 'is_active' => 'boolean']);

        return response()->json(['data' => FinanceTaxRate::create($data)], 201);
    }

    public function taxDashboard(Request $request)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        return response()->json(['data' => $this->taxService->dashboard($data)]);
    }

    public function taxJurisdictions(Request $request)
    {
        return response()->json(['data' => FinanceTaxJurisdiction::withCount(['registrations', 'taxCodes'])->orderBy('name')->paginate($this->perPage($request))]);
    }

    public function storeTaxJurisdiction(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:40|unique:finance_tax_jurisdictions,code', 'name' => 'required|string|max:180', 'country_code' => 'nullable|string|size:2', 'tax_authority' => 'nullable|string|max:180', 'status' => 'nullable|in:draft,configured,retired', 'metadata' => 'nullable|array']);
        return response()->json(['data' => $this->taxService->createJurisdiction($data)], 201);
    }

    public function taxRegistrations(Request $request)
    {
        $data = $request->validate(['jurisdiction_id' => 'nullable|exists:finance_tax_jurisdictions,id', 'legal_entity_reference' => 'nullable|string|max:180', 'verification_status' => 'nullable|in:pending,verified,rejected,expired', 'per_page' => 'nullable|integer|min:1|max:100']);
        $registrations = FinanceTaxRegistration::with('jurisdiction')->when(isset($data['jurisdiction_id']), fn ($query) => $query->where('jurisdiction_id', $data['jurisdiction_id']))->when(isset($data['legal_entity_reference']), fn ($query) => $query->where('legal_entity_reference', $data['legal_entity_reference']))->when(isset($data['verification_status']), fn ($query) => $query->where('verification_status', $data['verification_status']))->latest()->paginate($data['per_page'] ?? 25);
        return response()->json(['data' => $registrations]);
    }

    public function storeTaxRegistration(Request $request)
    {
        $data = $request->validate(['jurisdiction_id' => 'required|exists:finance_tax_jurisdictions,id', 'legal_entity_reference' => 'required|string|max:180', 'registration_reference' => 'required|string|max:180', 'category' => 'required|string|max:80', 'reporting_currency' => 'required|string|size:3', 'filing_frequency' => 'nullable|string|max:40', 'taxpayer_classification' => 'nullable|string|max:120', 'effective_from' => 'required|date', 'effective_to' => 'nullable|date|after_or_equal:effective_from', 'verification_status' => 'nullable|in:pending,verified,rejected,expired', 'supporting_document_reference' => 'nullable|string|max:255']);
        return response()->json(['data' => $this->taxService->createRegistration($data, (int) $request->user()->id)], 201);
    }

    public function taxCodes(Request $request)
    {
        $data = $request->validate(['jurisdiction_id' => 'nullable|exists:finance_tax_jurisdictions,id', 'category' => 'nullable|string|max:80', 'status' => 'nullable|in:draft,active,retired', 'per_page' => 'nullable|integer|min:1|max:100']);
        $codes = FinanceTaxCode::with(['jurisdiction', 'versions' => fn ($query) => $query->latest('version')])->when(isset($data['jurisdiction_id']), fn ($query) => $query->where('jurisdiction_id', $data['jurisdiction_id']))->when(isset($data['category']), fn ($query) => $query->where('category', $data['category']))->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))->orderBy('code')->paginate($data['per_page'] ?? 25);
        return response()->json(['data' => $codes]);
    }

    public function storeTaxCode(Request $request)
    {
        $data = $request->validate(['jurisdiction_id' => 'required|exists:finance_tax_jurisdictions,id', 'code' => 'required|string|max:60|unique:finance_tax_codes,code', 'name' => 'required|string|max:180', 'category' => 'required|string|max:80', 'calculation_method' => 'required|in:percentage,fixed,zero', 'taxable_base' => 'nullable|string|max:80', 'treatment' => 'nullable|in:taxable,exempt,zero_rated', 'recoverability_policy' => 'nullable|in:full,partial,none,not_applicable', 'rounding_policy' => 'nullable|in:half_up,half_down,bankers', 'accounting_account_id' => 'nullable|exists:finance_accounting_accounts,id', 'supporting_policy_reference' => 'nullable|string|max:255']);
        return response()->json(['data' => $this->taxService->createCode($data, (int) $request->user()->id)], 201);
    }

    public function storeTaxCodeVersion(Request $request, int $id)
    {
        $data = $request->validate(['rate' => 'nullable|numeric|min:0|max:100', 'fixed_amount' => 'nullable|numeric|min:0', 'bracket_structure' => 'nullable|array', 'effective_from' => 'required|date', 'effective_to' => 'nullable|date|after_or_equal:effective_from', 'is_inclusive' => 'boolean']);
        return response()->json(['data' => $this->taxService->createVersion(FinanceTaxCode::findOrFail($id), $data, (int) $request->user()->id)], 201);
    }

    public function approveTaxCodeVersion(Request $request, int $id)
    {
        return response()->json(['data' => $this->taxService->approveVersion(FinanceTaxCodeVersion::with('taxCode')->findOrFail($id), (int) $request->user()->id)]);
    }

    public function activateTaxCodeVersion(int $id)
    {
        return response()->json(['data' => $this->taxService->activateVersion(FinanceTaxCodeVersion::with('taxCode')->findOrFail($id))]);
    }

    public function calculateTax(Request $request)
    {
        $data = $request->validate(['tax_code_version_id' => 'required|exists:finance_tax_code_versions,id', 'amount' => 'required|numeric|min:0', 'currency' => 'required|string|size:3', 'calculation_date' => 'nullable|date']);
        return response()->json(['data' => $this->taxService->calculate($data)]);
    }

    public function taxTransactions(Request $request)
    {
        $data = $request->validate(['currency' => 'nullable|string|size:3', 'direction' => 'nullable|in:output,input,withholding,payroll', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'per_page' => 'nullable|integer|min:1|max:100']);
        $transactions = FinanceTaxTransaction::with(['taxCodeVersion.taxCode', 'registration'])->when(isset($data['currency']), fn ($query) => $query->where('currency', strtoupper($data['currency'])))->when(isset($data['direction']), fn ($query) => $query->where('direction', $data['direction']))->when(isset($data['from']), fn ($query) => $query->whereDate('recognized_at', '>=', $data['from']))->when(isset($data['to']), fn ($query) => $query->whereDate('recognized_at', '<=', $data['to']))->latest('recognized_at')->paginate($data['per_page'] ?? 25);
        return response()->json(['data' => $transactions]);
    }

    public function storeTaxTransaction(Request $request)
    {
        $data = $request->validate(['tax_code_version_id' => 'required|exists:finance_tax_code_versions,id', 'registration_id' => 'nullable|exists:finance_tax_registrations,id', 'amount' => 'required|numeric|min:0', 'currency' => 'required|string|size:3', 'direction' => 'required|in:output,input,withholding,payroll', 'source_type' => 'required|string|max:180', 'source_id' => 'required|integer|min:1', 'source_reference' => 'nullable|string|max:180', 'recoverable_amount' => 'nullable|numeric|min:0', 'recognized_at' => 'nullable|date', 'idempotency_key' => 'nullable|string|max:180']);
        return response()->json(['data' => $this->taxService->recordTransaction($data, (int) $request->user()->id)], 201);
    }

    public function discounts(Request $request)
    {
        return response()->json(['data' => FinanceDiscount::latest()->paginate($this->perPage($request))]);
    }

    public function storeDiscount(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:50|unique:finance_discounts,code', 'name' => 'required|string|max:120', 'type' => 'required|in:percentage,fixed', 'amount' => 'required|numeric|min:0', 'currency' => 'nullable|string|size:3', 'maximum_amount' => 'nullable|numeric|min:0', 'minimum_amount' => 'nullable|numeric|min:0', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date', 'usage_limit' => 'nullable|integer|min:1', 'eligibility' => 'nullable|array', 'is_active' => 'boolean']);

        return response()->json(['data' => FinanceDiscount::create($data)], 201);
    }

    public function vendors(Request $request)
    {
        $query = FinanceVendor::query()->with('verifier')
            ->when($request->filled('search'), function ($builder) use ($request): void {
                $search = trim((string) $request->string('search'));
                $builder->where(fn ($nested) => $nested->where('name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($builder) => $builder->where('onboarding_status', $request->string('status')->toString()))
            ->when(! $request->boolean('include_archived'), fn ($builder) => $builder->whereNull('archived_at'));

        return response()->json(['data' => $query->latest()->paginate($this->perPage($request))]);
    }

    public function storeVendor(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'legal_name' => 'nullable|string|max:180', 'reference' => 'nullable|string|max:40|unique:finance_vendors,reference', 'category' => 'nullable|string|max:80', 'tax_registration' => 'nullable|string|max:120', 'email' => 'nullable|email', 'phone' => 'nullable|string|max:50', 'billing_address' => 'nullable|string', 'currency' => 'required|string|size:3', 'payment_terms_days' => 'nullable|integer|min:0|max:365', 'delivery_terms' => 'nullable|string|max:160', 'capabilities' => 'nullable|array', 'status' => 'nullable|in:active,suspended,archived', 'onboarding_status' => 'nullable|in:draft,pending_verification,approved,suspended,archived']);

        return response()->json(['data' => $this->supplierService->create($data)], 201);
    }

    public function updateVendor(Request $request, int $id)
    {
        $data = $request->validate(['name' => 'sometimes|string|max:160', 'legal_name' => 'nullable|string|max:180', 'category' => 'nullable|string|max:80', 'tax_registration' => 'nullable|string|max:120', 'email' => 'nullable|email', 'phone' => 'nullable|string|max:50', 'billing_address' => 'nullable|string', 'currency' => 'sometimes|string|size:3', 'payment_terms_days' => 'nullable|integer|min:0|max:365', 'delivery_terms' => 'nullable|string|max:160', 'capabilities' => 'nullable|array']);
        return response()->json(['data' => $this->supplierService->update(FinanceVendor::findOrFail($id), $data)]);
    }

    public function updateVendorStatus(Request $request, int $id)
    {
        $data = $request->validate(['onboarding_status' => 'required|in:draft,pending_verification,approved,suspended,archived', 'verification_notes' => 'nullable|string|max:5000']);
        return response()->json(['data' => $this->supplierService->transition(FinanceVendor::findOrFail($id), $data['onboarding_status'], $request->user(), $data['verification_notes'] ?? null)]);
    }

    public function reports(Request $request)
    {
        return $this->dashboard($request);
    }

    public function receivableInvoices(Request $request)
    {
        $data = $request->validate(['as_of' => 'nullable|date', 'currency' => 'nullable|string|size:3', 'client_id' => 'nullable|integer', 'search' => 'nullable|string|max:120', 'per_page' => 'nullable|integer|min:1|max:100']);
        return response()->json(['data' => $this->receivableService->invoices($data)]);
    }

    public function receivableAging(Request $request)
    {
        $data = $request->validate(['as_of' => 'nullable|date', 'currency' => 'nullable|string|size:3']);
        return response()->json(['data' => ['as_of' => $data['as_of'] ?? now()->toDateString(), 'timezone' => config('app.timezone'), 'by_currency' => $this->receivableService->aging($data), 'definitions' => ['current' => 'Issued receivables not overdue as of the selected date.', 'overdue' => 'Effective outstanding balance grouped by days past due.', 'unknown_due_date' => 'Issued receivables without a due date; no due date was fabricated.']]]); 
    }

    public function transactions(Request $request)
    {
        return response()->json(['data' => FinanceTransaction::latest()->paginate($this->perPage($request))]);
    }

    public function settings(Request $request)
    {
        return response()->json(['data' => FinanceBillingSetting::orderBy('key')->get()->map(fn ($setting) => ['key' => $setting->key, 'value' => $setting->is_sensitive ? null : $setting->value, 'is_sensitive' => $setting->is_sensitive])]);
    }

    public function bankAccounts(Request $request)
    {
        $query = FinanceBankAccount::query()->where('status', '!=', 'archived')->when($request->filled('currency'), fn ($builder) => $builder->where('currency', strtoupper($request->string('currency')->toString())))->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()))->when($request->filled('search'), fn ($builder) => $builder->where(fn ($nested) => $nested->where('display_name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('reference', 'like', '%'.$request->string('search')->toString().'%')->orWhere('bank_name', 'like', '%'.$request->string('search')->toString().'%')));
        $accounts = $query->latest()->paginate($this->perPage($request));
        $transactionTotals = FinanceBankTransaction::query()->select('currency', 'direction', DB::raw('SUM(amount) as total'))->groupBy('currency', 'direction')->get()->groupBy('currency')->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [$row->direction => (string) $row->total]));
        return response()->json(['data' => $accounts, 'kpis' => ['active_accounts' => (clone $query)->where('status', 'active')->count(), 'verified_accounts' => (clone $query)->where('verification_status', 'verified')->count(), 'unmatched_transactions' => FinanceBankTransaction::where('reconciliation_status', 'unmatched')->count(), 'accounts_requiring_reconciliation' => (clone $query)->where(function ($q) { $q->whereNull('last_statement_date')->orWhere('last_statement_date', '<', now()->subMonth()->toDateString()); })->count()], 'transaction_totals_by_currency' => $transactionTotals, 'definitions' => ['book_balance' => 'Unavailable until posted accounting activity is linked to this bank account.', 'statement_balance' => 'Unavailable until a verified bank statement is imported.', 'available_balance' => 'Unavailable: no official bank synchronization is enabled.']]);
    }

    public function bankAccount(Request $request, int $id)
    {
        $account = FinanceBankAccount::findOrFail($id);
        return response()->json(['data' => $account, 'balances' => ['book' => null, 'statement' => null, 'available' => null, 'restricted' => $account->is_restricted ? $account->opening_balance : '0.00', 'freshness' => ['source' => 'manual registry', 'as_of' => $account->last_statement_date?->toDateString()]], 'transactions' => FinanceBankTransaction::where('bank_account_id', $account->id)->latest('transaction_date')->paginate($this->perPage($request)), 'reconciliations' => FinanceBankReconciliation::where('bank_account_id', $account->id)->latest('period_end')->limit(12)->get()]);
    }

    public function bankInstitutions()
    {
        return response()->json(['data' => FinanceBankInstitution::where('status', 'active')->orderBy('name')->get()]);
    }

    public function storeBankInstitution(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'short_name' => 'nullable|string|max:80', 'country' => 'nullable|string|size:2', 'institution_code' => 'nullable|string|max:80', 'swift_bic' => 'nullable|string|max:40', 'supported_account_types' => 'nullable|array']);
        return response()->json(['data' => FinanceBankInstitution::create($data + ['status' => 'active'])], 201);
    }

    public function updateBankAccount(Request $request, int $id)
    {
        $account = FinanceBankAccount::findOrFail($id);
        $data = $request->validate(['bank_name' => 'sometimes|string|max:160', 'display_name' => 'sometimes|string|max:160', 'account_holder' => 'nullable|string|max:160', 'account_type' => 'sometimes|in:operating,savings,reserve,foreign_currency,restricted,other', 'country' => 'nullable|string|size:2', 'branch_name' => 'nullable|string|max:160', 'description' => 'nullable|string|max:5000', 'is_restricted' => 'boolean']);
        if (array_key_exists('account_number', $request->all())) throw ValidationException::withMessages(['account_number' => 'Verified payment destinations require a new reviewed configuration version.']);
        $account->fill($data)->save();
        return response()->json(['data' => $account->refresh()]);
    }

    public function verifyBankAccount(Request $request, int $id)
    {
        $data = $request->validate(['evidence_reference' => 'required|string|max:160']);
        $account = FinanceBankAccount::findOrFail($id); $account->forceFill(['verification_status' => 'verified', 'last_verified_at' => now(), 'verification_reference' => $data['evidence_reference']])->save();
        return response()->json(['data' => $account->refresh(), 'message' => 'Account marked verified against the supplied evidence reference.']);
    }

    public function bankTransactions(Request $request, int $id)
    {
        FinanceBankAccount::findOrFail($id);
        $data = $request->validate(['direction' => 'nullable|in:incoming,outgoing', 'reconciliation_status' => 'nullable|in:matched,unmatched,partial,review_required', 'per_page' => 'nullable|integer|min:1|max:100']);
        return response()->json(['data' => FinanceBankTransaction::where('bank_account_id', $id)->when(isset($data['direction']), fn ($q) => $q->where('direction', $data['direction']))->when(isset($data['reconciliation_status']), fn ($q) => $q->where('reconciliation_status', $data['reconciliation_status']))->latest('transaction_date')->paginate($data['per_page'] ?? 25)]);
    }

    public function storeBankTransaction(Request $request, int $id)
    {
        FinanceBankAccount::findOrFail($id);
        $data = $request->validate(['transaction_identifier' => 'required|string|max:160', 'transaction_date' => 'required|date', 'value_date' => 'nullable|date', 'description' => 'nullable|string|max:5000', 'currency' => 'required|string|size:3', 'amount' => 'required|numeric|gt:0', 'direction' => 'required|in:incoming,outgoing', 'transaction_type' => 'required|in:customer_collection,supplier_settlement,deposit,withdrawal,internal_transfer,bank_charge,interest,refund,payroll,tax,adjustment,other', 'source_reference' => 'nullable|string|max:160']);
        return response()->json(['data' => FinanceBankTransaction::firstOrCreate(['bank_account_id' => $id, 'transaction_identifier' => $data['transaction_identifier']], $data + ['bank_account_id' => $id])], 201);
    }

    public function bankReconciliations(Request $request)
    {
        return response()->json(['data' => FinanceBankReconciliation::latest('period_end')->paginate($this->perPage($request))]);
    }

    public function internalTransfers(Request $request)
    {
        return response()->json(['data' => FinanceInternalTransfer::latest()->paginate($this->perPage($request))]);
    }

    public function revenueOverview(Request $request)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        return response()->json(['data' => $this->revenueService->overview($data)]);
    }

    public function planningOverview(Request $request)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        return response()->json(['data' => $this->planningService->overview($data)]);
    }

    public function planningBudgets(Request $request)
    {
        $data = $request->validate(['fiscal_year' => 'nullable|integer|min:2000|max:2100', 'status' => 'nullable|in:draft,submitted,approved,active,rejected,archived', 'currency' => 'nullable|string|size:3', 'per_page' => 'nullable|integer|min:1|max:100']);
        return response()->json(['data' => $this->planningService->budgets($data)]);
    }

    public function storePlanningBudget(Request $request)
    {
        $data = $request->validate([
            'reference' => 'nullable|string|max:80|unique:finance_planning_budgets,reference',
            'name' => 'required|string|max:180',
            'budget_type' => 'required|in:revenue,opex,capex,workforce,department,cost_center,project,campaign,procurement,cash',
            'fiscal_year' => 'required|integer|min:2000|max:2100',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'currency' => 'required|string|size:3',
            'owner_id' => 'nullable|exists:users,id',
            'department' => 'nullable|string|max:120',
            'cost_center' => 'nullable|string|max:120',
            'control_policy' => 'nullable|in:advisory,soft,hard',
            'description' => 'nullable|string|max:5000',
            'lines' => 'required|array|min:1',
            'lines.*.category' => 'required|string|max:160',
            'lines.*.account_reference' => 'nullable|string|max:120',
            'lines.*.project_id' => 'nullable|exists:projects,id',
            'lines.*.campaign_id' => 'nullable|exists:marketing_campaigns,id',
            'lines.*.service_id' => 'nullable|exists:services,id',
            'lines.*.cost_center' => 'nullable|string|max:120',
            'lines.*.period_start' => 'required|date',
            'lines.*.period_end' => 'required|date|after_or_equal:lines.*.period_start',
            'lines.*.quantity' => 'nullable|numeric|min:0',
            'lines.*.unit_cost' => 'nullable|numeric|min:0',
            'lines.*.amount' => 'required|numeric|min:0',
            'lines.*.assumption' => 'nullable|string|max:3000',
            'lines.*.notes' => 'nullable|string|max:3000',
        ]);
        return response()->json(['data' => $this->planningService->createDraft($data, (int) $request->user()->id)], 201);
    }

    public function submitPlanningBudget(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:2000']);
        $budget = FinancePlanningBudget::findOrFail($id);
        return response()->json(['data' => $this->planningService->submit($budget, (int) $request->user()->id, $data['reason'] ?? null)]);
    }

    public function approvePlanningBudget(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:2000']);
        $budget = FinancePlanningBudget::findOrFail($id);
        return response()->json(['data' => $this->planningService->approve($budget, (int) $request->user()->id, $data['reason'] ?? null)]);
    }

    public function activatePlanningBudget(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:2000']);
        $budget = FinancePlanningBudget::findOrFail($id);
        return response()->json(['data' => $this->planningService->activate($budget, (int) $request->user()->id, $data['reason'] ?? null)]);
    }

    public function accountingOverview(Request $request)
    {
        return response()->json(['data' => $this->accountingService->overview()]);
    }

    public function accountingBooks(Request $request)
    {
        return response()->json(['data' => FinanceAccountingBook::withCount(['accounts', 'journals'])->with('periods')->orderBy('name')->get()]);
    }

    public function storeAccountingBook(Request $request)
    {
        $data = $request->validate([
            'reference' => 'nullable|string|max:80|unique:finance_accounting_books,reference',
            'name' => 'required|string|max:180',
            'legal_entity' => 'nullable|string|max:180',
            'functional_currency' => 'required|string|size:3',
            'reporting_currency' => 'nullable|string|size:3',
            'framework' => 'nullable|string|max:80',
            'timezone' => 'nullable|string|max:80',
            'fiscal_year_start_month' => 'nullable|integer|min:1|max:12',
            'fiscal_year' => 'nullable|integer|min:2000|max:2100',
            'starter_template' => 'boolean',
        ]);
        return response()->json(['data' => $this->accountingService->createBook($data, (int) $request->user()->id)], 201);
    }

    public function accountingAccounts(Request $request)
    {
        $data = $request->validate(['book_id' => 'nullable|exists:finance_accounting_books,id', 'status' => 'nullable|in:active,archived', 'account_class' => 'nullable|in:asset,liability,equity,revenue,expense']);
        $data['book_id'] ??= FinanceAccountingBook::where('status', 'active')->value('id');
        $accounts = FinanceAccountingAccount::query()->where('book_id', $data['book_id'])->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))->when(isset($data['account_class']), fn ($query) => $query->where('account_class', $data['account_class']))->with('parent')->orderBy('code')->get();
        return response()->json(['data' => $accounts]);
    }

    public function storeAccountingAccount(Request $request)
    {
        $data = $request->validate(['book_id' => 'required|exists:finance_accounting_books,id', 'code' => 'required|string|max:30', 'name' => 'required|string|max:180', 'account_class' => 'required|in:asset,liability,equity,revenue,expense', 'account_group' => 'nullable|string|max:80', 'parent_id' => 'nullable|exists:finance_accounting_accounts,id', 'normal_balance' => 'nullable|in:debit,credit', 'posting_allowed' => 'boolean', 'control_account' => 'boolean', 'statement_section' => 'nullable|string|max:120', 'currency' => 'nullable|string|size:3', 'effective_from' => 'nullable|date']);
        $book = FinanceAccountingBook::findOrFail($data['book_id']);
        return response()->json(['data' => $this->accountingService->createAccount($book, $data)], 201);
    }

    public function accountingJournals(Request $request)
    {
        $data = $request->validate(['book_id' => 'nullable|exists:finance_accounting_books,id', 'status' => 'nullable|in:draft,submitted,approved,posted', 'per_page' => 'nullable|integer|min:1|max:100']);
        $data['book_id'] ??= FinanceAccountingBook::where('status', 'active')->value('id');
        $journals = FinanceAccountingJournal::query()->where('book_id', $data['book_id'])->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))->with(['lines.account', 'period'])->latest('entry_date')->paginate($data['per_page'] ?? 25);
        return response()->json(['data' => $journals]);
    }

    public function storeAccountingJournal(Request $request)
    {
        $data = $request->validate(['book_id' => 'required|exists:finance_accounting_books,id', 'entry_date' => 'required|date', 'currency' => 'required|string|size:3', 'journal_type' => 'nullable|string|max:80', 'description' => 'nullable|string|max:5000', 'source_type' => 'nullable|string|max:120', 'source_id' => 'nullable|integer', 'idempotency_key' => 'nullable|string|max:180', 'lines' => 'required|array|min:2', 'lines.*.account_id' => 'required|integer', 'lines.*.description' => 'nullable|string|max:500', 'lines.*.debit' => 'nullable|numeric|min:0', 'lines.*.credit' => 'nullable|numeric|min:0', 'lines.*.currency' => 'nullable|string|size:3', 'lines.*.exchange_rate' => 'nullable|numeric|min:0', 'lines.*.project_id' => 'nullable|exists:projects,id', 'lines.*.client_id' => 'nullable|exists:clients,id', 'lines.*.cost_center' => 'nullable|string|max:120']);
        $book = FinanceAccountingBook::findOrFail($data['book_id']);
        return response()->json(['data' => $this->accountingService->createDraftJournal($book, $data, (int) $request->user()->id)], 201);
    }

    public function submitAccountingJournal(Request $request, int $id)
    {
        return response()->json(['data' => $this->accountingService->submit(FinanceAccountingJournal::findOrFail($id), (int) $request->user()->id)]);
    }

    public function approveAccountingJournal(Request $request, int $id)
    {
        return response()->json(['data' => $this->accountingService->approve(FinanceAccountingJournal::findOrFail($id), (int) $request->user()->id)]);
    }

    public function postAccountingJournal(Request $request, int $id)
    {
        return response()->json(['data' => $this->accountingService->post(FinanceAccountingJournal::findOrFail($id), (int) $request->user()->id)]);
    }

    public function accountingTrialBalance(Request $request)
    {
        $data = $request->validate(['book_id' => 'nullable|exists:finance_accounting_books,id', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        $data['book_id'] ??= FinanceAccountingBook::where('status', 'active')->value('id');
        return response()->json(['data' => $this->accountingService->trialBalance($data)]);
    }

    public function accountingProfitLoss(Request $request)
    {
        $data = $request->validate(['book_id' => 'nullable|exists:finance_accounting_books,id', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        $data['book_id'] ??= FinanceAccountingBook::where('status', 'active')->value('id');
        return response()->json(['data' => $this->accountingService->profitAndLoss($data)]);
    }

    public function accountingBalanceSheet(Request $request)
    {
        $data = $request->validate(['book_id' => 'nullable|exists:finance_accounting_books,id', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'currency' => 'nullable|string|size:3']);
        $data['book_id'] ??= FinanceAccountingBook::where('status', 'active')->value('id');
        return response()->json(['data' => $this->accountingService->balanceSheet($data)]);
    }

    public function storeBankAccount(Request $request)
    {
        $data = $request->validate(['reference' => 'nullable|string|max:40|unique:finance_bank_accounts,reference', 'bank_name' => 'required|string|max:160', 'display_name' => 'required|string|max:160', 'account_holder' => 'nullable|string|max:160', 'account_number' => 'nullable|string|max:160', 'account_type' => 'required|in:operating,savings,reserve,foreign_currency,restricted,other', 'currency' => 'required|string|size:3', 'legal_entity_id' => 'nullable|integer', 'is_restricted' => 'boolean', 'opening_balance' => 'nullable|numeric', 'opening_balance_date' => 'nullable|date', 'reconciliation_frequency' => 'nullable|in:daily,weekly,monthly,quarterly']);
        return response()->json(['data' => $this->bankAccountService->create($data, $request->user())], 201);
    }

    public function updateBankAccountStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:active,inactive,archived']);
        return response()->json(['data' => $this->bankAccountService->transition(FinanceBankAccount::findOrFail($id), $data['status'])]);
    }

    public function updateSetting(Request $request, string $key)
    {
        $data = $request->validate(['value' => ['nullable']]);
        $setting = FinanceBillingSetting::updateOrCreate(['key' => $key], ['value' => $data['value'] ?? null]);

        return response()->json(['data' => ['key' => $setting->key, 'value' => $setting->is_sensitive ? null : $setting->value]]);
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 20), 1), 100);
    }

    private function sumCurrency(array $byCurrency, string $key): array
    {
        $values = [];
        foreach ($byCurrency as $currency => $totals) {
            $values[$currency] = $totals[$key];
        }

        return $values;
    }
}
