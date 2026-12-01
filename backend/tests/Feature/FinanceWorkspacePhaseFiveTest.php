<?php

namespace Tests\Feature;

use App\Models\FinanceExpense;
use App\Models\FinanceExpenseCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_expense_calculation_and_lifecycle_are_authorized(): void
    {
        $creator = User::factory()->create(['email_verified_at' => now()]);
        $creator->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $reviewer = User::factory()->create(['email_verified_at' => now()]);
        $reviewer->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $category = FinanceExpenseCategory::create(['name' => 'Software', 'slug' => 'software', 'code' => 'SOFT', 'is_active' => true]);

        $response = $this->actingAs($creator, 'sanctum')->postJson('/api/admin/finance/expenses', [
            'category_id' => $category->id,
            'description' => 'Analytics subscription',
            'business_purpose' => 'Campaign reporting',
            'net_amount' => '100.00',
            'tax_amount' => '15.00',
            'currency' => 'USD',
            'payment_source' => 'company_paid',
            'expense_date' => today()->toDateString(),
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.amount', '115.00');

        $id = $response->json('data.id');
        $this->actingAs($creator, 'sanctum')->postJson('/api/admin/finance/expenses/'.$id.'/submit')->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->actingAs($creator, 'sanctum')->postJson('/api/admin/finance/expenses/'.$id.'/approve')->assertUnprocessable();
        $this->actingAs($reviewer, 'sanctum')->postJson('/api/admin/finance/expenses/'.$id.'/approve')->assertOk()->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('finance_expenses', ['id' => $id, 'net_amount' => '100.00', 'tax_amount' => '15.00', 'amount' => '115.00', 'status' => 'approved']);
    }

    public function test_expense_category_endpoint_supports_nested_classification(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $parent = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/expense-categories', ['name' => 'Travel', 'slug' => 'travel'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/expense-categories', ['name' => 'Accommodation', 'slug' => 'accommodation', 'parent_id' => $parent['id'], 'receipt_required' => true])->assertCreated();

        $this->assertDatabaseHas('finance_expense_categories', ['slug' => 'accommodation', 'parent_id' => $parent['id'], 'receipt_required' => 1]);
    }
}
