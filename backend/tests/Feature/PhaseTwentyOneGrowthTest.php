<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceCurrency;
use App\Models\Role;
use App\Models\SupportedLanguage;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyOneGrowthTest extends TestCase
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

    private function client(string $name): Client
    {
        return Client::create(['identifier' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(), 'type' => 'company', 'full_name' => $name, 'status' => 'active']);
    }

    public function test_branding_is_versioned_and_domain_verification_is_token_based(): void
    {
        $admin = $this->admin();
        $client = $this->client('Acme Tenant');
        $payload = ['brand_name' => 'Acme', 'primary_color' => '#112233', 'secondary_color' => '#223344', 'accent_color' => '#334455', 'status' => 'published'];

        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/white-label/branding/'.$client->id, $payload)->assertOk();
        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/white-label/branding/'.$client->id, $payload + ['brand_name' => 'Acme v2'])->assertOk();
        $this->assertDatabaseCount('branding_versions', 2);

        $domain = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains', ['client_id' => $client->id, 'domain' => 'acme.example.com'])->assertCreated();
        $token = $domain->json('data.verification_token');
        $this->assertNotEmpty($token);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/white-label/domains/'.$domain->json('data.domain.id').'/verify', ['verification_token' => $token])->assertOk()->assertJsonPath('data.status', 'verified');
        $this->assertDatabaseMissing('tenant_domains', ['verification_token_hash' => hash('sha256', $token)]);
    }

    public function test_usage_and_referral_events_are_idempotent_and_localization_is_validated(): void
    {
        $admin = $this->admin();
        $client = $this->client('Usage Tenant');
        SupportedLanguage::create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'enabled' => true]);
        FinanceCurrency::create(['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_active' => true, 'is_default' => true]);

        $usage = ['client_id' => $client->id, 'usage_type' => 'api_calls', 'quantity' => 12, 'unit' => 'calls', 'idempotency_key' => 'usage-001', 'period_start' => '2026-12-01', 'period_end' => '2026-12-31'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/growth/usage', $usage)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/growth/usage', $usage)->assertOk()->assertJsonPath('deduplicated', true);
        $this->assertDatabaseCount('metered_usage_records', 1);

        $this->actingAs($admin, 'sanctum')->putJson('/api/admin/white-label/localization/'.$client->id, ['language' => 'en', 'currency' => 'USD', 'timezone' => 'Asia/Yangon'])->assertOk();
        $partner = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners', ['name' => 'Acme Partners', 'type' => 'referral'])->assertCreated();
        $link = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/referral-links', ['partner_id' => $partner->json('data.id')])->assertCreated();
        $event = ['event_type' => 'registration', 'idempotency_key' => 'ref-001'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/referral-links/'.$link->json('data.id').'/events', $event)->assertCreated();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/partners/referral-links/'.$link->json('data.id').'/events', $event)->assertOk()->assertJsonPath('deduplicated', true);
        $this->assertDatabaseCount('referral_events', 1);
    }
}
