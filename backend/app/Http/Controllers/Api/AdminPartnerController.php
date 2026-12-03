<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommissionLedgerEntry;
use App\Models\FinancePayment;
use App\Models\Partner;
use App\Models\PartnerAgency;
use App\Models\PartnerPayoutAccount;
use App\Models\PartnerPayoutRequest;
use App\Services\FinanceMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminPartnerController extends Controller
{
    public function applications(Request $request)
    {
        return response()->json(['data' => Partner::whereIn('status', ['pending_review', 'approved', 'active', 'restricted', 'suspended', 'terminated'])->latest()->paginate(min(max($request->integer('per_page', 25), 1), 100))]);
    }

    public function status(Request $request, Partner $partner)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,active,restricted,suspended,terminated,archived'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $previous = $partner->status;
        abort_if($data['status'] === 'active' && ! in_array($previous, ['approved', 'active'], true), 422, 'Only approved partners can become active.');
        $values = ['status' => $data['status'], 'suspended_at' => $data['status'] === 'suspended' ? now() : null, 'terminated_at' => $data['status'] === 'terminated' ? now() : null];
        if ($data['status'] === 'approved') $values += ['approved_at' => now(), 'approved_by' => $request->user()->id];
        $partner->update($values);
        app(\App\Services\SecurityAuditService::class)->event($request, 'partner.status_changed', 'info', $request->user(), ['partner_id' => $partner->id, 'from' => $previous, 'to' => $data['status'], 'reason' => $data['reason'] ?? null]);
        return response()->json(['data' => $partner->fresh()]);
    }

    public function attachAgency(Request $request, Partner $partner)
    {
        $data = $request->validate(['client_id' => ['required', 'integer', 'exists:clients,id']]);
        $relationship = PartnerAgency::firstOrCreate(['partner_id' => $partner->id, 'client_id' => $data['client_id']], ['status' => 'attributed', 'attributed_at' => now()]);
        return response()->json(['data' => $relationship->load('client')], $relationship->wasRecentlyCreated ? 201 : 200);
    }

    public function recordCommission(Request $request, FinanceMoney $money)
    {
        $data = $request->validate(['partner_id' => ['required', 'exists:partners,id'], 'client_id' => ['required', 'exists:clients,id'], 'payment_id' => ['required', 'exists:finance_payments,id'], 'rate' => ['required', 'numeric', 'gt:0', 'max:100'], 'holding_days' => ['nullable', 'integer', 'min:0', 'max:365'], 'idempotency_key' => ['required', 'string', 'max:160']]);
        $entry = DB::transaction(function () use ($data, $money) {
            $payment = FinancePayment::whereKey($data['payment_id'])->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'confirmed', 422, 'Commission requires a confirmed payment.');
            abort_unless(PartnerAgency::where('partner_id', $data['partner_id'])->where('client_id', $data['client_id'])->whereIn('status', ['attributed', 'active'])->exists(), 422, 'The partner is not authorized for this agency relationship.');
            $existing = CommissionLedgerEntry::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) return $existing;
            $amount = $money->percentage((string) $payment->amount, (string) $data['rate']);
            return CommissionLedgerEntry::create(['partner_id' => $data['partner_id'], 'client_id' => $data['client_id'], 'payment_id' => $payment->id, 'entry_type' => 'commission', 'status' => ((int) ($data['holding_days'] ?? 30)) > 0 ? 'pending' : 'available', 'eligible_amount' => $payment->amount, 'commission_amount' => $amount, 'rate' => $data['rate'], 'currency' => strtoupper($payment->currency), 'available_at' => now()->addDays((int) ($data['holding_days'] ?? 30)), 'idempotency_key' => $data['idempotency_key'], 'evidence' => ['payment_status' => $payment->status, 'payment_confirmed_at' => $payment->confirmed_at?->toIso8601String(), 'calculated_by' => 'confirmed_payment']]);
        });
        return response()->json(['data' => $entry], $entry->wasRecentlyCreated ? 201 : 200);
    }

    public function payouts(Request $request)
    {
        return response()->json(['data' => PartnerPayoutRequest::with(['payoutAccount', 'partner'])->latest()->paginate(min(max($request->integer('per_page', 25), 1), 100))]);
    }

    public function payoutAccountStatus(Request $request, PartnerPayoutAccount $account)
    {
        $data = $request->validate(['status' => ['required', 'in:verified,rejected'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $account->update(['status' => $data['status'], 'verified_by' => $request->user()->id, 'verified_at' => $data['status'] === 'verified' ? now() : null]);
        return response()->json(['data' => $account->fresh()]);
    }

    public function payoutStatus(Request $request, PartnerPayoutRequest $payout)
    {
        $data = $request->validate(['status' => ['required', 'in:under_review,approved,processing,paid,failed,rejected,cancelled'], 'transfer_reference' => ['nullable', 'string', 'max:160'], 'failure_reason' => ['nullable', 'string', 'max:1000']]);
        $allowed = ['requested' => ['under_review', 'rejected', 'cancelled'], 'under_review' => ['approved', 'rejected'], 'approved' => ['processing', 'rejected'], 'processing' => ['paid', 'failed']];
        abort_unless(in_array($data['status'], $allowed[$payout->status] ?? [], true), 422, 'This payout transition is not allowed.');
        $payout->update(['status' => $data['status'], 'reviewed_by' => $request->user()->id, 'approved_at' => $data['status'] === 'approved' ? now() : $payout->approved_at, 'paid_at' => $data['status'] === 'paid' ? now() : $payout->paid_at, 'transfer_reference' => $data['transfer_reference'] ?? $payout->transfer_reference, 'failure_reason' => $data['failure_reason'] ?? null, 'approved_amount' => $data['status'] === 'approved' ? $payout->requested_amount : $payout->approved_amount]);
        return response()->json(['data' => $payout->fresh()]);
    }
}
