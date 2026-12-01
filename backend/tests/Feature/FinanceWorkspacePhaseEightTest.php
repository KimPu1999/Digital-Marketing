<?php

namespace Tests\Feature;

use App\Models\FinanceBankAccount;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseEightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_bank_account_registry_masks_and_encrypts_account_identifier(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts', [
            'bank_name' => 'Synthetic Test Bank',
            'display_name' => 'Operating USD',
            'account_holder' => 'Northstar Agency',
            'account_number' => '1234 5678 9012',
            'account_type' => 'operating',
            'currency' => 'USD',
            'opening_balance' => '1000.00',
        ])->assertCreated()->assertJsonPath('data.masked_account_reference', '********9012');

        $id = $response->json('data.id');
        $this->assertDatabaseMissing('finance_bank_accounts', ['id' => $id, 'account_number_encrypted' => '1234 5678 9012']);
        $this->assertDatabaseHas('finance_bank_accounts', ['id' => $id, 'status' => 'active', 'currency' => 'USD']);
    }

    public function test_archived_bank_account_is_not_listed_or_reactivated(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $account = FinanceBankAccount::create(['reference' => 'BANK-ARCHIVE', 'bank_name' => 'Synthetic Test Bank', 'display_name' => 'Old Account', 'account_type' => 'operating', 'currency' => 'USD', 'status' => 'active']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts/'.$account->id.'/status', ['status' => 'archived'])->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/banking/accounts')->assertOk()->assertJsonMissing(['id' => $account->id]);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/banking/accounts/'.$account->id.'/status', ['status' => 'active'])->assertUnprocessable();
    }
}
