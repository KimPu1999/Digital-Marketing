<?php

namespace Tests\Feature;

use App\Models\FinanceInvoice;
use App\Models\FinanceSubscription;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_revenue_overview_uses_billed_and_subscription_sources_without_claiming_recognition(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $invoice = FinanceInvoice::create(['number' => 'INV-REV-001', 'status' => 'issued', 'currency' => 'USD', 'issue_date' => '2026-01-10', 'total' => '250.00', 'paid_amount' => '100.00', 'credit_amount' => '0.00']);
        $invoice->forceFill(['created_at' => '2026-01-10 10:00:00', 'updated_at' => '2026-01-10 10:00:00'])->saveQuietly();
        FinanceSubscription::create(['number' => 'SUB-REV-001', 'status' => 'active', 'currency' => 'USD', 'amount' => '120.00', 'billing_frequency' => 'monthly']);
        FinanceSubscription::create(['number' => 'SUB-REV-002', 'status' => 'active', 'currency' => 'USD', 'amount' => '1200.00', 'billing_frequency' => 'annual']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/revenue/overview?from=2026-01-01&to=2026-01-31')->assertOk()->assertJsonPath('data.by_currency.USD.billed', '250.00')->assertJsonPath('data.by_currency.USD.mrr', '220.00')->assertJsonPath('data.kpis.recognized_revenue', null)->assertJsonPath('data.kpis.deferred_revenue', null);
    }
}
