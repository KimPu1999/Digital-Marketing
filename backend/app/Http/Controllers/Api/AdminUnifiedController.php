<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommerceProductObservation;
use App\Models\FinanceOrder;
use App\Models\MarketingCampaign;
use App\Models\MarketingRequest;
use App\Models\Project;
use App\Models\ResourceAllocation;
use App\Models\User;
use App\Services\UnifiedModuleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUnifiedController extends Controller
{
    public function dashboard(UnifiedModuleRegistry $registry): JsonResponse
    {
        return response()->json(['data' => ['generated_at' => now()->toIso8601String(), 'modules' => $registry->summary(), 'operational' => ['users' => User::count(), 'projects' => Project::count(), 'marketing_campaigns' => MarketingCampaign::count(), 'resource_allocations' => ResourceAllocation::count(), 'marketing_requests' => MarketingRequest::count(), 'commerce_product_observations' => CommerceProductObservation::count()], 'financial' => ['authoritative_orders' => FinanceOrder::count(), 'source' => 'finance_orders; no forecast is presented as recognized revenue'], 'boundaries' => ['external_integrations' => 'provider configuration required where shown', 'ai_actions' => 'approval and configured provider required', 'forecasts' => 'not included without a verified model and source data']]]);
    }

    public function modules(UnifiedModuleRegistry $registry): JsonResponse { return response()->json(['data' => $registry->modules()]); }

    public function search(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());
        if (mb_strlen($term) < 2) return response()->json(['data' => [], 'message' => 'Enter at least two characters.']);
        $like = '%'.$term.'%';
        $results = collect($registry = app(UnifiedModuleRegistry::class)->modules())->filter(fn (array $module) => str_contains(mb_strtolower($module['name']), mb_strtolower($term)) || str_contains($module['id'], mb_strtolower($term)))->map(fn (array $module): array => ['type' => 'module', 'id' => $module['id'], 'title' => $module['name'], 'route' => $module['route'], 'status' => $module['status']])->values();
        $results = $results->merge(Project::query()->where('name', 'like', $like)->limit(10)->get(['id', 'name'])->map(fn ($project): array => ['type' => 'project', 'id' => $project->id, 'title' => $project->name, 'route' => '/admin/projects/detail/'.$project->id, 'status' => 'available']));
        return response()->json(['data' => $results->take(20)->values(), 'source' => 'authorized local records and module registry']);
    }
}
