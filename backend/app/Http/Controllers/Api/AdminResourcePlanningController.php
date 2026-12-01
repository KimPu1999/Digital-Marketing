<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MarketingRequest;
use App\Models\ResourceAllocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminResourcePlanningController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $query = ResourceAllocation::query();
        if ($request->filled('from')) $query->whereDate('ends_on', '>=', $request->date('from'));
        if ($request->filled('to')) $query->whereDate('starts_on', '<=', $request->date('to'));
        $allocations = $query->with(['project:id,name', 'user:id,name,email'])->get();
        $byUser = $allocations->groupBy('user_id')->map(function ($rows, $userId): array {
            $first = $rows->first();
            return ['user_id' => $userId, 'resource_name' => $first?->resource_name ?? $first?->user?->name ?? 'Unassigned resource', 'planned_hours' => round((float) $rows->sum('planned_hours'), 2), 'allocation_percent' => round((float) $rows->sum('allocation_percent'), 2), 'overallocated' => (float) $rows->sum('allocation_percent') > 100];
        })->values();
        return response()->json(['data' => ['counts' => ['allocations' => $allocations->count(), 'confirmed' => $allocations->where('status', 'confirmed')->count(), 'tentative' => $allocations->where('status', 'tentative')->count(), 'overallocated_resources' => $byUser->where('overallocated', true)->count(), 'pending_requests' => MarketingRequest::whereIn('status', ['submitted', 'in_review'])->count()], 'resources' => $byUser, 'period' => ['from' => $request->input('from'), 'to' => $request->input('to')]]]);
    }

    public function allocations(Request $request): JsonResponse
    {
        $query = ResourceAllocation::with(['project:id,name', 'user:id,name,email', 'approver:id,name'])->latest();
        if ($request->filled('project_id')) $query->where('project_id', $request->integer('project_id'));
        if ($request->filled('user_id')) $query->where('user_id', $request->integer('user_id'));
        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 50), 1), 100))]);
    }

    public function storeAllocation(Request $request): JsonResponse
    {
        $data = $request->validate(['project_id' => ['required', 'exists:projects,id'], 'user_id' => ['nullable', 'exists:users,id'], 'resource_type' => ['required', 'in:employee,contractor,team'], 'resource_name' => ['nullable', 'string', 'max:160'], 'skill' => ['nullable', 'string', 'max:160'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'planned_hours' => ['required', 'numeric', 'min:0'], 'allocation_percent' => ['required', 'numeric', 'min:0', 'max:100'], 'status' => ['nullable', 'in:tentative,confirmed'], 'notes' => ['nullable', 'string', 'max:4000']]);
        if (($data['status'] ?? 'tentative') === 'confirmed' && ! $data['user_id']) return response()->json(['message' => 'Confirmed allocations require an identified user resource.'], 422);
        if (($data['status'] ?? 'tentative') === 'confirmed' && ! empty($data['user_id']) && $this->overlaps($data, $data['user_id'])) return response()->json(['message' => 'This resource has an overlapping confirmed allocation above available capacity.', 'status' => 'allocation_conflict'], 409);
        $allocation = ResourceAllocation::create($data + ['status' => $data['status'] ?? 'tentative']);
        return response()->json(['data' => $allocation->load(['project:id,name', 'user:id,name,email'])], 201);
    }

    public function confirmAllocation(Request $request, int $allocation): JsonResponse
    {
        $record = ResourceAllocation::findOrFail($allocation);
        if (! $record->user_id) return response()->json(['message' => 'A confirmed allocation requires an identified user resource.'], 422);
        if ($this->overlaps($record->toArray(), $record->user_id, $record->id)) return response()->json(['message' => 'Confirmation would exceed the resource allocation capacity.', 'status' => 'allocation_conflict'], 409);
        $record->update(['status' => 'confirmed', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        return response()->json(['data' => $record->fresh()->load(['project:id,name', 'user:id,name,email', 'approver:id,name'])]);
    }

    public function requests(Request $request): JsonResponse { return response()->json(['data' => MarketingRequest::with(['client:id,name', 'project:id,name', 'task:id,title', 'requester:id,name'])->latest()->paginate(50)]); }
    public function storeRequest(Request $request): JsonResponse
    {
        $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'project_id' => ['nullable', 'exists:projects,id'], 'task_id' => ['nullable', 'exists:project_tasks,id'], 'request_type' => ['required', 'in:design,content,website,advertising,seo,social,analytics,campaign_launch'], 'title' => ['required', 'string', 'max:255'], 'purpose' => ['nullable', 'string', 'max:5000'], 'priority' => ['nullable', 'in:low,normal,high,urgent'], 'requested_date' => ['nullable', 'date'], 'estimated_hours' => ['nullable', 'numeric', 'min:0'], 'idempotency_key' => ['required', 'string', 'max:255']]);
        $record = MarketingRequest::firstOrCreate(['idempotency_key' => $data['idempotency_key']], $data + ['requested_by' => $request->user()->id, 'status' => 'submitted', 'approval_status' => 'not_submitted']);
        return response()->json(['data' => $record->load(['client:id,name', 'project:id,name']), 'message' => 'Request is intake-only until authorized review converts it to an existing project or task.'], $record->wasRecentlyCreated ? 201 : 200);
    }

    public function submitRequest(int $requestId): JsonResponse
    {
        $record = MarketingRequest::findOrFail($requestId);
        if ($record->status !== 'submitted') return response()->json(['message' => 'Only submitted requests can enter review.'], 422);
        $record->update(['status' => 'in_review', 'approval_status' => 'pending']);
        return response()->json(['data' => $record->fresh()]);
    }

    private function overlaps(array $data, int $userId, ?int $ignore = null): bool
    {
        return ResourceAllocation::where('user_id', $userId)->where('status', 'confirmed')->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->sum('allocation_percent') + (float) $data['allocation_percent'] > 100;
    }
}
