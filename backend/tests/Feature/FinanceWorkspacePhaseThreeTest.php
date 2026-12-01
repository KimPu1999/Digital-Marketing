<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinancePaymentMethod;
use App\Models\FinancePaymentProof;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FinanceWorkspacePhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_payment_proof_submission_remains_unverified_and_checks_payment_method_policy(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE03', 'full_name' => 'Payment Proof Client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $invoice = FinanceInvoice::create(['number' => 'INV-PHASE03', 'client_id' => $client->id, 'currency' => 'USD', 'total' => '500.00', 'status' => 'issued']);
        $method = FinancePaymentMethod::create(['display_name' => 'Bank transfer', 'method_type' => 'bank_transfer', 'supported_currencies' => ['USD'], 'minimum_amount' => 10, 'is_active' => true, 'is_visible' => true]);

        $this->actingAs($customer, 'sanctum')->post('/api/client/payment-proofs', [
            'invoice_id' => $invoice->id,
            'payment_method_id' => $method->id,
            'amount' => 250,
            'currency' => 'USD',
            'transfer_date' => today()->toDateString(),
            'transaction_reference' => 'BANK-PHASE03-001',
            'file' => UploadedFile::fake()->create('transfer.pdf', 20, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('data.status', 'submitted');

        $this->assertDatabaseHas('finance_payment_proofs', ['invoice_id' => $invoice->id, 'status' => 'submitted']);
        $this->assertDatabaseCount('finance_payments', 0);
    }

    public function test_payment_proof_amount_and_currency_are_checked_against_method_and_invoice(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-PHASE03-POLICY', 'full_name' => 'Policy Client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $invoice = FinanceInvoice::create(['number' => 'INV-PHASE03-POLICY', 'client_id' => $client->id, 'currency' => 'USD', 'total' => '500.00', 'status' => 'issued']);
        $method = FinancePaymentMethod::create(['display_name' => 'USD transfer', 'method_type' => 'bank_transfer', 'supported_currencies' => ['USD'], 'minimum_amount' => 100, 'maximum_amount' => 400, 'is_active' => true, 'is_visible' => true]);

        $this->actingAs($customer, 'sanctum')->post('/api/client/payment-proofs', [
            'invoice_id' => $invoice->id,
            'payment_method_id' => $method->id,
            'amount' => 50,
            'currency' => 'USD',
            'transfer_date' => today()->toDateString(),
            'transaction_reference' => 'BANK-PHASE03-002',
            'file' => UploadedFile::fake()->create('transfer.pdf', 20, 'application/pdf'),
        ])->assertStatus(422);

        $this->assertDatabaseCount('finance_payment_proofs', 0);
    }
}
