<?php
namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwentySevenWebsiteBuilderTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(RolePermissionSeeder::class); }
    private function admin(): User { $user = User::factory()->create(); $user->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()); return $user; }

    public function test_website_and_schema_validated_page_drafts_use_existing_revision_system(): void
    {
        $admin = $this->admin();
        $website = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites', ['name' => 'Launch site', 'website_type' => 'lead_generation'])->assertCreated()->json('data');
        $page = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$website['id'].'/pages', ['title' => 'Home', 'slug' => 'home', 'is_homepage' => true, 'sections' => [['type' => 'hero', 'configuration' => ['title' => 'Welcome']]]])->assertCreated()->json('data');
        $this->assertDatabaseHas('page_revisions', ['page_id' => $page['id'], 'status' => 'draft']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$website['id'].'/pages/'.$page['id'].'/submit')->assertOk()->assertJsonPath('data.approval_status', 'pending');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$website['id'].'/pages/'.$page['id'].'/publish')->assertStatus(422)->assertJsonPath('status', 'approval_required');
    }

    public function test_unknown_components_and_executable_markup_are_rejected(): void
    {
        $admin = $this->admin(); $website = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites', ['name' => 'Safe site', 'website_type' => 'business'])->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$website['id'].'/pages', ['title' => 'Unsafe', 'slug' => 'unsafe', 'sections' => [['type' => 'script', 'configuration' => []]]])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$website['id'].'/pages', ['title' => 'Unsafe', 'slug' => 'unsafe', 'sections' => [['type' => 'text', 'configuration' => ['body' => '<script>alert(1)</script>']]]])->assertStatus(422);
    }

    public function test_forms_and_experiments_cannot_cross_website_boundaries(): void
    {
        $admin = $this->admin();
        $first = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites', ['name' => 'First', 'website_type' => 'business'])->json('data');
        $second = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites', ['name' => 'Second', 'website_type' => 'business'])->json('data');
        $page = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$second['id'].'/pages', ['title' => 'Other', 'slug' => 'other', 'sections' => [['type' => 'text', 'configuration' => ['body' => 'Other']]]])->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$first['id'].'/experiments', ['page_id' => $page['id'], 'name' => 'Cross-site', 'variants' => [['name' => 'A'], ['name' => 'B']]])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/websites/'.$first['id'].'/forms', ['name' => 'Lead form', 'schema' => [['type' => 'email', 'required' => true]]])->assertCreated();
    }
}
