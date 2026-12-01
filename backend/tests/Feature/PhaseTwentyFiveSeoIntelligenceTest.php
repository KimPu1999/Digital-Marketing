<?php
namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentyFiveSeoIntelligenceTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_website_properties_are_created_unverified_and_private_targets_are_rejected(): void
    {
        $admin = $this->admin();
        $project = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/projects', ['name' => 'Organic project', 'domain' => 'example.test'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/properties', ['seo_project_id' => $project['id'], 'name' => 'Primary site', 'url' => 'http://127.0.0.1'])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/properties', ['seo_project_id' => $project['id'], 'name' => 'Primary site', 'url' => 'https://example.test', 'sitemap_urls' => ['https://example.test/sitemap.xml']])->assertCreated()->assertJsonPath('data.ownership_status', 'unverified');
    }

    public function test_provider_connections_and_crawl_execution_do_not_claim_live_access(): void
    {
        $admin = $this->admin();
        $project = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/projects', ['name' => 'Search project', 'domain' => 'example.test'])->json('data');
        $property = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/properties', ['seo_project_id' => $project['id'], 'name' => 'Primary site', 'url' => 'https://example.test'])->json('data');
        $connection = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/connections', ['seo_project_id' => $project['id'], 'provider' => 'google_search_console', 'property_ref' => 'sc-domain:example.test'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/connections/'.$connection['id'].'/verify')->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/crawls', ['seo_website_property_id' => $property['id'], 'max_pages' => 25])->assertStatus(422)->assertJsonPath('data.status', 'configuration_required');
    }

    public function test_content_briefs_require_editorial_review_and_issue_resolution_requires_evidence(): void
    {
        $admin = $this->admin();
        $project = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/projects', ['name' => 'Editorial project', 'domain' => 'example.test'])->json('data');
        $brief = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/content-briefs', ['seo_project_id' => $project['id'], 'title' => 'Helpful guide', 'primary_keyword' => 'helpful guide', 'search_intent' => 'informational'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/seo-intelligence/content-briefs/'.$brief['id'].'/submit')->assertOk()->assertJsonPath('data.status', 'review');
        $audit = \App\Models\SeoAudit::create(['seo_project_id' => $project['id'], 'target_url' => 'https://example.test', 'status' => 'completed', 'data_source' => 'manual']);
        $issue = \App\Models\SeoAuditIssue::create(['seo_audit_id' => $audit->id, 'check_type' => 'title', 'title' => 'Missing title', 'status' => 'open']);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/seo-intelligence/issues/'.$issue->id, ['status' => 'resolved'])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/seo-intelligence/issues/'.$issue->id, ['status' => 'resolved', 'resolution_notes' => 'Verified after editorial change'])->assertOk()->assertJsonPath('data.status', 'resolved');
    }
}
