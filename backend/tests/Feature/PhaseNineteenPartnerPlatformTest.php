<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinancePayment;
use App\Models\Partner;
use App\Models\PartnerPayoutAccount;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PhaseNineteenPartnerPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
    }

    public function test_public_partner_registration_creates_pending_application_without_admin_access(): void
    {
        $response = $this->postJson('/api/partner/register', [
            'business_name' => 'Emerald Partners', 'contact_name' => 'Partner Owner', 'email' => 'owner@emerald.test', 'country' => 'MM', 'type' => 'reseller', 'password' => 'password123', 'password_confirmation' => 'password123', 'agreement_accepted' => true, 'privacy_consent' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('partners', ['contact_email' => 'owner@emerald.test', 'status' => 'pending_review', 'type' => 'reseller']);
        $this->assertDatabaseHas('users', ['email' => 'owner@emerald.test']);
        $this->assertArrayNotHasKey('token', $response->json());
    }

    public function test_admin_approval_partner_login_and_scoped_commission_dashboard(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $owner = User::factory()->create(['email' => 'partner@emerald.test', 'email_verified_at' => now()]);
        $owner->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $partner = Partner::create(['user_id' => $owner->id, 'name' => 'Emerald Partners', 'type' => 'referral', 'status' => 'pending_review', 'code' => 'PRT-EMERALD']);
        $client = Client::create(['identifier' => 'CLI-PARTNER01', 'full_name' => 'Attributed agency', 'status' => 'active']);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/partners/'.$partner->id.'/status', ['status' => 'approved'])->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/partners/'.$partner->id.'/status', ['status' => 'active'])->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/'.$partner->id.'/agencies', ['client_id' => $client->id])->assertCreated();

        $payment = FinancePayment::create(['reference' => 'PAY-P19-01', 'client_id' => $client->id, 'amount' => '100.00', 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now()]);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/commission-ledger', ['partner_id' => $partner->id, 'client_id' => $client->id, 'payment_id' => $payment->id, 'rate' => 10, 'holding_days' => 0, 'idempotency_key' => 'p19-payment-01'])->assertCreated()->assertJsonPath('data.commission_amount', '10.00');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/commission-ledger', ['partner_id' => $partner->id, 'client_id' => $client->id, 'payment_id' => $payment->id, 'rate' => 10, 'holding_days' => 0, 'idempotency_key' => 'p19-payment-01'])->assertOk();

        $login = $this->postJson('/api/partner/login', ['email' => $owner->email, 'password' => 'password'])->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$login->json('token'))->getJson('/api/partner/dashboard')->assertOk()->assertJsonPath('data.commissions.available.USD', '10.00')->assertJsonPath('data.agencies.total', 1);
    }

    public function test_payout_request_requires_verified_destination_and_reserves_against_available_balance(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $owner->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $partner = Partner::create(['user_id' => $owner->id, 'name' => 'Payout Partner', 'type' => 'affiliate', 'status' => 'active', 'code' => 'PRT-PAYOUT']);
        DB::table('commission_ledger_entries')->insert(['partner_id' => $partner->id, 'entry_type' => 'commission', 'status' => 'available', 'eligible_amount' => 100, 'commission_amount' => 80, 'rate' => 10, 'currency' => 'USD', 'idempotency_key' => 'p19-payout-ledger', 'created_at' => now(), 'updated_at' => now()]);
        $account = PartnerPayoutAccount::create(['partner_id' => $partner->id, 'label' => 'Verified account', 'provider' => 'manual', 'masked_reference' => '••••1234', 'destination_hash' => hash('sha256', 'account-1234'), 'status' => 'verified', 'verified_at' => now()]);
        $login = $this->postJson('/api/partner/login', ['email' => $owner->email, 'password' => 'password'])->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$login->json('token'))->postJson('/api/partner/payouts', ['payout_account_id' => $account->id, 'amount' => 50, 'currency' => 'USD'])->assertCreated()->assertJsonPath('data.status', 'requested');
        $this->assertDatabaseHas('partner_payout_requests', ['partner_id' => $partner->id, 'requested_amount' => '50.00', 'status' => 'requested']);
    }
}
