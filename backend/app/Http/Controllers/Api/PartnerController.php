<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\CommissionLedgerEntry;
use App\Models\Partner;
use App\Models\PartnerAgency;
use App\Models\PartnerPayoutAccount;
use App\Models\PartnerPayoutRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\FinanceMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class PartnerController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'country' => ['required', 'string', 'size:2'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', 'in:referral,affiliate,reseller,white_label,enterprise'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'agreement_accepted' => ['accepted'],
            'privacy_consent' => ['accepted'],
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['contact_name'], 'email' => Str::lower(trim($data['email'])), 'password' => $data['password'], 'phone' => $data['phone'] ?? null, 'status' => 'active']);
            $user->roles()->sync([Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer'])->id]);
            $partner = Partner::create([
                'user_id' => $user->id,
                'name' => $data['business_name'],
                'type' => $data['type'],
                'status' => 'pending_review',
                'code' => 'PRT-'.Str::upper(Str::random(10)),
                'country' => Str::upper($data['country']),
                'contact_name' => $data['contact_name'],
                'contact_email' => $user->email,
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'description' => $data['description'] ?? null,
                'agreement_accepted_at' => now(),
                'privacy_consented_at' => now(),
            ]);
            $user->sendEmailVerificationNotification();

            return response()->json(['data' => ['partner' => $partner, 'user' => new UserResource($user->load('roles'))], 'message' => 'Partner application submitted for review. Verify the email address before partner access is enabled.'], 201);
        });
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device_name' => ['nullable', 'string', 'max:120']]);
        $user = User::where('email', Str::lower(trim($data['email'])))->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'The provided credentials are incorrect.');
        $partner = Partner::where('user_id', $user->id)->first();
        abort_unless($partner, 403, 'This account is not registered as a partner.');
        abort_unless($user->isActive() && $user->hasVerifiedEmail(), 403, 'Verify the active partner account before signing in.');
        abort_unless(in_array($partner->status, ['approved', 'active'], true), 403, 'This partner application is not active.');
        $token = $user->createToken($data['device_name'] ?? 'partner-web', ['partner']);

        return response()->json(['data' => new UserResource($user->load('roles')), 'token' => $token->plainTextToken, 'token_type' => 'Bearer', 'partner' => $partner]);
    }

    public function dashboard(Request $request, FinanceMoney $money)
    {
        $partner = $this->partner($request);
        $agencies = PartnerAgency::where('partner_id', $partner->id);
        $ledger = CommissionLedgerEntry::where('partner_id', $partner->id);
        $currency = $request->query('currency');
        $balance = collect(['pending', 'available', 'paid', 'reversed'])->mapWithKeys(fn (string $status): array => [$status => (clone $ledger)->where('status', $status)->when($currency, fn ($q) => $q->where('currency', strtoupper($currency)))->selectRaw('currency, SUM(commission_amount) amount')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => $money->normalize($row->amount)])->all()])->all();
        $reserved = PartnerPayoutRequest::where('partner_id', $partner->id)->whereIn('status', ['requested', 'under_review', 'approved', 'processing'])->when($currency, fn ($q) => $q->where('currency', strtoupper($currency)))->selectRaw('currency, SUM(requested_amount) amount')->groupBy('currency')->get()->mapWithKeys(fn ($row): array => [$row->currency => $money->normalize($row->amount)]);

        return response()->json(['data' => ['partner' => $partner, 'agencies' => ['total' => (clone $agencies)->count(), 'active' => (clone $agencies)->where('status', 'active')->count(), 'attributed' => (clone $agencies)->where('status', 'attributed')->count()], 'commissions' => $balance, 'reserved_payouts' => $reserved, 'definitions' => ['pending' => 'Verified commission held until its availability date.', 'available' => 'Commission eligible for payout request.', 'paid' => 'Commission represented by completed payout records.', 'reversed' => 'Negative or reversal accounting entries.']]]);
    }

    public function agencies(Request $request)
    {
        return response()->json(['data' => PartnerAgency::where('partner_id', $this->partner($request)->id)->with('client:id,identifier,full_name,status')->latest()->paginate(25)]);
    }

    public function payoutAccounts(Request $request)
    {
        return response()->json(['data' => PartnerPayoutAccount::where('partner_id', $this->partner($request)->id)->latest()->get()]);
    }

    public function storePayoutAccount(Request $request)
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:120'], 'provider' => ['required', 'in:manual,stripe,paypal'], 'destination' => ['required', 'string', 'min:4', 'max:255']]);
        $destination = trim($data['destination']);
        $account = PartnerPayoutAccount::create(['partner_id' => $this->partner($request)->id, 'label' => $data['label'], 'provider' => $data['provider'], 'masked_reference' => '••••'.substr($destination, -4), 'destination_hash' => hash('sha256', $destination), 'status' => 'pending']);
        return response()->json(['data' => $account, 'message' => 'Payout destination submitted for finance verification.'], 201);
    }

    public function payouts(Request $request)
    {
        return response()->json(['data' => PartnerPayoutRequest::where('partner_id', $this->partner($request)->id)->with('payoutAccount')->latest()->paginate(25)]);
    }

    public function requestPayout(Request $request, FinanceMoney $money)
    {
        $data = $request->validate(['payout_account_id' => ['required', 'integer'], 'amount' => ['required', 'numeric', 'gt:0'], 'currency' => ['required', 'string', 'size:3']]);
        $partner = $this->partner($request);
        $currency = strtoupper($data['currency']);
        $payout = DB::transaction(function () use ($data, $partner, $currency, $money) {
            $account = PartnerPayoutAccount::where('partner_id', $partner->id)->whereKey($data['payout_account_id'])->lockForUpdate()->first();
            abort_unless($account && $account->status === 'verified', 422, 'A verified payout destination is required.');
            $available = CommissionLedgerEntry::where('partner_id', $partner->id)->where('currency', $currency)->where('status', 'available')->lockForUpdate()->sum('commission_amount');
            $reserved = PartnerPayoutRequest::where('partner_id', $partner->id)->where('currency', $currency)->whereIn('status', ['requested', 'under_review', 'approved', 'processing'])->lockForUpdate()->sum('requested_amount');
            $remaining = $money->subtract((string) $available, (string) $reserved);
            abort_unless($money->compare($remaining, (string) $data['amount']) >= 0, 422, 'The requested amount exceeds the available commission balance.');
            return PartnerPayoutRequest::create(['partner_id' => $partner->id, 'payout_account_id' => $account->id, 'requested_amount' => $money->normalize($data['amount']), 'currency' => $currency, 'status' => 'requested', 'requested_at' => now()]);
        });
        return response()->json(['data' => $payout], 201);
    }

    private function partner(Request $request): Partner
    {
        $token = $request->bearerToken() ? PersonalAccessToken::findToken($request->bearerToken()) : null;
        abort_unless($token instanceof PersonalAccessToken && $token->tokenable instanceof User && $token->can('partner'), 401, 'A partner bearer token is required.');
        $partner = Partner::where('user_id', $token->tokenable_id)->first();
        abort_unless($partner && in_array($partner->status, ['approved', 'active'], true), 403, 'An active partner workspace is required.');
        return $partner;
    }
}
