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

class FinanceWorkspacePhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_quotation_totals_are_server_calculated_and_list_filters_are_supported(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE02', 'full_name' => 'Phase Two Client', 'status' => 'active']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/quotations', [
            'client_id' => $client->id,
            'currency' => 'usd',
            'discount' => 20,
            'tax_amount' => 18,
            'items' => [['description' => 'Campaign planning', 'quantity' => 2, 'unit_price' => 100]],
        ])->assertCreated()->assertJsonPath('data.total', '198.00');

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/quotations?client_id='.$client->id.'&currency=USD&status=draft')
            ->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.currency', 'USD');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/quotations', [
            'client_id' => $client->id,
            'currency' => 'USD',
            'discount' => 500,
            'items' => [['description' => 'Invalid discount', 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(422)->assertJsonValidationErrors('discount');
    }

    public function test_repeated_order_creation_from_one_quotation_does_not_duplicate_the_order(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE02-ORDER', 'full_name' => 'Order Client', 'status' => 'active']);
        $quote = DB::table('crm_quotations')->insertGetId(['number' => 'QT-PHASE02-ORDER', 'client_id' => $client->id, 'status' => 'accepted', 'currency' => 'USD', 'subtotal' => 100, 'discount' => 0, 'tax_amount' => 0, 'total' => 100, 'created_at' => now(), 'updated_at' => now()]);
        $payload = ['client_id' => $client->id, 'quotation_id' => $quote, 'currency' => 'USD', 'items' => [['description' => 'Accepted service', 'quantity' => 1, 'unit_price' => 100]]];

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/orders', $payload)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/orders', $payload)->assertOk();
        $this->assertDatabaseCount('finance_orders', 1);
    }

    public function test_invoice_issuance_is_idempotent_after_the_first_successful_issue(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE02-INVOICE', 'full_name' => 'Invoice Client', 'status' => 'active']);
        $invoice = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/invoices', ['client_id' => $client->id, 'currency' => 'USD', 'items' => [['description' => 'Retainer', 'quantity' => 1, 'unit_price' => 250]]])->assertCreated()->json('data');

        $first = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/invoices/'.$invoice['id'].'/issue')->assertOk()->json('data');
        $second = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/invoices/'.$invoice['id'].'/issue')->assertOk()->json('data');
        $this->assertSame($first['number'], $second['number']);
        $this->assertSame(1, FinanceInvoice::whereKey($invoice['id'])->count());
    }
}
