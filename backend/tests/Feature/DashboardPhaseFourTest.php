<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_client_dashboard_returns_scoped_finance_and_campaign_metrics(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE04', 'full_name' => 'Portal client', 'user_id' => $user->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-OTHER04', 'full_name' => 'Other client', 'status' => 'active']);
        FinanceInvoice::create(['number' => 'INV-PHASE04', 'client_id' => $client->id, 'currency' => 'USD', 'total' => 250, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        FinanceInvoice::create(['number' => 'INV-OTHER04', 'client_id' => $other->id, 'currency' => 'USD', 'total' => 999, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('finance_payments')->insert(['reference' => 'PAY-PHASE04', 'client_id' => $client->id, 'amount' => 100, 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now(), 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user, 'sanctum')->getJson('/api/client/dashboard')->assertOk()
            ->assertJsonPath('data.counts.outstanding_invoices', 1)->assertJsonPath('data.counts.confirmed_payments', 1)
            ->assertJsonPath('data.financial.outstanding_by_currency.USD', 250)->assertJsonPath('data.financial.confirmed_by_currency.USD', 100);
        $this->actingAs($user, 'sanctum')->getJson('/api/client/invoices')->assertOk()->assertJsonPath('data.data.0.number', 'INV-PHASE04')->assertJsonMissing(['number' => 'INV-OTHER04']);
    }
}
