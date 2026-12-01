<?php

namespace Tests\Feature;

use App\Models\ComplianceControl;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseNineteenSecurityGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        return $user;
    }

    public function test_api_credential_secret_is_only_returned_at_creation_and_can_be_revoked(): void
    {
        $admin = $this->admin();
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/credentials', ['name' => 'Reporting integration', 'scopes' => ['analytics.read']])->assertCreated();
        $token = $response->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertNull($response->json('data.credential.token_hash'));
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/security/governance/credentials')->assertOk()->assertJsonMissing(['token' => $token]);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/security/governance/credentials/'.$response->json('data.credential.id').'/revoke')->assertOk();
        $this->assertNotNull(\App\Models\SecurityApiCredential::firstOrFail()->revoked_at);
    }

    public function test_privacy_request_and_compliance_evidence_are_auditable(): void
    {
        $admin = $this->admin();
        $privacy = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/privacy-requests', ['email' => 'person@example.com', 'type' => 'export'])->assertCreated();
        $this->assertDatabaseHas('privacy_requests', ['id' => $privacy->json('data.id'), 'status' => 'received']);
        $control = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/compliance-controls', ['framework' => 'SOC 2', 'control_key' => 'CC6.1', 'title' => 'Logical access controls'])->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/compliance-controls/'.$control->json('data.id').'/evidence', ['title' => 'Access review export'])->assertCreated();
        $this->assertDatabaseHas('compliance_evidence', ['compliance_control_id' => $control->json('data.id')]);
    }

    public function test_risk_score_is_calculated_and_recovery_drill_is_planned(): void
    {
        $admin = $this->admin();
        $risk = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/risks', ['title' => 'Credential leakage', 'category' => 'identity', 'likelihood' => 4, 'impact' => 5])->assertCreated();
        $this->assertSame(20, $risk->json('data.score'));
        $plan = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/recovery-plans', ['name' => 'Primary recovery plan', 'rto_minutes' => 60, 'rpo_minutes' => 15])->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/security/governance/recovery-plans/'.$plan->json('data.id').'/drills', ['scheduled_at' => now()->addWeek()->toIso8601String()])->assertCreated();
        $this->assertDatabaseHas('recovery_drills', ['disaster_recovery_plan_id' => $plan->json('data.id'), 'status' => 'planned']);
    }
}
