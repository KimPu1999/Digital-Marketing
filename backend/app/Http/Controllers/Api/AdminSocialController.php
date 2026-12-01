<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\SocialInfluencer;
use App\Models\SocialMention;
use App\Models\SocialPost;
use App\Models\SocialProviderDefinition;
use App\Models\SocialSyncRun;
use App\Services\Social\SocialProviderGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSocialController extends Controller
{
    public function dashboard(): JsonResponse { return response()->json(['data' => ['providers' => SocialProviderDefinition::count(), 'accounts' => SocialAccount::count(), 'connected_accounts' => SocialAccount::where('connection_status', 'connected')->count(), 'draft_posts' => SocialPost::where('status', 'draft')->count(), 'pending_approvals' => SocialPost::where('approval_status', 'pending')->count(), 'mentions' => SocialMention::count(), 'influencers' => SocialInfluencer::count()]]); }
    public function providers(): JsonResponse { return response()->json(['data' => SocialProviderDefinition::orderBy('name')->get()]); }
    public function accounts(): JsonResponse { return response()->json(['data' => SocialAccount::with('client')->latest()->paginate(50)]); }
    public function storeAccount(Request $request): JsonResponse { $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'platform' => ['required', 'exists:social_provider_definitions,slug'], 'external_account_id' => ['required', 'string', 'max:255'], 'display_name' => ['nullable', 'string', 'max:160'], 'account_type' => ['nullable', 'string', 'max:80']]); $account = SocialAccount::firstOrCreate(['platform' => $data['platform'], 'external_account_id' => $data['external_account_id']], $data + ['connection_status' => 'verification_required']); return response()->json(['data' => $account], $account->wasRecentlyCreated ? 201 : 200); }
    public function verifyAccount(int $account, SocialProviderGatewayService $gateway): JsonResponse { $record = SocialAccount::findOrFail($account); return response()->json(['data' => $gateway->verify($record) + ['account' => $record]], 422); }
    public function syncAccount(int $account): JsonResponse { $record = SocialAccount::findOrFail($account); $run = SocialSyncRun::create(['social_account_id' => $record->id, 'resource' => 'account', 'status' => 'configuration_required', 'error' => 'Provider adapter and credentials are not configured; no external request was made.']); return response()->json(['data' => $run], 422); }
    public function posts(Request $request): JsonResponse { $query = SocialPost::with(['campaign', 'client'])->latest(); if ($request->filled('status')) $query->where('status', $request->string('status')); return response()->json(['data' => $query->paginate(50)]); }
    public function storePost(Request $request): JsonResponse { $data = $request->validate(['campaign_id' => ['nullable', 'exists:marketing_campaigns,id'], 'client_id' => ['nullable', 'exists:clients,id'], 'title' => ['required', 'string', 'max:255'], 'caption' => ['nullable', 'string', 'max:5000'], 'media' => ['nullable', 'array'], 'hashtags' => ['nullable', 'array'], 'link_url' => ['nullable', 'url:http,https'], 'platforms' => ['required', 'array', 'min:1'], 'scheduled_at' => ['nullable', 'date'], 'timezone' => ['nullable', 'timezone']]); return response()->json(['data' => SocialPost::create($data + ['status' => 'draft', 'approval_status' => 'not_submitted', 'content_owner_id' => $request->user()->id])], 201); }
    public function submitPost(int $post): JsonResponse { $record = SocialPost::findOrFail($post); if ($record->status !== 'draft') return response()->json(['message' => 'Only draft posts can enter approval.'], 422); $record->update(['status' => 'pending_approval', 'approval_status' => 'pending', 'submitted_at' => now()]); return response()->json(['data' => $record->fresh()]); }
    public function publishPost(int $post): JsonResponse { $record = SocialPost::findOrFail($post); if ($record->approval_status !== 'approved') return response()->json(['message' => 'Social publication is blocked until approval is recorded.', 'status' => 'approval_required'], 422); return response()->json(['message' => 'A verified provider connection is required before external publication. No mutation was made.', 'status' => 'configuration_required'], 422); }
    public function mentions(Request $request): JsonResponse { $query = SocialMention::latest('occurred_at'); if ($request->filled('sentiment')) $query->where('sentiment', $request->string('sentiment')); return response()->json(['data' => $query->paginate(50), 'source' => 'provider-reported records only']); }
    public function storeMention(Request $request): JsonResponse { $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'provider' => ['required', 'exists:social_provider_definitions,slug'], 'external_mention_id' => ['required', 'string', 'max:255'], 'author_name' => ['nullable', 'string', 'max:160'], 'content' => ['nullable', 'string', 'max:10000'], 'source_url' => ['nullable', 'url:http,https'], 'sentiment' => ['nullable', 'in:positive,negative,neutral,unclassified'], 'occurred_at' => ['nullable', 'date'], 'metadata' => ['nullable', 'array']]); $mention = SocialMention::firstOrCreate(['provider' => $data['provider'], 'external_mention_id' => $data['external_mention_id']], $data + ['status' => 'unreviewed']); return response()->json(['data' => $mention], $mention->wasRecentlyCreated ? 201 : 200); }
    public function influencers(Request $request): JsonResponse { return response()->json(['data' => SocialInfluencer::latest()->paginate(50)]); }
    public function storeInfluencer(Request $request): JsonResponse { $data = $request->validate(['client_id' => ['nullable', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'contact_email' => ['nullable', 'email', 'max:320'], 'platform_profiles' => ['nullable', 'array'], 'notes' => ['nullable', 'string', 'max:5000']]); return response()->json(['data' => SocialInfluencer::create($data + ['status' => 'prospect'])], 201); }
}
