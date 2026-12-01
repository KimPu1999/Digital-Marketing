<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActiveTimer;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TimeEntry;
use App\Models\Timesheet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeDashboardController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $from = $request->date('from')?->startOfDay() ?? $today->copy()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? $today->copy()->endOfDay();
        $taskIds = DB::table('task_assignees')->where('user_id', $user->id)->pluck('task_id');
        $memberProjectIds = DB::table('project_members')->where('user_id', $user->id)->where('status', 'active')->pluck('project_id');
        $taskProjectIds = ProjectTask::whereIn('id', $taskIds)->pluck('project_id');
        $projectIds = $memberProjectIds->merge($taskProjectIds)->unique()->values();
        $open = fn ($query) => $query->whereNotIn('status', ['completed', 'cancelled', 'archived']);
        $taskQuery = ProjectTask::with('project:id,name,identifier,status')->whereIn('id', $taskIds)->whereNull('archived_at');
        $tasks = (clone $taskQuery)->orderByRaw("case when status in ('completed','cancelled') then 1 else 0 end")->orderBy('due_date')->limit(40)->get(['id', 'identifier', 'project_id', 'title', 'status', 'priority', 'due_date', 'estimated_hours', 'completion_percentage']);
        $timeQuery = TimeEntry::where('user_id', $user->id)->whereNotNull('ended_at')->whereBetween('started_at', [$from, $to]);
        $recordedMinutes = (clone $timeQuery)->sum('duration_minutes');
        $approvedMinutes = (clone $timeQuery)->where('approval_status', 'approved')->sum('duration_minutes');
        $billableMinutes = (clone $timeQuery)->where('is_billable', true)->sum('duration_minutes');
        $timesheets = Timesheet::with('project:id,name,identifier')->where('user_id', $user->id)->latest('period_end')->limit(12)->get(['id', 'project_id', 'period_start', 'period_end', 'status', 'submitted_at', 'reviewed_at']);
        $activeTimer = ActiveTimer::with(['project:id,name', 'task:id,title'])->where('user_id', $user->id)->first();
        $projects = Project::whereIn('id', $projectIds)->whereNull('archived_at')->whereNotIn('status', ['completed', 'archived'])->orderBy('expected_end_date')->limit(30)->get(['id', 'identifier', 'name', 'status', 'start_date', 'expected_end_date', 'estimated_hours']);

        $manager = $user->hasPermission('projects.timesheets.approve');
        $managedProjectIds = Project::query()->where(function ($query) use ($user) {
            $query->where('project_manager_id', $user->id)->orWhere('owner_id', $user->id);
        })->pluck('id');
        $team = ['visible' => false, 'pending_timesheets' => 0, 'people' => 0, 'note' => 'Team metrics are available only for authorized project managers and approvers.'];
        if ($manager && $managedProjectIds->isNotEmpty()) {
            $team['visible'] = true;
            $team['pending_timesheets'] = Timesheet::whereIn('project_id', $managedProjectIds)->where('status', 'submitted')->count();
            $team['people'] = DB::table('project_members')->whereIn('project_id', $managedProjectIds)->where('status', 'active')->distinct('user_id')->count('user_id');
            $team['note'] = 'Workload shows assigned work and recorded hours; it is not a surveillance or productivity score.';
        }

        return response()->json(['data' => [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'timezone' => config('app.timezone')],
            'counts' => [
                'assigned_tasks' => (clone $taskQuery)->count(),
                'due_today' => (clone $taskQuery)->whereDate('due_date', $today)->where($open)->count(),
                'upcoming_tasks' => (clone $taskQuery)->whereBetween('due_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->where($open)->count(),
                'overdue_tasks' => (clone $taskQuery)->whereDate('due_date', '<', $today)->where($open)->count(),
                'completed_tasks' => (clone $taskQuery)->whereIn('status', ['completed', 'done'])->count(),
                'active_projects' => $projects->count(),
                'pending_timesheets' => $timesheets->whereIn('status', ['draft', 'submitted', 'rejected'])->count(),
            ],
            'hours' => ['recorded' => round($recordedMinutes / 60, 2), 'approved' => round($approvedMinutes / 60, 2), 'billable' => round($billableMinutes / 60, 2), 'non_billable' => round(max(0, $recordedMinutes - $billableMinutes) / 60, 2)],
            'tasks' => $tasks,
            'projects' => $projects,
            'timesheets' => $timesheets,
            'active_timer' => $activeTimer,
            'team' => $team,
            'definitions' => ['hours' => 'Recorded time entries in the selected period. Approved hours are entries reviewed through the timesheet workflow.', 'privacy' => 'This workspace does not infer productivity, capture keystrokes, or monitor presence.'],
        ]]);
    }
}
