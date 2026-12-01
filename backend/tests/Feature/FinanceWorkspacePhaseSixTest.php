<?php

namespace Tests\Feature;

use App\Models\FinanceVendor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkspacePhaseSixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_supplier_onboarding_lifecycle_preserves_reference_and_verification_evidence(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/vendors', [
            'name' => 'Northstar Cloud',
            'email' => 'billing@northstar-cloud.test',
            'currency' => 'USD',
            'category' => 'Cloud and hosting',
            'payment_terms_days' => 45,
        ])->assertCreated()->assertJsonPath('data.onboarding_status', 'draft');

        $id = $response->json('data.id');
        $reference = $response->json('data.reference');
        $this->assertNotEmpty($reference);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/vendors/'.$id.'/status', [
            'onboarding_status' => 'pending_verification',
        ])->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/vendors/'.$id.'/status', [
            'onboarding_status' => 'approved',
            'verification_notes' => 'Commercial information reviewed by finance.',
        ])->assertOk()->assertJsonPath('data.onboarding_status', 'approved');

        $this->assertDatabaseHas('finance_vendors', [
            'id' => $id,
            'reference' => $reference,
            'payment_terms_days' => 45,
            'onboarding_status' => 'approved',
            'verified_by' => $admin->id,
        ]);
    }

    public function test_supplier_search_excludes_archived_records_by_default_and_duplicate_names_are_rejected(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $vendor = FinanceVendor::create(['name' => 'Archived Studio', 'email' => 'archived@studio.test', 'currency' => 'USD', 'onboarding_status' => 'archived', 'status' => 'archived', 'archived_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/finance/vendors')->assertOk()->assertJsonMissing(['id' => $vendor->id]);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/finance/vendors', ['name' => 'Archived Studio', 'email' => 'new@studio.test', 'currency' => 'USD'])->assertUnprocessable();
    }
}
