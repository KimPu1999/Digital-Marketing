<?php

namespace Tests\Feature;

use App\Models\CommercePromotionDraft;
use App\Models\Role;
use App\Models\User;
use App\Models\FinanceOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyEightCommerceTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_store_verification_and_sync_are_truthful(): void
    {
        $admin = $this->admin(); $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/commerce/providers')->assertOk()->json('data.0');
        $store = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/stores', ['provider_definition_id' => $provider['id'], 'name' => 'Planning store', 'external_store_id' => 'store-1'])->assertCreated()->json('data');
        $this->assertSame('verification_required', $store['status']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/stores/'.$store['id'].'/verify')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/stores/'.$store['id'].'/sync')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
    }

    public function test_product_observations_are_idempotent_and_not_finance_orders(): void
    {
        $admin = $this->admin(); $provider = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/commerce/providers')->json('data.0');
        $store = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/stores', ['provider_definition_id' => $provider['id'], 'name' => 'Catalog store'])->json('data');
        $payload = ['commerce_store_id' => $store['id'], 'external_product_id' => 'sku-product-1', 'title' => 'Observed product', 'price' => 12.50];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/products', $payload)->assertCreated()->assertJsonPath('data.status', 'unverified');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/products', $payload + ['price' => 13])->assertOk();
        $this->assertDatabaseCount('commerce_product_observations', 1);
        $this->assertSame(0, FinanceOrder::count());
    }

    public function test_loyalty_idempotency_and_promotion_gates_are_enforced(): void
    {
        $admin = $this->admin();
        $program = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/loyalty', ['name' => 'Member points'])->assertCreated()->json('data');
        $payload = ['customer_reference' => 'customer-1', 'points' => 25, 'entry_type' => 'manual_adjustment', 'idempotency_key' => 'points-1'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/loyalty/'.$program['id'].'/points', $payload)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/loyalty/'.$program['id'].'/points', $payload)->assertOk();
        $this->assertDatabaseCount('commerce_points_ledger', 1);
        $promotion = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/promotions', ['name' => 'Spring offer', 'promotion_type' => 'percent'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/promotions/'.$promotion['id'].'/submit')->assertOk()->assertJsonPath('data.approval_status', 'pending');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/promotions/'.$promotion['id'].'/publish')->assertStatus(422)->assertJsonPath('status', 'approval_required');
        CommercePromotionDraft::findOrFail($promotion['id'])->update(['approval_status' => 'approved']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/commerce/promotions/'.$promotion['id'].'/publish')->assertStatus(422)->assertJsonPath('status', 'configuration_required');
    }
}
