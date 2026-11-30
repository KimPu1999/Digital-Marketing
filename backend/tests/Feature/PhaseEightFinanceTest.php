<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseEightFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_invoice_totals_are_calculated_server_side_and_payment_allocation_is_idempotent(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-FIN01', 'full_name' => 'Finance client', 'status' => 'active']);

        $invoice = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/invoices', [
            'client_id' => $client->id,
            'currency' => 'USD',
            'items' => [['description' => 'Strategy retainer', 'quantity' => 2, 'unit_price' => 100, 'discount_amount' => 10, 'tax_amount' => 19]],
        ])->assertCreated()->json('data');

        $this->assertSame('209.00', $invoice['total']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/invoices/'.$invoice['id'].'/issue')->assertOk();
        $firstPayment = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/payments', ['client_id' => $client->id, 'amount' => 209, 'currency' => 'USD', 'idempotency_key' => 'payment-once'])->assertCreated()->json('data');
        $duplicatePayment = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/payments', ['client_id' => $client->id, 'amount' => 209, 'currency' => 'USD', 'idempotency_key' => 'payment-once'])->assertCreated()->json('data');
        $this->assertSame($firstPayment['id'], $duplicatePayment['id']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/payments/'.$firstPayment['id'].'/confirm')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/payments/'.$firstPayment['id'].'/allocate', ['invoice_id' => $invoice['id'], 'amount' => 209])->assertOk();
        $this->assertDatabaseHas('finance_invoices', ['id' => $invoice['id'], 'status' => 'paid', 'paid_amount' => 209]);
        $this->assertDatabaseHas('finance_receipts', ['payment_id' => $firstPayment['id']]);
    }
}
