<?php

namespace Tests\Feature;

use App\Models\BusinessRegistration;
use App\Models\FinancePackagePrice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRegistrationPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_resume_registration_select_authoritative_plan_and_submit_after_email_verification(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $package = $this->publishedPackage();
        FinancePackagePrice::create(['package_id' => $package->id, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'price' => 149, 'setup_fee' => 25, 'trial_days' => 14, 'effective_from' => now()->toDateString(), 'is_active' => true]);

        $registration = $this->actingAs($user, 'sanctum')->postJson('/api/business-registration', [
            'business_name' => 'Acme Growth Agency',
            'business_type' => 'agency',
            'country' => 'MM',
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->json('data');

        $this->assertDatabaseHas('finance_package_prices', ['package_id' => $package->id, 'price' => 149, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'is_active' => 1]);
        $this->actingAs($user, 'sanctum')->postJson('/api/business-registration/'.$registration['id'].'/select-plan', [
            'package_id' => $package->id,
            'currency' => 'USD',
            'billing_frequency' => 'monthly',
            'price' => 1,
        ])->assertOk()->assertJsonPath('data.plan.price', '149.00')->assertJsonPath('data.plan.trial_days', 14);

        $this->actingAs($user, 'sanctum')->postJson('/api/business-registration/'.$registration['id'].'/submit')->assertUnprocessable()->assertJsonPath('message', 'Verify your email address before submitting the business registration.');

        $user->markEmailAsVerified();
        $this->actingAs($user->fresh(), 'sanctum')->postJson('/api/business-registration/'.$registration['id'].'/submit')->assertOk()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.next_action', 'wait_for_review');
        $this->assertDatabaseHas('business_registrations', ['id' => $registration['id'], 'status' => 'submitted', 'selected_price' => 149]);
        $this->assertDatabaseHas('security_events', ['event_type' => 'business_registration.submitted']);
    }

    public function test_registration_is_scoped_to_owner_and_draft_creation_is_resumable(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $first = $this->actingAs($owner, 'sanctum')->postJson('/api/business-registration', ['business_name' => 'Resume Co'])->assertCreated()->json('data');
        $this->actingAs($owner, 'sanctum')->postJson('/api/business-registration', ['business_name' => 'Resume Co Updated'])->assertCreated()->assertJsonPath('data.id', $first['id']);
        $this->assertDatabaseCount('business_registrations', 1);
        $this->actingAs($other, 'sanctum')->getJson('/api/business-registration/status')->assertOk()->assertJsonPath('data', null);
        $this->actingAs($other, 'sanctum')->patchJson('/api/business-registration/'.$first['id'], ['business_name' => 'Cross tenant'])->assertNotFound();
    }

    public function test_plans_endpoint_exposes_only_published_visible_plans(): void
    {
        $this->publishedPackage();
        Package::create(['name' => 'Hidden', 'slug' => 'hidden-plan', 'price' => 50, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'is_visible' => false, 'status' => 'published']);
        Package::create(['name' => 'Draft', 'slug' => 'draft-plan', 'price' => 50, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'is_visible' => true, 'status' => 'draft']);

        $this->getJson('/api/business-registration/plans')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'growth-plan');
    }

    private function publishedPackage(): Package
    {
        return Package::create(['name' => 'Growth', 'slug' => 'growth-plan', 'price' => 99, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'is_visible' => true, 'status' => 'published', 'published_at' => now()]);
    }
}
