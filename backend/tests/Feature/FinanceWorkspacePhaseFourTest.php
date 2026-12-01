<?php

namespace Tests\Feature;

use App\Models\FinanceCreditNote;
use App\Models\FinanceInvoice;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_credit_note_lifecycle_recalculates_invoice_balance_once(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $invoice = FinanceInvoice::create(['number' => 'INV-PHASE04-001', 'currency' => 'USD', 'total' => '1000.00', 'status' => 'issued']);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/credit-notes', [
            'invoice_id' => $invoice->id,
            'amount' => '200.00',
            'currency' => 'USD',
            'reason' => 'Approved service reduction',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $id = $response->json('data.id');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/credit-notes/'.$id.'/submit')->assertOk()->assertJsonPath('data.status', 'pending_review');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/credit-notes/'.$id.'/approve')->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/credit-notes/'.$id.'/issue')->assertOk()->assertJsonPath('data.status', 'issued');

        $this->assertDatabaseHas('finance_invoices', ['id' => $invoice->id, 'credit_amount' => '200.00', 'status' => 'issued']);
        $this->assertDatabaseHas('finance_credit_notes', ['id' => $id, 'status' => 'issued', 'client_visible' => 1]);
        $this->assertSame(1, FinanceCreditNote::where('invoice_id', $invoice->id)->where('status', 'issued')->count());
    }

    public function test_credit_note_cannot_exceed_remaining_invoice_balance(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $invoice = FinanceInvoice::create(['number' => 'INV-PHASE04-002', 'currency' => 'USD', 'total' => '1000.00', 'credit_amount' => '900.00', 'status' => 'issued']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/credit-notes', [
            'invoice_id' => $invoice->id,
            'amount' => '200.00',
            'currency' => 'USD',
            'reason' => 'Billing correction',
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');
    }
}
