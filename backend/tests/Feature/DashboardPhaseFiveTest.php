<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\Role;
use App\Models\TimeEntry;
use App\Models\Timesheet;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function employee(string $name): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->roles()->attach(Role::where('slug', 'sales-representative')->firstOrFail());
        return $user;
    }

    public function test_employee_dashboard_is_scoped_to_assigned_work_and_reports_actual_hours(): void
    {
        $employee = $this->employee('Delivery employee');
        $other = $this->employee('Other employee');
        $project = Project::create(['identifier' => 'PRJ-PHASE05', 'name' => 'Employee project', 'status' => 'active', 'owner_id' => $other->id, 'project_manager_id' => $other->id]);
        $otherProject = Project::create(['identifier' => 'PRJ-PHASE05-OTHER', 'name' => 'Other project', 'status' => 'active', 'owner_id' => $other->id, 'project_manager_id' => $other->id]);
        $task = ProjectTask::create(['identifier' => 'TSK-PHASE05', 'project_id' => $project->id, 'title' => 'Assigned delivery task', 'status' => 'in_progress', 'due_date' => today()]);
        ProjectTask::create(['identifier' => 'TSK-PHASE05-OTHER', 'project_id' => $otherProject->id, 'title' => 'Private task', 'status' => 'in_progress']);
        DB::table('task_assignees')->insert(['task_id' => $task->id, 'user_id' => $employee->id, 'role' => 'assignee', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('project_members')->insert(['project_id' => $project->id, 'user_id' => $employee->id, 'role' => 'member', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        TimeEntry::create(['project_id' => $project->id, 'task_id' => $task->id, 'user_id' => $employee->id, 'started_at' => now()->subHour(), 'ended_at' => now(), 'duration_minutes' => 60, 'is_billable' => true, 'approval_status' => 'approved']);
        Timesheet::create(['project_id' => $project->id, 'user_id' => $employee->id, 'period_start' => today(), 'period_end' => today(), 'status' => 'submitted', 'submitted_at' => now()]);

        $this->actingAs($employee, 'sanctum')->getJson('/api/admin/employee/overview')->assertOk()
            ->assertJsonPath('data.counts.assigned_tasks', 1)
            ->assertJsonPath('data.counts.due_today', 1)
            ->assertJsonPath('data.hours.recorded', 1)
            ->assertJsonPath('data.hours.approved', 1)
            ->assertJsonPath('data.hours.billable', 1)
            ->assertJsonPath('data.counts.pending_timesheets', 1)
            ->assertJsonPath('data.tasks.0.title', 'Assigned delivery task')
            ->assertJsonMissing(['title' => 'Private task']);
    }
}
