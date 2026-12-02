<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActiveTimer;
use App\Models\Client;
use App\Models\Deal;
use App\Models\FinanceCurrency;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectApproval;
use App\Models\ProjectBudget;
use App\Models\ProjectBudgetRevision;
use App\Models\ProjectCategory;
use App\Models\ProjectDeliverable;
use App\Models\ProjectDocument;
use App\Models\ProjectExpense;
use App\Models\ProjectIssue;
use App\Models\ProjectMember;
use App\Models\ProjectMilestone;
use App\Models\ProjectStatusHistory;
use App\Models\ProjectTask;
use App\Models\ProjectTemplate;
use App\Models\Service;
use App\Models\TaskDependency;
use App\Models\TaskStatusHistory;
use App\Models\TimeEntry;
use App\Models\Timesheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProjectController extends Controller
{
    private const PROJECT_STATUSES = ['draft', 'planning', 'active', 'in_review', 'on_hold', 'completed', 'cancelled', 'archived'];

    private const TASK_STATUSES = ['backlog', 'to_do', 'in_progress', 'in_review', 'blocked', 'completed', 'cancelled'];

    public function dashboard(Request $request)
    {
        $projects = $this->filteredProjects($request);
        $projectIds = (clone $projects)->pluck('id');
        $tasks = ProjectTask::whereIn('project_id', $projectIds)->whereNull('archived_at');
        $approvedMinutes = TimeEntry::whereIn('project_id', $projectIds)->where('approval_status', 'approved')->sum('duration_minutes');
        $budgets = ProjectBudget::whereIn('project_id', $projectIds)->get()->groupBy('currency')->map(function ($rows, $currency): array {
            $budget = (float) $rows->sum('revised_budget');
            $actual = (float) $rows->sum('approved_actual_labor_cost') + (float) $rows->sum('approved_actual_expense_cost');

            return ['currency' => $currency, 'budget' => $budget, 'actual_cost' => $actual, 'remaining' => round($budget - $actual, 2), 'utilization' => $budget > 0 ? round($actual / $budget * 100, 2) : 0];
        })->values();

        return response()->json(['data' => [
            'filters' => $request->only(['from', 'to', 'client_id', 'project_manager_id', 'service_id', 'status', 'currency']),
            'counts' => [
                'projects' => (clone $projects)->count(),
                'active_projects' => (clone $projects)->where('status', 'active')->count(),
                'planned_projects' => (clone $projects)->whereIn('status', ['draft', 'planning'])->count(),
                'completed_projects' => (clone $projects)->where('status', 'completed')->count(),
                'on_hold_projects' => (clone $projects)->where('status', 'on_hold')->count(),
                'overdue_projects' => (clone $projects)->whereNotIn('status', ['completed', 'cancelled', 'archived'])->whereDate('expected_end_date', '<', today())->count(),
                'cancelled_projects' => (clone $projects)->where('status', 'cancelled')->count(),
                'tasks' => (clone $tasks)->count(),
                'pending_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'completed_tasks' => (clone $tasks)->where('status', 'completed')->count(),
                'overdue_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', '<', today())->count(),
                'team_members' => ProjectMember::whereIn('project_id', $projectIds)->where('status', 'active')->distinct()->count('user_id'),
                'approved_tracked_hours' => round($approvedMinutes / 60, 2),
                'upcoming_milestones' => ProjectMilestone::whereIn('project_id', $projectIds)->whereIn('status', ['planned', 'in_progress'])->whereBetween('target_date', [today(), today()->addDays(30)])->count(),
                'pending_approvals' => ProjectApproval::whereIn('project_id', $projectIds)->where('status', 'pending')->count(),
            ],
            'budgets' => $budgets,
            'project_status' => (clone $projects)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
            'task_status' => (clone $tasks)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
        ]]);
    }

    public function index(Request $request)
    {
        $query = $this->filteredProjects($request);
        $allowedSorts = ['created_at', 'name', 'status', 'expected_end_date', 'priority'];
        $sort = in_array($request->string('sort')->toString(), $allowedSorts, true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn (Builder $builder) => $builder->where('name', 'like', $term)->orWhere('identifier', 'like', $term));
        }

        return response()->json(['data' => $query->with(['client', 'company', 'manager', 'category'])->withCount(['tasks', 'members', 'milestones'])->orderBy($sort, $direction)->paginate(min(max($request->integer('per_page', 20), 1), 100))]);
    }

    public function categories()
    {
        return response()->json(['data' => ProjectCategory::where('is_active', true)->orderBy('name')->get()]);
    }

    public function templates()
    {
        return response()->json(['data' => ProjectTemplate::with('tasks')->where('status', 'active')->orderBy('name')->get()]);
    }

    public function formOptions(Request $request)
    {
        $this->permission($request, 'projects.manage');

        return response()->json(['data' => [
            'clients' => Client::query()->select(['id', 'full_name', 'company_id'])->orderBy('full_name')->limit(500)->get(),
            'services' => Service::query()->where('status', 'published')->select(['id', 'title', 'service_category_id'])->orderBy('title')->limit(500)->get(),
            'managers' => User::query()->where('status', 'active')->select(['id', 'name', 'email'])->orderBy('name')->get(),
            'team_members' => User::query()->where('status', 'active')->select(['id', 'name', 'email'])->orderBy('name')->get(),
            'categories' => ProjectCategory::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'currencies' => FinanceCurrency::query()->where('is_active', true)->select(['code', 'name', 'symbol'])->orderBy('code')->get(),
        ]]);
    }

    public function storeTemplate(Request $request)
    {
        $this->permission($request, 'projects.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string'], 'objectives' => ['nullable', 'array'], 'deliverables' => ['nullable', 'array'], 'tasks' => ['nullable', 'array'], 'tasks.*.title' => ['required_with:tasks', 'string', 'max:255'], 'tasks.*.priority' => ['nullable', 'in:low,medium,high,urgent'], 'tasks.*.estimated_hours' => ['nullable', 'numeric', 'min:0']]);

        return DB::transaction(function () use ($request, $data) {
            $template = ProjectTemplate::create(['name' => $data['name'], 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)), 'description' => $data['description'] ?? null, 'objectives' => $data['objectives'] ?? [], 'deliverables' => $data['deliverables'] ?? [], 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            foreach ($data['tasks'] ?? [] as $task) {
                $template->tasks()->create($task);
            }

            return response()->json(['data' => $template->load('tasks')], 201);
        });
    }

    public function store(Request $request)
    {
        $this->permission($request, 'projects.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'company_id' => ['nullable', 'integer', 'exists:companies,id'], 'deal_id' => ['nullable', 'integer', 'exists:deals,id'], 'project_category_id' => ['nullable', 'integer', 'exists:project_categories,id'], 'project_manager_id' => ['nullable', 'integer', 'exists:users,id'], 'priority' => ['nullable', 'in:low,medium,high,urgent'], 'status' => ['nullable', 'in:draft,planning,active,on_hold'], 'start_date' => ['nullable', 'date'], 'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'estimated_hours' => ['nullable', 'numeric', 'min:0'], 'approved_budget' => ['nullable', 'numeric', 'min:0'], 'currency' => ['nullable', 'string', 'size:3'], 'progress_method' => ['nullable', 'in:task_completion,milestone_completion,manual'], 'service_ids' => ['nullable', 'array'], 'service_ids.*' => ['integer', 'exists:services,id'], 'member_ids' => ['nullable', 'array'], 'member_ids.*' => ['integer', 'exists:users,id'], 'milestones' => ['nullable', 'array'], 'milestones.*.name' => ['required_with:milestones', 'string', 'max:255'], 'milestones.*.target_date' => ['nullable', 'date'], 'objectives' => ['nullable', 'array'], 'scope' => ['nullable', 'array'], 'deliverables' => ['nullable', 'array'], 'internal_notes' => ['nullable', 'string'], 'customer_summary' => ['nullable', 'string'], 'tags' => ['nullable', 'array'], 'template_id' => ['nullable', 'integer', 'exists:project_templates,id']]);

        return DB::transaction(function () use ($request, $data) {
            $deal = ! empty($data['deal_id']) ? Deal::with('stage')->findOrFail($data['deal_id']) : null;
            if ($deal && ! $deal->stage?->is_won) {
                abort(422, 'Projects can only be created from won opportunities.');
            }
            if ($deal && Project::where('deal_id', $deal->id)->exists()) {
                abort(409, 'A project already exists for this opportunity.');
            }
            if ($deal && empty($data['client_id'])) {
                $data['client_id'] = $deal->client_id;
            }
            if ($deal && empty($data['company_id'])) {
                $data['company_id'] = $deal->company_id;
            }
            $template = ! empty($data['template_id']) ? ProjectTemplate::with('tasks')->findOrFail($data['template_id']) : null;
            unset($data['template_id']);
            $memberIds = array_values(array_unique(array_map('intval', $data['member_ids'] ?? [])));
            $milestones = $data['milestones'] ?? [];
            unset($data['member_ids'], $data['milestones']);
            $manager = $data['project_manager_id'] ?? $request->user()->id;
            $project = Project::create($data + ['client_visible' => false, 'identifier' => 'PRJ-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'project_manager_id' => $manager, 'owner_id' => $request->user()->id, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'currency' => strtoupper($data['currency'] ?? 'USD')]);
            $project->members()->create(['user_id' => $manager, 'role' => 'project_manager']);
            foreach ($memberIds as $memberId) {
                if ($memberId !== (int) $manager) {
                    $project->members()->firstOrCreate(['user_id' => $memberId], ['role' => 'member']);
                }
            }
            foreach ($milestones as $index => $milestone) {
                $project->milestones()->create(['name' => $milestone['name'], 'target_date' => $milestone['target_date'] ?? null, 'sort_order' => $index, 'status' => 'planned']);
            }
            foreach ($template?->tasks ?? [] as $templateTask) {
                $project->tasks()->create(['identifier' => 'TSK-'.Str::upper(Str::random(9)), 'title' => $templateTask->title, 'description' => $templateTask->description, 'priority' => $templateTask->priority, 'estimated_hours' => $templateTask->estimated_hours, 'status' => 'backlog', 'created_by' => $request->user()->id]);
            }
            $this->activity($project, $request, 'project.created', 'Project created', ['deal_id' => $deal?->id, 'template_id' => $template?->id]);

            return response()->json(['data' => $project->load(['client', 'company', 'deal', 'manager', 'members', 'tasks'])], 201);
        });
    }

    public function show(Request $request, int $id)
    {
        return response()->json(['data' => $this->findProject($request, $id)->load(['client', 'company', 'deal', 'category', 'manager', 'members.user', 'milestones', 'budget'])->loadCount(['tasks', 'deliverables', 'approvals'])]);
    }

    public function update(Request $request, int $id)
    {
        $this->permission($request, 'projects.manage');
        $project = $this->findProject($request, $id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'project_manager_id' => ['nullable', 'integer', 'exists:users,id'], 'priority' => ['sometimes', 'in:low,medium,high,urgent'], 'status' => ['sometimes', 'in:'.implode(',', self::PROJECT_STATUSES)], 'start_date' => ['nullable', 'date'], 'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'estimated_hours' => ['nullable', 'numeric', 'min:0'], 'approved_budget' => ['nullable', 'numeric', 'min:0'], 'currency' => ['sometimes', 'string', 'size:3'], 'progress_method' => ['sometimes', 'in:task_completion,milestone_completion,manual'], 'service_ids' => ['nullable', 'array'], 'objectives' => ['nullable', 'array'], 'scope' => ['nullable', 'array'], 'deliverables' => ['nullable', 'array'], 'internal_notes' => ['nullable', 'string'], 'customer_summary' => ['nullable', 'string'], 'tags' => ['nullable', 'array'], 'reason' => ['nullable', 'string', 'max:2000'], 'force_exception_reason' => ['nullable', 'string', 'max:2000']]);
        $from = $project->status;
        $to = $data['status'] ?? $from;
        if ($to === 'completed' && $from !== 'completed') {
            $blocked = $project->tasks()->whereNotIn('status', ['completed', 'cancelled'])->exists() || $project->deliverables()->where('required', true)->whereNotIn('status', ['approved'])->exists() || $project->approvals()->where('status', 'pending')->exists() || $project->issues()->where('status', 'open')->whereIn('severity', ['critical', 'high'])->exists();
            if ($blocked && empty($data['force_exception_reason'])) {
                abort(422, 'Required work must be resolved before project completion.');
            }
            if ($blocked && ! $request->user()->hasPermission('projects.complete')) {
                abort(403, 'An authorized completion exception is required.');
            }
            $data['actual_completion_date'] = today();
        }
        $reason = $data['reason'] ?? null;
        unset($data['reason'], $data['force_exception_reason']);
        $project->update($data + ['updated_by' => $request->user()->id, 'version' => $project->version + 1, 'archived_at' => $to === 'archived' ? now() : $project->archived_at]);
        if ($from !== $to) {
            ProjectStatusHistory::create(['project_id' => $project->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $request->user()->id, 'reason' => $reason]);
            $this->activity($project, $request, 'project.status_changed', 'Project status changed', ['from' => $from, 'to' => $to]);
        }

        return response()->json(['data' => $project->fresh()]);
    }

    public function setClientVisibility(Request $request, int $id)
    {
        $this->permission($request, 'projects.manage');
        $project = $this->findProject($request, $id);
        $data = $request->validate(['visible' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:2000']]);
        $project->update(['client_visible' => $data['visible'], 'client_visible_at' => $data['visible'] ? now() : null, 'client_visible_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'version' => $project->version + 1]);
        $this->activity($project, $request, $data['visible'] ? 'project.client_published' : 'project.client_visibility_revoked', $data['visible'] ? 'Project published to Client Portal' : 'Project visibility revoked', ['reason' => $data['reason']]);

        return response()->json(['data' => $project->fresh(), 'message' => $data['visible'] ? 'Project published to the Client Portal.' : 'Project visibility revoked.']);
    }

    public function archive(Request $request, int $id)
    {
        $this->permission($request, 'projects.archive');
        $project = $this->findProject($request, $id);
        $project->update(['status' => 'archived', 'archived_at' => now(), 'updated_by' => $request->user()->id]);
        $this->activity($project, $request, 'project.archived', 'Project archived');

        return response()->json(['data' => $project->fresh()]);
    }

    public function restore(Request $request, int $id)
    {
        $this->permission($request, 'projects.archive');
        $project = Project::withTrashed()->findOrFail($id);
        abort_unless($this->canAccess($request->user(), $project), 404);
        $project->restore();
        $project->update(['status' => 'planning', 'archived_at' => null, 'updated_by' => $request->user()->id]);

        return response()->json(['data' => $project->fresh()]);
    }

    public function tasks(Request $request, int $projectId)
    {
        $project = $this->findProject($request, $projectId);
        $query = $project->tasks()->with(['assignees.user', 'milestone'])->whereNull('archived_at');
        $query->when($request->filled('status'), fn (Builder $builder) => $builder->where('status', $request->string('status')));
        $query->when($request->filled('search'), fn (Builder $builder) => $builder->where('title', 'like', '%'.$request->string('search').'%'));

        return response()->json(['data' => $query->orderBy('sort_order')->orderBy('due_date')->paginate(min(max($request->integer('per_page', 50), 1), 100))]);
    }

    public function storeTask(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.tasks');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'parent_task_id' => ['nullable', 'integer', 'exists:project_tasks,id'], 'milestone_id' => ['nullable', 'integer', 'exists:project_milestones,id'], 'status' => ['nullable', 'in:'.implode(',', self::TASK_STATUSES)], 'priority' => ['nullable', 'in:low,medium,high,urgent'], 'category' => ['nullable', 'string', 'max:80'], 'start_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'estimated_hours' => ['nullable', 'numeric', 'min:0'], 'customer_visible' => ['nullable', 'boolean'], 'labels' => ['nullable', 'array'], 'assignee_ids' => ['nullable', 'array'], 'assignee_ids.*' => ['integer', 'exists:users,id']]);
        if (! empty($data['parent_task_id'])) {
            abort_unless(ProjectTask::whereKey($data['parent_task_id'])->where('project_id', $project->id)->exists(), 422, 'The parent task must belong to this project.');
        }
        $assignees = $data['assignee_ids'] ?? [];
        unset($data['assignee_ids']);
        $task = $project->tasks()->create($data + ['identifier' => 'TSK-'.Str::upper(Str::random(9)), 'created_by' => $request->user()->id]);
        foreach ($assignees as $userId) {
            $task->assignees()->create(['user_id' => $userId]);
        }

        return response()->json(['data' => $task->load('assignees.user')], 201);
    }

    public function updateTask(Request $request, int $taskId)
    {
        $this->permission($request, 'projects.tasks');
        $task = ProjectTask::findOrFail($taskId);
        $project = $this->findProject($request, $task->project_id);
        $data = $request->validate(['title' => ['sometimes', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'status' => ['sometimes', 'in:'.implode(',', self::TASK_STATUSES)], 'priority' => ['sometimes', 'in:low,medium,high,urgent'], 'start_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'estimated_hours' => ['nullable', 'numeric', 'min:0'], 'completion_percentage' => ['nullable', 'integer', 'min:0', 'max:100'], 'customer_visible' => ['nullable', 'boolean'], 'labels' => ['nullable', 'array'], 'reason' => ['nullable', 'string'], 'version' => ['nullable', 'integer']]);
        abort_if(isset($data['version']) && (int) $data['version'] !== $task->version, 409, 'This task changed while you were editing it. Reload before saving.');
        $from = $task->status;
        $to = $data['status'] ?? $from;
        if ($to === 'blocked' && blank($data['reason'] ?? null)) {
            abort(422, 'A reason is required when blocking a task.');
        }
        if ($to === 'completed' && $task->dependencies()->whereHas('dependsOn', fn (Builder $builder) => $builder->whereNotIn('status', ['completed', 'cancelled']))->exists()) {
            abort(422, 'Complete the blocking tasks before completing this task.');
        }
        $reason = $data['reason'] ?? null;
        unset($data['reason'], $data['version']);
        $data['completion_percentage'] = $to === 'completed' ? 100 : ($data['completion_percentage'] ?? $task->completion_percentage);
        $data['completed_at'] = $to === 'completed' ? now() : ($from === 'completed' ? null : $task->completed_at);
        $task->update($data + ['version' => $task->version + 1]);
        if ($from !== $to) {
            TaskStatusHistory::create(['task_id' => $task->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $request->user()->id, 'reason' => $reason]);
            $this->activity($project, $request, 'task.status_changed', 'Task status changed', ['task_id' => $task->id, 'from' => $from, 'to' => $to]);
        }

        return response()->json(['data' => $task->fresh()->load('assignees.user')]);
    }

    public function assignTask(Request $request, int $taskId)
    {
        $this->permission($request, 'projects.tasks.assign');
        $task = ProjectTask::findOrFail($taskId);
        $project = $this->findProject($request, $task->project_id);
        $data = $request->validate(['assignee_ids' => ['required', 'array'], 'assignee_ids.*' => ['integer', 'exists:users,id']]);
        $task->assignees()->delete();
        foreach (array_unique($data['assignee_ids']) as $userId) {
            $task->assignees()->create(['user_id' => $userId]);
        }

        return response()->json(['data' => $task->fresh()->load('assignees.user')]);
    }

    public function storeDependency(Request $request, int $taskId)
    {
        $this->permission($request, 'projects.tasks');
        $task = ProjectTask::findOrFail($taskId);
        $project = $this->findProject($request, $task->project_id);
        $data = $request->validate(['depends_on_task_id' => ['required', 'integer', 'exists:project_tasks,id'], 'dependency_type' => ['nullable', 'in:finish_to_start,start_to_start,finish_to_finish,start_to_finish']]);
        $dependency = ProjectTask::findOrFail($data['depends_on_task_id']);
        abort_if($dependency->id === $task->id || $dependency->project_id !== $project->id, 422, 'The dependency must be another task in this project.');
        abort_if($this->dependencyWouldCycle($task->id, $dependency->id), 422, 'Circular task dependencies are not allowed.');

        return response()->json(['data' => TaskDependency::firstOrCreate(['task_id' => $task->id, 'depends_on_task_id' => $dependency->id], ['dependency_type' => $data['dependency_type'] ?? 'finish_to_start'])], 201);
    }

    public function destroyDependency(Request $request, int $dependencyId)
    {
        $this->permission($request, 'projects.tasks');
        $dependency = TaskDependency::with('task')->findOrFail($dependencyId);
        $this->findProject($request, $dependency->task->project_id);
        $dependency->delete();

        return response()->noContent();
    }

    public function milestones(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->milestones()->with(['owner', 'tasks'])->orderBy('sort_order')->get()]);
    }

    public function storeMilestone(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.milestones');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'target_date' => ['nullable', 'date'], 'owner_id' => ['nullable', 'integer', 'exists:users,id'], 'requires_approval' => ['nullable', 'boolean']]);

        return response()->json(['data' => $project->milestones()->create($data + ['sort_order' => $project->milestones()->max('sort_order') + 1])], 201);
    }

    public function updateMilestone(Request $request, int $milestoneId)
    {
        $this->permission($request, 'projects.milestones');
        $milestone = ProjectMilestone::findOrFail($milestoneId);
        $this->findProject($request, $milestone->project_id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'target_date' => ['nullable', 'date'], 'owner_id' => ['nullable', 'integer', 'exists:users,id'], 'status' => ['sometimes', 'in:planned,in_progress,completed,overdue'], 'requires_approval' => ['nullable', 'boolean']]);
        $milestone->update($data + (($data['status'] ?? null) === 'completed' ? ['completed_at' => today()] : []));

        return response()->json(['data' => $milestone->fresh()]);
    }

    public function members(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->members()->with('user')->where('status', 'active')->get()]);
    }

    public function storeMember(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.team');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'role' => ['required', 'string', 'max:80'], 'responsibilities' => ['nullable', 'string'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at']]);

        return response()->json(['data' => ProjectMember::updateOrCreate(['project_id' => $project->id, 'user_id' => $data['user_id']], $data + ['status' => 'active'])->load('user')], 201);
    }

    public function removeMember(Request $request, int $memberId)
    {
        $this->permission($request, 'projects.team');
        $member = ProjectMember::findOrFail($memberId);
        $this->findProject($request, $member->project_id);
        $member->update(['status' => 'removed', 'ends_at' => today()]);

        return response()->json(['data' => $member]);
    }

    public function storeTimeEntry(Request $request)
    {
        $this->permission($request, 'projects.time');
        $data = $request->validate(['project_id' => ['required', 'integer', 'exists:projects,id'], 'task_id' => ['nullable', 'integer', 'exists:project_tasks,id'], 'started_at' => ['required', 'date'], 'ended_at' => ['required', 'date', 'after:started_at'], 'work_description' => ['nullable', 'string'], 'is_billable' => ['nullable', 'boolean']]);
        $project = $this->findProject($request, $data['project_id']);
        if (! empty($data['task_id'])) {
            abort_unless($project->tasks()->whereKey($data['task_id'])->exists(), 422, 'The selected task does not belong to this project.');
        }
        $data['duration_minutes'] = Carbon::parse($data['started_at'])->diffInMinutes(Carbon::parse($data['ended_at']));

        return response()->json(['data' => TimeEntry::create($data + ['user_id' => $request->user()->id, 'approval_status' => 'draft'])->load('task')], 201);
    }

    public function startTimer(Request $request)
    {
        $this->permission($request, 'projects.time');
        $data = $request->validate(['project_id' => ['required', 'integer', 'exists:projects,id'], 'task_id' => ['nullable', 'integer', 'exists:project_tasks,id']]);
        abort_if(ActiveTimer::where('user_id', $request->user()->id)->exists(), 409, 'Stop the active timer before starting another.');
        $project = $this->findProject($request, $data['project_id']);
        if (! empty($data['task_id'])) {
            abort_unless($project->tasks()->whereKey($data['task_id'])->exists(), 422, 'The selected task does not belong to this project.');
        }

        return response()->json(['data' => ActiveTimer::create($data + ['user_id' => $request->user()->id, 'started_at' => now(), 'status' => 'running'])], 201);
    }

    public function stopTimer(Request $request)
    {
        $this->permission($request, 'projects.time');
        $timer = ActiveTimer::where('user_id', $request->user()->id)->firstOrFail();
        $this->findProject($request, $timer->project_id);
        $entry = TimeEntry::create(['project_id' => $timer->project_id, 'task_id' => $timer->task_id, 'user_id' => $timer->user_id, 'started_at' => $timer->started_at, 'ended_at' => now(), 'duration_minutes' => max(0, $timer->started_at->diffInMinutes(now()) - $timer->paused_minutes), 'work_description' => $request->input('work_description'), 'is_billable' => true, 'approval_status' => 'draft']);
        $timer->delete();

        return response()->json(['data' => $entry], 201);
    }

    public function timesheets(Request $request)
    {
        $query = Timesheet::with(['project', 'user']);
        if (! $request->user()->hasPermission('projects.timesheets.approve')) {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json(['data' => $query->latest()->paginate(min(max($request->integer('per_page', 30), 1), 100))]);
    }

    public function storeTimesheet(Request $request)
    {
        $this->permission($request, 'projects.time');
        $data = $request->validate(['project_id' => ['required', 'integer', 'exists:projects,id'], 'period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start']]);
        $project = $this->findProject($request, $data['project_id']);

        return response()->json(['data' => Timesheet::firstOrCreate(['project_id' => $project->id, 'user_id' => $request->user()->id, 'period_start' => $data['period_start'], 'period_end' => $data['period_end']], ['status' => 'draft'])], 201);
    }

    public function submitTimesheet(Request $request, int $timesheetId)
    {
        $timesheet = Timesheet::findOrFail($timesheetId);
        $this->findProject($request, $timesheet->project_id);
        abort_unless($timesheet->user_id === $request->user()->id || $request->user()->hasPermission('projects.timesheets.approve'), 403);
        abort_unless($timesheet->status === 'draft', 422, 'Only draft timesheets can be submitted.');
        $timesheet->update(['status' => 'submitted', 'submitted_at' => now()]);

        return response()->json(['data' => $timesheet]);
    }

    public function approveTimesheet(Request $request, int $timesheetId)
    {
        $this->permission($request, 'projects.timesheets.approve');
        $timesheet = Timesheet::findOrFail($timesheetId);
        $project = $this->findProject($request, $timesheet->project_id);
        abort_unless($timesheet->status === 'submitted', 422, 'Only submitted timesheets can be approved.');
        $timesheet->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        TimeEntry::where('project_id', $project->id)->where('user_id', $timesheet->user_id)->whereBetween('started_at', [$timesheet->period_start, Carbon::parse($timesheet->period_end)->endOfDay()])->where('approval_status', 'draft')->update(['approval_status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

        return response()->json(['data' => $timesheet]);
    }

    public function budget(Request $request, int $projectId)
    {
        $project = $this->findProject($request, $projectId);

        return response()->json(['data' => $project->budget()->firstOrCreate(['project_id' => $project->id], ['original_budget' => $project->approved_budget ?? 0, 'revised_budget' => $project->approved_budget ?? 0, 'currency' => $project->currency])]);
    }

    public function updateBudget(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.budget');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['revised_budget' => ['required', 'numeric', 'min:0'], 'estimated_labor_cost' => ['nullable', 'numeric', 'min:0'], 'estimated_expense_cost' => ['nullable', 'numeric', 'min:0'], 'warning_threshold' => ['nullable', 'integer', 'min:1', 'max:100'], 'critical_threshold' => ['nullable', 'integer', 'min:1', 'max:100'], 'reason' => ['required', 'string', 'max:2000']]);
        $budget = $project->budget()->firstOrCreate(['project_id' => $project->id], ['original_budget' => $data['revised_budget'], 'revised_budget' => $data['revised_budget'], 'currency' => $project->currency]);
        $previous = $budget->revised_budget;
        $budget->update(collect($data)->except('reason')->all());
        ProjectBudgetRevision::create(['project_id' => $project->id, 'previous_budget' => $previous, 'new_budget' => $data['revised_budget'], 'reason' => $data['reason'], 'changed_by' => $request->user()->id]);

        return response()->json(['data' => $budget->fresh()]);
    }

    public function storeExpense(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.expenses');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['category' => ['required', 'string', 'max:100'], 'description' => ['required', 'string', 'max:5000'], 'amount' => ['required', 'numeric', 'min:0'], 'currency' => ['required', 'string', 'size:3']]);
        abort_unless(strtoupper($data['currency']) === strtoupper($project->currency), 422, 'Expense currency must match the project currency.');

        return response()->json(['data' => $project->expenses()->create($data + ['currency' => strtoupper($data['currency']), 'submitted_by' => $request->user()->id])], 201);
    }

    public function approveExpense(Request $request, int $expenseId)
    {
        $this->permission($request, 'projects.expenses.approve');
        $expense = ProjectExpense::findOrFail($expenseId);
        $project = $this->findProject($request, $expense->project_id);
        abort_unless($expense->status === 'submitted', 422, 'Only submitted expenses can be approved.');
        $expense->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        $project->budget()->firstOrCreate(['project_id' => $project->id], ['original_budget' => 0, 'revised_budget' => 0, 'currency' => $project->currency])->increment('approved_actual_expense_cost', $expense->amount);

        return response()->json(['data' => $expense]);
    }

    public function documents(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->documents()->latest()->get()->makeHidden(['path'])]);
    }

    public function uploadDocument(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.documents');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt'], 'visibility' => ['nullable', 'in:internal,customer']]);
        $file = $data['file'];
        $path = $file->store('projects/'.$project->id, 'local');

        return response()->json(['data' => $project->documents()->create(['uploaded_by' => $request->user()->id, 'name' => $file->getClientOriginalName(), 'disk' => 'local', 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'visibility' => $data['visibility'] ?? 'internal'])->makeHidden(['path'])], 201);
    }

    public function downloadDocument(Request $request, int $documentId)
    {
        $document = ProjectDocument::findOrFail($documentId);
        $this->findProject($request, $document->project_id);
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->download($document->path, $document->name, ['Content-Type' => $document->mime_type]);
    }

    public function storeDeliverable(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.deliverables');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'milestone_id' => ['nullable', 'integer', 'exists:project_milestones,id'], 'due_date' => ['nullable', 'date'], 'required' => ['nullable', 'boolean'], 'customer_visible' => ['nullable', 'boolean'], 'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt']]);
        if (! empty($data['milestone_id'])) {
            abort_unless($project->milestones()->whereKey($data['milestone_id'])->exists(), 422, 'The selected milestone does not belong to this project.');
        }
        $file = $data['file'] ?? null;
        unset($data['file']);
        $deliverable = $project->deliverables()->create($data + ['status' => $file ? 'submitted' : 'planned', 'submitted_by' => $file ? $request->user()->id : null]);
        if ($file) {
            $path = $file->store('projects/'.$project->id.'/deliverables', 'local');
            $deliverable->versions()->create(['version' => 1, 'submitted_by' => $request->user()->id, 'disk' => 'local', 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'status' => 'submitted']);
        }

        return response()->json(['data' => $deliverable->load('versions')], 201);
    }

    public function deliverables(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->deliverables()->with('versions')->latest()->get()]);
    }

    public function updateDeliverable(Request $request, int $deliverableId)
    {
        $this->permission($request, 'projects.deliverables');
        $deliverable = ProjectDeliverable::findOrFail($deliverableId);
        $this->findProject($request, $deliverable->project_id);
        $data = $request->validate(['status' => ['sometimes', 'in:planned,submitted,changes_requested,approved,rejected'], 'description' => ['nullable', 'string'], 'due_date' => ['nullable', 'date'], 'review_notes' => ['nullable', 'string']]);
        if (in_array($data['status'] ?? null, ['approved', 'changes_requested'], true)) {
            $this->permission($request, 'projects.deliverables.review');
        }
        $deliverable->update($data + (($data['status'] ?? null) === 'approved' ? ['approved_by' => $request->user()->id] : []));

        return response()->json(['data' => $deliverable->fresh()->load('versions')]);
    }

    public function approvals(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->approvals()->latest()->paginate(min(max($request->integer('per_page', 30), 1), 100))]);
    }

    public function storeApproval(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.approvals');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['approvable_type' => ['required', 'string', 'max:120'], 'approvable_id' => ['required', 'integer'], 'approval_type' => ['required', 'string', 'max:80'], 'reviewer_id' => ['nullable', 'integer', 'exists:users,id'], 'resource_version' => ['nullable', 'integer']]);

        return response()->json(['data' => $project->approvals()->create($data + ['requested_by' => $request->user()->id, 'requested_at' => now(), 'status' => 'pending'])], 201);
    }

    public function decideApproval(Request $request, int $approvalId)
    {
        $this->permission($request, 'projects.approvals');
        $approval = ProjectApproval::findOrFail($approvalId);
        $this->findProject($request, $approval->project_id);
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,changes_requested,cancelled'], 'decision_notes' => ['nullable', 'string', 'max:5000']]);
        $approval->update($data + ['reviewer_id' => $approval->reviewer_id ?? $request->user()->id, 'decided_at' => now()]);

        return response()->json(['data' => $approval]);
    }

    public function storeRisk(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.risks');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'category' => ['nullable', 'string', 'max:100'], 'probability' => ['required', 'integer', 'min:1', 'max:5'], 'impact' => ['required', 'integer', 'min:1', 'max:5'], 'owner_id' => ['nullable', 'integer', 'exists:users,id'], 'review_date' => ['nullable', 'date'], 'status' => ['nullable', 'in:open,monitoring,resolved,accepted'], 'mitigation_plan' => ['nullable', 'string']]);

        return response()->json(['data' => $project->risks()->create($data + ['severity' => $data['probability'] * $data['impact']])], 201);
    }

    public function risks(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->risks()->latest()->get()]);
    }

    public function storeIssue(Request $request, int $projectId)
    {
        $this->permission($request, 'projects.issues');
        $project = $this->findProject($request, $projectId);
        $data = $request->validate(['task_id' => ['nullable', 'integer', 'exists:project_tasks,id'], 'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'severity' => ['nullable', 'in:low,medium,high,critical'], 'priority' => ['nullable', 'in:low,medium,high,urgent'], 'assigned_to' => ['nullable', 'integer', 'exists:users,id'], 'target_resolution_date' => ['nullable', 'date']]);
        if (! empty($data['task_id'])) {
            abort_unless($project->tasks()->whereKey($data['task_id'])->exists(), 422, 'The selected task does not belong to this project.');
        }

        return response()->json(['data' => $project->issues()->create($data + ['reported_by' => $request->user()->id])], 201);
    }

    public function issues(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->issues()->latest()->get()]);
    }

    public function updateIssue(Request $request, int $issueId)
    {
        $this->permission($request, 'projects.issues');
        $issue = ProjectIssue::findOrFail($issueId);
        $this->findProject($request, $issue->project_id);
        $data = $request->validate(['status' => ['sometimes', 'in:open,in_progress,resolved,reopened,closed'], 'resolution_notes' => ['nullable', 'string'], 'assigned_to' => ['nullable', 'integer', 'exists:users,id']]);
        $issue->update($data);

        return response()->json(['data' => $issue->fresh()]);
    }

    public function timeline(Request $request, int $projectId)
    {
        return response()->json(['data' => $this->findProject($request, $projectId)->activities()->latest()->paginate(min(max($request->integer('per_page', 30), 1), 100))]);
    }

    public function report(Request $request)
    {
        $projects = $this->filteredProjects($request);
        $ids = $projects->pluck('id');
        $tasks = ProjectTask::whereIn('project_id', $ids)->whereNull('archived_at');

        return response()->json(['data' => ['projects_by_status' => (clone $projects)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(), 'tasks_by_status' => (clone $tasks)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(), 'approved_hours' => round(TimeEntry::whereIn('project_id', $ids)->where('approval_status', 'approved')->sum('duration_minutes') / 60, 2), 'overdue_tasks' => (clone $tasks)->whereNotIn('status', ['completed', 'cancelled'])->whereDate('due_date', '<', today())->count()]]);
    }

    private function filteredProjects(Request $request): Builder
    {
        $user = $request->user();
        $query = Project::query();
        if (! $user->hasPermission('projects.view_all') && ! $user->hasPermission('projects.manage')) {
            $query->where(fn (Builder $builder) => $builder->where('project_manager_id', $user->id)->orWhere('owner_id', $user->id)->orWhereHas('members', fn (Builder $members) => $members->where('user_id', $user->id)->where('status', 'active')));
        }

        return $query->when($request->query('from'), fn (Builder $builder, $from) => $builder->whereDate('created_at', '>=', $from))
            ->when($request->query('to'), fn (Builder $builder, $to) => $builder->whereDate('created_at', '<=', $to))
            ->when($request->query('client_id'), fn (Builder $builder, $clientId) => $builder->where('client_id', (int) $clientId))
            ->when($request->query('project_manager_id'), fn (Builder $builder, $managerId) => $builder->where('project_manager_id', (int) $managerId))
            ->when($request->query('status'), fn (Builder $builder, $status) => $builder->where('status', $status))
            ->when($request->query('currency'), fn (Builder $builder, $currency) => $builder->where('currency', strtoupper($currency)))
            ->when($request->query('service_id'), fn (Builder $builder, $serviceId) => $builder->whereJsonContains('service_ids', (int) $serviceId));
    }

    private function findProject(Request $request, int $id): Project
    {
        return $this->filteredProjects($request)->findOrFail($id);
    }

    private function canAccess(User $user, Project $project): bool
    {
        return $user->hasPermission('projects.view_all') || $user->hasPermission('projects.manage') || $project->project_manager_id === $user->id || $project->owner_id === $user->id || $project->members()->where('user_id', $user->id)->where('status', 'active')->exists();
    }

    private function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to perform this project action.');
    }

    private function dependencyWouldCycle(int $taskId, int $dependsOnId): bool
    {
        $seen = [];
        $stack = [$dependsOnId];
        while ($stack !== []) {
            $current = array_pop($stack);
            if ($current === $taskId) {
                return true;
            }
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            foreach (TaskDependency::where('task_id', $current)->pluck('depends_on_task_id') as $next) {
                $stack[] = (int) $next;
            }
        }

        return false;
    }

    private function activity(Project $project, Request $request, string $type, string $description, array $properties = []): void
    {
        ProjectActivity::create(['project_id' => $project->id, 'actor_id' => $request->user()->id, 'event_type' => $type, 'description' => $description, 'properties' => $properties]);
    }
}
