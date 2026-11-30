<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\ProjectTemplate;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSixProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function manager(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'sales-manager')->firstOrFail());

        return $user;
    }

    private function representative(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'sales-representative')->firstOrFail());

        return $user;
    }

    private function wonDeal(Client $client): Deal
    {
        $pipeline = Pipeline::with('stages')->firstOrFail();
        $stage = $pipeline->stages->where('is_won', true)->firstOrFail();

        return Deal::create(['title' => 'Won project opportunity', 'client_id' => $client->id, 'pipeline_id' => $pipeline->id, 'pipeline_stage_id' => $stage->id, 'value' => 2500, 'currency' => 'USD']);
    }

    public function test_manager_can_create_project_from_won_opportunity_and_template_tasks_clone(): void
    {
        $manager = $this->manager();
        $client = Client::create(['identifier' => 'CLI-PROJ01', 'full_name' => 'Project client', 'status' => 'active']);
        $deal = $this->wonDeal($client);
        $template = ProjectTemplate::create(['name' => 'SEO launch', 'slug' => 'seo-launch-test', 'status' => 'active']);
        $template->tasks()->create(['title' => 'Technical audit', 'priority' => 'high', 'estimated_hours' => 8]);

        $response = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects', ['name' => 'Client SEO launch', 'deal_id' => $deal->id, 'template_id' => $template->id, 'currency' => 'USD']);

        $response->assertCreated()->assertJsonPath('data.deal_id', $deal->id)->assertJsonPath('data.client_id', $client->id);
        $project = Project::where('deal_id', $deal->id)->firstOrFail();
        $this->assertDatabaseHas('project_tasks', ['project_id' => $project->id, 'title' => 'Technical audit']);
        $this->assertDatabaseHas('project_members', ['project_id' => $project->id, 'user_id' => $manager->id, 'role' => 'project_manager']);
        $this->assertDatabaseHas('project_activities', ['project_id' => $project->id, 'event_type' => 'project.created']);
    }

    public function test_project_creation_rejects_unwon_and_duplicate_opportunities(): void
    {
        $manager = $this->manager();
        $client = Client::create(['identifier' => 'CLI-PROJ02', 'full_name' => 'Opportunity client', 'status' => 'active']);
        $pipeline = Pipeline::with('stages')->firstOrFail();
        $deal = Deal::create(['title' => 'Open opportunity', 'client_id' => $client->id, 'pipeline_id' => $pipeline->id, 'pipeline_stage_id' => $pipeline->stages->firstOrFail()->id, 'value' => 100, 'currency' => 'USD']);

        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects', ['name' => 'Invalid project', 'deal_id' => $deal->id])->assertStatus(422);
        $won = $this->wonDeal($client);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects', ['name' => 'First project', 'deal_id' => $won->id])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects', ['name' => 'Duplicate project', 'deal_id' => $won->id])->assertStatus(409);
    }

    public function test_project_access_is_scoped_to_membership_for_sales_representatives(): void
    {
        $manager = $this->manager();
        $representative = $this->representative();
        $project = Project::create(['identifier' => 'PRJ-SCOPE01', 'name' => 'Restricted project', 'status' => 'active', 'project_manager_id' => $manager->id, 'owner_id' => $manager->id, 'currency' => 'USD']);
        $this->actingAs($representative, 'sanctum')->getJson('/api/admin/projects/'.$project->id)->assertNotFound();
        $project->members()->create(['user_id' => $representative->id, 'role' => 'member']);
        $this->actingAs($representative, 'sanctum')->getJson('/api/admin/projects/'.$project->id)->assertOk()->assertJsonPath('data.id', $project->id);
    }

    public function test_task_dependencies_reject_cycles_and_completion_waits_for_blockers(): void
    {
        $manager = $this->manager();
        $project = Project::create(['identifier' => 'PRJ-TASK01', 'name' => 'Task project', 'status' => 'active', 'project_manager_id' => $manager->id, 'owner_id' => $manager->id, 'currency' => 'USD']);
        $first = ProjectTask::create(['identifier' => 'TSK-FIRST01', 'project_id' => $project->id, 'title' => 'First task', 'status' => 'to_do']);
        $second = ProjectTask::create(['identifier' => 'TSK-SECOND1', 'project_id' => $project->id, 'title' => 'Second task', 'status' => 'to_do']);

        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects/tasks/'.$second->id.'/dependencies', ['depends_on_task_id' => $first->id])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/projects/tasks/'.$first->id.'/dependencies', ['depends_on_task_id' => $second->id])->assertStatus(422);
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/projects/tasks/'.$second->id, ['status' => 'completed'])->assertStatus(422);
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/projects/tasks/'.$first->id, ['status' => 'completed'])->assertOk();
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/projects/tasks/'.$second->id, ['status' => 'completed'])->assertOk();
    }

    public function test_timer_overlap_and_timesheet_approval_are_persisted(): void
    {
        $manager = $this->manager();
        $project = Project::create(['identifier' => 'PRJ-TIME01', 'name' => 'Time project', 'status' => 'active', 'project_manager_id' => $manager->id, 'owner_id' => $manager->id, 'currency' => 'USD']);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/time-tracking/start', ['project_id' => $project->id])->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/time-tracking/start', ['project_id' => $project->id])->assertStatus(409);
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/time-tracking/stop')->assertCreated();
        $timesheet = $this->actingAs($manager, 'sanctum')->postJson('/api/admin/timesheets', ['project_id' => $project->id, 'period_start' => today()->toDateString(), 'period_end' => today()->toDateString()])->assertCreated()->json('data');
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/timesheets/'.$timesheet['id'].'/submit')->assertOk();
        $this->actingAs($manager, 'sanctum')->postJson('/api/admin/timesheets/'.$timesheet['id'].'/approve')->assertOk();
        $this->assertDatabaseHas('project_timesheets', ['id' => $timesheet['id'], 'status' => 'approved']);
        $this->assertDatabaseHas('project_time_entries', ['project_id' => $project->id, 'approval_status' => 'approved']);
    }

    public function test_project_completion_requires_required_work(): void
    {
        $manager = $this->manager();
        $project = Project::create(['identifier' => 'PRJ-COMP01', 'name' => 'Completion project', 'status' => 'active', 'project_manager_id' => $manager->id, 'owner_id' => $manager->id, 'currency' => 'USD']);
        ProjectTask::create(['identifier' => 'TSK-COMP001', 'project_id' => $project->id, 'title' => 'Required task', 'status' => 'in_progress']);
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/projects/'.$project->id, ['status' => 'completed'])->assertStatus(422);
        $project->tasks()->update(['status' => 'completed']);
        $this->actingAs($manager, 'sanctum')->patchJson('/api/admin/projects/'.$project->id, ['status' => 'completed'])->assertOk();
        $this->assertDatabaseHas('project_status_histories', ['project_id' => $project->id, 'to_status' => 'completed']);
    }
}
