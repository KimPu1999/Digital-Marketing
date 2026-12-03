<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AutomationExecution;
use App\Models\AutomationWorkflow;
use App\Models\AutomationVersion;
use App\Jobs\RunAutomationWorkflow;
use App\Services\Automation\WorkflowDefinitionService;
use App\Models\CampaignActivity;
use App\Models\CampaignApproval;
use App\Models\CampaignMetric;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\ConversionEvent;
use App\Models\EmailCampaign;
use App\Models\EmailSubscriber;
use App\Models\EmailTemplate;
use App\Models\MarketingAudience;
use App\Models\MarketingCampaign;
use App\Models\MarketingExperiment;
use App\Models\MarketingIntegration;
use App\Models\MarketingReport;
use App\Models\MarketingSetting;
use App\Models\MarketingSyncLog;
use App\Models\Project;
use App\Models\ProviderWebhookEvent;
use App\Models\SeoAudit;
use App\Models\SeoKeyword;
use App\Models\SeoProject;
use App\Models\SeoRanking;
use App\Models\SocialAccount;
use App\Models\SocialPost;
use App\Models\UtmLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminMarketingController extends Controller
{
    private const CAMPAIGN_STATUSES = ['draft', 'planning', 'pending_approval', 'approved', 'scheduled', 'active', 'paused', 'completed', 'cancelled', 'archived'];

    public function dashboard(Request $request)
    {
        $campaigns = $this->campaignQuery($request);
        $ids = (clone $campaigns)->pluck('id');
        $metrics = CampaignMetric::whereIn('campaign_id', $ids)->when($request->query('from'), fn (Builder $query, $from) => $query->whereDate('metric_date', '>=', $from))->when($request->query('to'), fn (Builder $query, $to) => $query->whereDate('metric_date', '<=', $to))->get();
        $sum = fn (string $metric): ?float => $metrics->where('metric', $metric)->isEmpty() ? null : round((float) $metrics->where('metric', $metric)->sum('value'), 4);
        $clicks = $sum('clicks');
        $impressions = $sum('impressions');
        $conversions = $sum('conversions');
        $spend = $sum('spend');
        $value = $sum('attributed_value');
        $available = fn (?float $numerator, ?float $denominator, float $factor = 1): ?float => $numerator === null || $denominator === null || $denominator == 0.0 ? null : round($numerator / $denominator * $factor, 4);

        return response()->json(['data' => [
            'filters' => $request->query(),
            'counts' => ['campaigns' => (clone $campaigns)->count(), 'active_campaigns' => (clone $campaigns)->where('status', 'active')->count(), 'scheduled_campaigns' => (clone $campaigns)->whereIn('status', ['scheduled', 'pending_approval'])->count(), 'completed_campaigns' => (clone $campaigns)->where('status', 'completed')->count()],
            'metrics' => ['impressions' => $sum('impressions'), 'reach' => $sum('reach'), 'clicks' => $clicks, 'conversions' => $conversions, 'spend' => $spend, 'attributed_value' => $value, 'ctr' => $available($clicks, $impressions, 100), 'cpc' => $available($spend, $clicks), 'cpm' => $available($spend, $impressions, 1000), 'cpa' => $available($spend, $conversions), 'conversion_rate' => $available($conversions, $clicks, 100), 'roas' => $available($value, $spend)],
            'by_channel' => $metrics->groupBy('channel')->map(fn ($rows, $channel) => ['channel' => $channel ?: 'Unspecified', 'impressions' => $rows->where('metric', 'impressions')->sum('value'), 'clicks' => $rows->where('metric', 'clicks')->sum('value'), 'conversions' => $rows->where('metric', 'conversions')->sum('value'), 'spend' => $rows->where('metric', 'spend')->sum('value')])->values(),
            'by_status' => (clone $campaigns)->select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
            'data_sources' => $metrics->pluck('data_source')->unique()->values(),
            'last_synchronized_at' => $metrics->max('synchronized_at'),
        ]]);
    }

    public function campaigns(Request $request)
    {
        $query = $this->campaignQuery($request)->with(['client', 'project', 'manager'])->withCount(['objectives', 'members', 'metrics']);
        if ($request->query('search')) {
            $term = '%'.$request->query('search').'%';
            $query->where(fn (Builder $builder) => $builder->where('name', 'like', $term)->orWhere('identifier', 'like', $term));
        }
        $sort = in_array($request->query('sort'), ['created_at', 'name', 'status', 'start_date', 'end_date', 'budget'], true) ? $request->query('sort') : 'created_at';

        return response()->json(['data' => $query->orderBy($sort, $request->query('direction') === 'asc' ? 'asc' : 'desc')->paginate(min(max((int) $request->query('per_page', 20), 1), 100))]);
    }

    public function showCampaign(Request $request, int $id)
    {
        return response()->json(['data' => $this->findCampaign($request, $id)->load(['client', 'project', 'manager', 'objectives', 'channels', 'members.user', 'budgetRecord', 'approvals', 'activities.actor'])->loadCount('metrics')]);
    }

    public function storeCampaign(Request $request)
    {
        $this->permission($request, 'marketing.campaigns.create');
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'project_id' => ['nullable', 'integer', 'exists:projects,id'], 'campaign_type' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string'], 'objectives' => ['nullable', 'array'], 'channels' => ['nullable', 'array'], 'target_audience' => ['nullable', 'array'], 'strategy' => ['nullable', 'string'], 'content_requirements' => ['nullable', 'string'], 'campaign_manager_id' => ['nullable', 'integer', 'exists:users,id'], 'priority' => ['nullable', 'in:low,medium,high,urgent'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'budget' => ['nullable', 'numeric', 'min:0'], 'currency' => ['nullable', 'string', 'size:3'], 'expected_results' => ['nullable', 'array'], 'kpi_targets' => ['nullable', 'array'], 'internal_notes' => ['nullable', 'string'], 'customer_summary' => ['nullable', 'string']]);
        if (! empty($data['project_id'])) {
            $this->findAccessibleProject($request, (int) $data['project_id']);
        }

        return DB::transaction(function () use ($request, $data) {
            $campaign = MarketingCampaign::create($data + ['identifier' => 'MKT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'campaign_manager_id' => $data['campaign_manager_id'] ?? $request->user()->id, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'currency' => strtoupper($data['currency'] ?? 'USD'), 'status' => 'draft']);
            $campaign->members()->create(['user_id' => $campaign->campaign_manager_id, 'role' => 'campaign_manager']);
            if (isset($data['channels'])) {
                foreach (array_unique($data['channels']) as $channel) {
                    $campaign->channels()->create(['channel' => $channel]);
                }
            }
            if ($campaign->budget !== null) {
                $campaign->budgetRecord()->create(['approved_budget' => $campaign->budget, 'currency' => $campaign->currency]);
            }
            $this->activity($campaign, $request, 'campaign.created', 'Campaign created');

            return response()->json(['data' => $campaign->load(['client', 'project', 'manager', 'members', 'channels'])], 201);
        });
    }

    public function updateCampaign(Request $request, int $id)
    {
        $this->permission($request, 'marketing.campaigns.edit');
        $campaign = $this->findCampaign($request, $id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:255'], 'description' => ['nullable', 'string'], 'campaign_type' => ['sometimes', 'string', 'max:80'], 'objectives' => ['nullable', 'array'], 'channels' => ['nullable', 'array'], 'target_audience' => ['nullable', 'array'], 'strategy' => ['nullable', 'string'], 'campaign_manager_id' => ['nullable', 'integer', 'exists:users,id'], 'priority' => ['sometimes', 'in:low,medium,high,urgent'], 'status' => ['sometimes', 'in:'.implode(',', self::CAMPAIGN_STATUSES)], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'budget' => ['nullable', 'numeric', 'min:0'], 'currency' => ['sometimes', 'string', 'size:3'], 'internal_notes' => ['nullable', 'string'], 'customer_summary' => ['nullable', 'string'], 'reason' => ['nullable', 'string', 'max:2000'], 'version' => ['nullable', 'integer']]);
        abort_if(isset($data['version']) && (int) $data['version'] !== $campaign->version, 409, 'This campaign changed while you were editing it. Reload before saving.');
        $from = $campaign->status;
        $to = $data['status'] ?? $from;
        if ($to === 'active' && $from !== 'active') {
            abort_unless($campaign->approvals()->where('approval_type', 'activation')->where('status', 'approved')->exists(), 422, 'Campaign activation requires an approved activation review.');
        }
        unset($data['reason'], $data['version']);
        $campaign->update($data + ['updated_by' => $request->user()->id, 'version' => $campaign->version + 1]);
        if ($from !== $to) {
            $this->activity($campaign, $request, 'campaign.status_changed', 'Campaign status changed', ['from' => $from, 'to' => $to]);
        }

        return response()->json(['data' => $campaign->fresh()]);
    }

    public function duplicateCampaign(Request $request, int $id)
    {
        $this->permission($request, 'marketing.campaigns.create');
        $source = $this->findCampaign($request, $id);
        $copy = $source->replicate(['identifier', 'status', 'version', 'archived_at', 'created_by', 'updated_by']);
        $copy->fill(['identifier' => 'MKT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'name' => $source->name.' (copy)', 'status' => 'draft', 'version' => 1, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
        $copy->save();
        foreach ($source->channels as $channel) {
            $copy->channels()->create(['channel' => $channel->channel, 'configuration' => $channel->configuration]);
        }
        $this->activity($copy, $request, 'campaign.duplicated', 'Campaign duplicated', ['source_id' => $source->id]);

        return response()->json(['data' => $copy->fresh()], 201);
    }

    public function archiveCampaign(Request $request, int $id)
    {
        $this->permission($request, 'marketing.campaigns.edit');
        $campaign = $this->findCampaign($request, $id);
        $campaign->update(['status' => 'archived', 'archived_at' => now(), 'updated_by' => $request->user()->id]);
        $campaign->delete();
        $this->activity($campaign, $request, 'campaign.archived', 'Campaign archived');

        return response()->json(['data' => $campaign->fresh()]);
    }

    public function restoreCampaign(Request $request, int $id)
    {
        $this->permission($request, 'marketing.campaigns.edit');
        $campaign = MarketingCampaign::withTrashed()->findOrFail($id);
        abort_unless($this->canAccessCampaign($request, $campaign), 404);
        $campaign->restore();
        $campaign->update(['status' => 'draft', 'archived_at' => null]);

        return response()->json(['data' => $campaign->fresh()]);
    }

    public function objectives(Request $request, int $campaignId)
    {
        return response()->json(['data' => $this->findCampaign($request, $campaignId)->objectives()->latest()->get()]);
    }

    public function storeObjective(Request $request, int $campaignId)
    {
        $this->permission($request, 'marketing.campaigns.edit');
        $campaign = $this->findCampaign($request, $campaignId);
        $data = $request->validate(['metric' => ['required', 'string', 'max:80'], 'target_value' => ['required', 'numeric', 'min:0'], 'measurement_period' => ['nullable', 'string', 'max:80'], 'data_source' => ['nullable', 'string', 'max:80']]);

        return response()->json(['data' => $campaign->objectives()->create($data + ['data_source' => $data['data_source'] ?? 'manual'])], 201);
    }

    public function metrics(Request $request, int $campaignId)
    {
        return response()->json(['data' => $this->findCampaign($request, $campaignId)->metrics()->when($request->query('metric'), fn (Builder $query, $metric) => $query->where('metric', $metric))->latest('metric_date')->paginate(min(max((int) $request->query('per_page', 50), 1), 100))]);
    }

    public function storeMetric(Request $request, int $campaignId)
    {
        $this->permission($request, 'marketing.metrics.manage');
        $campaign = $this->findCampaign($request, $campaignId);
        $data = $request->validate(['channel' => ['nullable', 'string', 'max:80'], 'metric_date' => ['required', 'date'], 'metric' => ['required', 'string', 'max:80'], 'value' => ['required', 'numeric'], 'currency' => ['nullable', 'string', 'size:3'], 'data_source' => ['nullable', 'string', 'max:80'], 'provider_account_ref' => ['nullable', 'string', 'max:160'], 'dimensions' => ['nullable', 'array']]);
        $metric = CampaignMetric::updateOrCreate(['campaign_id' => $campaign->id, 'channel' => $data['channel'] ?? null, 'metric_date' => $data['metric_date'], 'metric' => $data['metric'], 'data_source' => $data['data_source'] ?? 'manual'], $data + ['synchronized_at' => now()]);

        return response()->json(['data' => $metric], 201);
    }

    public function approvals(Request $request, int $campaignId)
    {
        return response()->json(['data' => $this->findCampaign($request, $campaignId)->approvals()->latest()->get()]);
    }

    public function requestApproval(Request $request, int $campaignId)
    {
        $this->permission($request, 'marketing.approvals.request');
        $campaign = $this->findCampaign($request, $campaignId);
        $data = $request->validate(['approval_type' => ['required', 'in:strategy,budget,activation,creative,content,report'], 'reviewer_id' => ['nullable', 'integer', 'exists:users,id']]);
        $campaign->update(['status' => 'pending_approval']);

        return response()->json(['data' => $campaign->approvals()->create($data + ['requested_by' => $request->user()->id, 'resource_version' => $campaign->version, 'requested_at' => now(), 'status' => 'pending'])], 201);
    }

    public function decideApproval(Request $request, int $approvalId)
    {
        $this->permission($request, 'marketing.approvals.decide');
        $approval = CampaignApproval::findOrFail($approvalId);
        $campaign = $this->findCampaign($request, $approval->campaign_id);
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,changes_requested,cancelled'], 'decision_notes' => ['nullable', 'string', 'max:5000']]);
        $approval->update($data + ['reviewer_id' => $approval->reviewer_id ?? $request->user()->id, 'decided_at' => now()]);
        if ($approval->approval_type === 'activation' && $data['status'] === 'approved') {
            $campaign->update(['status' => 'approved']);
        }

return response()->json(['data' => $approval->fresh()]);
    }

    public function seoProjects(Request $request)
    {
        $query = SeoProject::query()->with('client');
        $this->applyClientScope($query, $request);

        return response()->json(['data' => $query->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeSeoProject(Request $request)
    {
        $this->permission($request, 'marketing.seo.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'domain' => ['required', 'string', 'max:255'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'project_id' => ['nullable', 'integer', 'exists:projects,id'], 'search_market' => ['nullable', 'string', 'max:120'], 'language' => ['nullable', 'string', 'max:10'], 'device' => ['nullable', 'in:all,desktop,mobile'], 'objectives' => ['nullable', 'array']]);
        $data['domain'] = strtolower(trim($data['domain']));

        return response()->json(['data' => SeoProject::create($data)], 201);
    }

    public function seoKeywords(Request $request)
    {
        $query = SeoKeyword::query()->with('project');
        if ($request->query('seo_project_id')) {
            $query->where('seo_project_id', (int) $request->query('seo_project_id'));
        } if ($request->query('search')) {
            $query->where('keyword', 'like', '%'.$request->query('search').'%');
        }

return response()->json(['data' => $query->latest()->paginate(min(max((int) $request->query('per_page', 50), 1), 100))]);
    }

    public function storeSeoKeyword(Request $request)
    {
        $this->permission($request, 'marketing.seo.manage');
        $data = $request->validate(['seo_project_id' => ['required', 'integer', 'exists:seo_projects,id'], 'keyword' => ['required', 'string', 'max:255'], 'search_market' => ['nullable', 'string', 'max:120'], 'language' => ['nullable', 'string', 'max:10'], 'search_intent' => ['nullable', 'string', 'max:60'], 'search_volume' => ['nullable', 'numeric', 'min:0'], 'difficulty' => ['nullable', 'numeric', 'min:0', 'max:100'], 'estimated_cpc' => ['nullable', 'numeric', 'min:0'], 'target_url' => ['nullable', 'url:http,https'], 'priority' => ['nullable', 'in:low,medium,high'], 'category' => ['nullable', 'string', 'max:80'], 'data_provider' => ['nullable', 'string', 'max:80'], 'tracking_enabled' => ['nullable', 'boolean']]);

        return response()->json(['data' => SeoKeyword::create($data)], 201);
    }

    public function storeSeoRank(Request $request)
    {
        $this->permission($request, 'marketing.seo.manage');
        $data = $request->validate(['seo_keyword_id' => ['required', 'integer', 'exists:seo_keywords,id'], 'search_engine' => ['nullable', 'string', 'max:60'], 'location' => ['nullable', 'string', 'max:120'], 'device' => ['nullable', 'in:desktop,mobile'], 'position' => ['nullable', 'numeric', 'min:0'], 'ranking_url' => ['nullable', 'url:http,https'], 'measured_on' => ['required', 'date'], 'data_provider' => ['nullable', 'string', 'max:80']]);

        return response()->json(['data' => SeoRanking::create($data)], 201);
    }

    public function seoAudits(Request $request)
    {
        return response()->json(['data' => SeoAudit::with('project')->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeSeoAudit(Request $request)
    {
        $this->permission($request, 'marketing.seo.audit');
        $data = $request->validate(['seo_project_id' => ['required', 'integer', 'exists:seo_projects,id'], 'target_url' => ['required', 'url:http,https']]);
        $this->assertSafeExternalUrl($data['target_url']);

        return response()->json(['data' => SeoAudit::create($data + ['status' => 'awaiting_authorization', 'data_source' => 'manual', 'notes' => 'External crawl requires an authorized integration or manual review.'])], 202);
    }

    public function integrations(Request $request)
    {
        return response()->json(['data' => MarketingIntegration::with('client')->latest()->get()->makeHidden(['connection_error'])]);
    }

    public function storeIntegration(Request $request)
    {
        $this->permission($request, 'marketing.integrations.manage');
        $data = $request->validate(['provider' => ['required', 'in:google_search_console,google_analytics,google_ads,meta_ads,tiktok_ads,facebook,instagram,tiktok,youtube,linkedin,mail_provider'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'account_ref' => ['nullable', 'string', 'max:160'], 'display_name' => ['nullable', 'string', 'max:160']]);

        return response()->json(['data' => MarketingIntegration::updateOrCreate(['client_id' => $data['client_id'] ?? null, 'provider' => $data['provider'], 'account_ref' => $data['account_ref'] ?? null], $data + ['status' => 'connection_required'])], 201);
    }

    public function disconnectIntegration(Request $request, int $id)
    {
        $this->permission($request, 'marketing.integrations.manage');
        $integration = MarketingIntegration::findOrFail($id);
        $integration->update(['status' => 'disconnected', 'granted_permissions' => null, 'token_expires_at' => null]);

        return response()->json(['data' => $integration]);
    }

    public function syncLogs(Request $request)
    {
        $this->permission($request, 'marketing.integrations.read');

        return response()->json(['data' => MarketingSyncLog::with('integration')->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function socialAccounts(Request $request)
    {
        return response()->json(['data' => SocialAccount::with('client')->latest()->get()]);
    }

    public function storeSocialPost(Request $request)
    {
        $this->permission($request, 'marketing.social.create');
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'title' => ['required', 'string', 'max:255'], 'caption' => ['nullable', 'string', 'max:5000'], 'media' => ['nullable', 'array'], 'hashtags' => ['nullable', 'array'], 'link_url' => ['nullable', 'url:http,https'], 'cta' => ['nullable', 'string', 'max:80'], 'platforms' => ['required', 'array', 'min:1'], 'scheduled_at' => ['nullable', 'date'], 'timezone' => ['nullable', 'timezone'], 'content_owner_id' => ['nullable', 'integer', 'exists:users,id']]);

        return response()->json(['data' => SocialPost::create($data + ['status' => 'draft', 'content_owner_id' => $data['content_owner_id'] ?? $request->user()->id])], 201);
    }

    public function socialPosts(Request $request)
    {
        return response()->json(['data' => SocialPost::with(['campaign', 'client'])->when($request->query('status'), fn (Builder $query, $status) => $query->where('status', $status))->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function publishSocialPost(Request $request, int $id)
    {
        $this->permission($request, 'marketing.social.publish');
        $post = SocialPost::findOrFail($id);
        abort(409, 'A verified provider connection is required before external publication.');
    }

    public function emailSubscribers(Request $request)
    {
        return response()->json(['data' => EmailSubscriber::when($request->query('consent_status'), fn (Builder $query, $status) => $query->where('consent_status', $status))->when($request->query('search'), fn (Builder $query, $search) => $query->where('email', 'like', '%'.$search.'%'))->latest()->paginate(min(max((int) $request->query('per_page', 50), 1), 100))]);
    }

    public function storeSubscriber(Request $request)
    {
        $this->permission($request, 'marketing.email.subscribers');
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'email' => ['required', 'email', 'max:255'], 'name' => ['nullable', 'string', 'max:160'], 'consent_status' => ['required', 'in:unknown,subscribed,unsubscribed'], 'source' => ['nullable', 'string', 'max:80'], 'attributes' => ['nullable', 'array']]);
        $data['email'] = strtolower(trim($data['email']));
        if ($data['consent_status'] === 'subscribed' && DB::table('email_suppressions')->where('email', $data['email'])->exists()) {
            abort(422, 'This address is suppressed and cannot be subscribed.');
        } if ($data['consent_status'] === 'subscribed') {
            $data['consented_at'] = now();
        }

return response()->json(['data' => EmailSubscriber::updateOrCreate(['client_id' => $data['client_id'] ?? null, 'email' => $data['email']], $data)], 201);
    }

    public function unsubscribe(Request $request, int $id)
    {
        $this->permission($request, 'marketing.email.subscribers');
        $subscriber = EmailSubscriber::findOrFail($id);
        $subscriber->update(['consent_status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        DB::table('email_suppressions')->updateOrInsert(['email' => $subscriber->email], ['reason' => 'unsubscribe', 'suppressed_at' => now(), 'updated_at' => now(), 'created_at' => now()]);

        return response()->json(['data' => $subscriber->fresh()]);
    }

    public function emailTemplates(Request $request)
    {
        return response()->json(['data' => EmailTemplate::latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeEmailTemplate(Request $request)
    {
        $this->permission($request, 'marketing.email.templates');
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'subject' => ['required', 'string', 'max:255'], 'html_body' => ['required', 'string'], 'text_body' => ['nullable', 'string']]);

        return response()->json(['data' => EmailTemplate::create($data + ['created_by' => $request->user()->id])], 201);
    }

    public function emailCampaigns(Request $request)
    {
        return response()->json(['data' => EmailCampaign::with('template')->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeEmailCampaign(Request $request)
    {
        $this->permission($request, 'marketing.email.campaigns');
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'template_id' => ['nullable', 'integer', 'exists:email_templates,id'], 'name' => ['required', 'string', 'max:160'], 'subject' => ['required', 'string', 'max:255'], 'segment' => ['nullable', 'array'], 'scheduled_at' => ['nullable', 'date']]);

        return response()->json(['data' => EmailCampaign::create($data + ['status' => 'draft'])], 201);
    }

    public function sendEmailCampaign(Request $request, int $id)
    {
        $this->permission($request, 'marketing.email.send');
        abort(409, 'A configured transactional email provider is required before sending.');
    }

    public function audiences(Request $request)
    {
        return response()->json(['data' => MarketingAudience::latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeAudience(Request $request)
    {
        $this->permission($request, 'marketing.audiences.manage');
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string'], 'definition' => ['required', 'array'], 'consent_required' => ['nullable', 'boolean']]);

        return response()->json(['data' => MarketingAudience::create($data)], 201);
    }

    public function experiments(Request $request, int $campaignId)
    {
        return response()->json(['data' => MarketingExperiment::where('campaign_id', $this->findCampaign($request, $campaignId)->id)->latest()->get()]);
    }

    public function storeExperiment(Request $request, int $campaignId)
    {
        $this->permission($request, 'marketing.experiments.manage');
        $campaign = $this->findCampaign($request, $campaignId);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'hypothesis' => ['nullable', 'string'], 'primary_metric' => ['required', 'string', 'max:80'], 'variants' => ['required', 'array'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']]);

        return response()->json(['data' => $campaign->experiments()->create($data)], 201);
    }

    public function conversions(Request $request)
    {
        return response()->json(['data' => ConversionEvent::latest()->paginate(min(max((int) $request->query('per_page', 50), 1), 100))]);
    }

    public function storeConversion(Request $request)
    {
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'event_name' => ['required', 'string', 'max:120'], 'source' => ['required', 'string', 'max:80'], 'external_event_id' => ['required', 'string', 'max:160'], 'occurred_at' => ['required', 'date'], 'value' => ['nullable', 'numeric', 'min:0'], 'currency' => ['nullable', 'string', 'size:3'], 'attribution' => ['nullable', 'array']]);
        $existing = ConversionEvent::where('source', $data['source'])->where('external_event_id', $data['external_event_id'])->first();
        if ($existing) {
            return response()->json(['data' => $existing, 'duplicate' => true]);
        }

return response()->json(['data' => ConversionEvent::create($data)], 201);
    }

    public function utmLinks(Request $request)
    {
        return response()->json(['data' => UtmLink::latest()->paginate(min(max((int) $request->query('per_page', 50), 1), 100))]);
    }

    public function storeUtmLink(Request $request)
    {
        $this->permission($request, 'marketing.utm.manage');
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'name' => ['required', 'string', 'max:160'], 'destination_url' => ['required', 'url:http,https'], 'source' => ['required', 'string', 'max:120'], 'medium' => ['required', 'string', 'max:120'], 'campaign' => ['required', 'string', 'max:160'], 'utm_id' => ['nullable', 'string', 'max:160'], 'term' => ['nullable', 'string', 'max:160'], 'content' => ['nullable', 'string', 'max:160']]);
        $data['short_code'] = Str::lower(Str::random(10));
        $link = UtmLink::create($data);
        $query = http_build_query(array_filter(['utm_source' => $link->source, 'utm_medium' => $link->medium, 'utm_campaign' => $link->campaign, 'utm_id' => $link->utm_id, 'utm_term' => $link->term, 'utm_content' => $link->content]));

        return response()->json(['data' => $link, 'tracked_url' => $link->destination_url.(str_contains($link->destination_url, '?') ? '&' : '?').$query], 201);
    }

    public function automations(Request $request)
    {
        $query = $this->automationQuery($request)->withCount('executions')->when($request->query('status'), fn (Builder $builder, $status) => $builder->where('status', $status))->when($request->query('search'), fn (Builder $builder, $search) => $builder->where('name', 'like', '%'.$search.'%'));
        return response()->json(['data' => $query->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function automationDashboard(Request $request)
    {
        $workflows = $this->automationQuery($request);
        $workflowIds = (clone $workflows)->pluck('id');
        $executions = AutomationExecution::whereIn('automation_workflow_id', $workflowIds)->get(['status', 'started_at', 'finished_at']);
        $durations = $executions->filter(fn (AutomationExecution $execution): bool => $execution->started_at !== null && $execution->finished_at !== null)
            ->map(fn (AutomationExecution $execution): float => max(0, $execution->finished_at->diffInMilliseconds($execution->started_at)));

        return response()->json(['data' => [
            'workflows' => [
                'total' => (clone $workflows)->count(),
                'draft' => (clone $workflows)->where('status', 'draft')->count(),
                'active' => (clone $workflows)->where('status', 'active')->count(),
                'paused' => (clone $workflows)->where('status', 'paused')->count(),
                'archived' => (clone $workflows)->where('status', 'archived')->count(),
            ],
            'executions' => [
                'total' => $executions->count(),
                'queued' => $executions->whereIn('status', ['queued', 'pending'])->count(),
                'running' => $executions->where('status', 'running')->count(),
                'waiting' => $executions->whereIn('status', ['waiting', 'awaiting_approval'])->count(),
                'completed' => $executions->where('status', 'completed')->count(),
                'failed' => $executions->where('status', 'failed')->count(),
                'cancelled' => $executions->where('status', 'cancelled')->count(),
                'average_duration_ms' => $durations->isEmpty() ? null : (int) round($durations->avg()),
            ],
            'data_quality' => [
                'source' => 'automation_workflows and automation_executions',
                'estimated_cost' => null,
                'ai_tokens' => null,
            ],
        ]]);
    }

    public function storeAutomation(Request $request)
    {
        $this->permission($request, 'marketing.automation.manage');
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string'], 'definition' => ['nullable', 'array'], 'trigger' => ['nullable', 'array'], 'steps' => ['nullable', 'array', 'max:50']]);
        if (! $request->user()->hasPermission('marketing.view_all')) {
            $clientIds = $this->accessibleClientIds($request);
            abort_unless($clientIds !== [], 403, 'A tenant workspace is required to create an automation.');
            $data['client_id'] = isset($data['client_id']) && in_array((int) $data['client_id'], $clientIds, true) ? (int) $data['client_id'] : (count($clientIds) === 1 ? $clientIds[0] : null);
            abort_unless($data['client_id'], 403, 'Select an authorized tenant workspace before creating an automation.');
        } elseif (isset($data['client_id'])) {
            $this->assertClientAccess($request, (int) $data['client_id']);
        }
        $legacyPayload = ! isset($data['definition']);
        $definition = $data['definition'] ?? ['nodes' => $data['steps'] ?? [], 'edges' => $data['trigger']['edges'] ?? []];
        $validator = app(WorkflowDefinitionService::class);
        $validation = $validator->validate($definition);
        if (! $legacyPayload) abort_if(! $validation['valid'], 422, implode(' ', $validation['errors']));
        $workflow = DB::transaction(function () use ($request, $data, $definition, $validator) {
            $workflow = AutomationWorkflow::create(['client_id' => $data['client_id'] ?? null, 'name' => $data['name'], 'description' => $data['description'] ?? null, 'trigger' => ['event' => $data['trigger']['event'] ?? ($definition['trigger']['event'] ?? null), 'edges' => $definition['edges'] ?? []], 'steps' => $definition['nodes'] ?? [], 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'status' => isset($data['definition']) ? 'draft' : 'active']);
            $workflow->versions()->create(['version' => 1, 'definition' => $definition, 'status' => 'draft', 'created_by' => $request->user()->id]);
            return $workflow;
        });
        return response()->json(['data' => $workflow->load('versions'), 'validation' => $validation], 201);
    }

    public function showAutomation(Request $request, int $id)
    {
        $this->permission($request, 'automation.view');
        return response()->json(['data' => $this->findAutomation($request, $id)->load(['versions' => fn ($query) => $query->latest('version'), 'executions' => fn ($query) => $query->latest()->limit(10)])]);
    }

    public function updateAutomation(Request $request, int $id)
    {
        $this->permission($request, 'automation.update');
        $workflow = $this->findAutomation($request, $id);
        abort_if($workflow->status === 'archived', 422, 'Archived workflows cannot be edited.');
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:160'], 'description' => ['nullable', 'string'], 'definition' => ['required', 'array']]);
        $validation = app(WorkflowDefinitionService::class)->validate($data['definition']);
        abort_if(! $validation['valid'], 422, implode(' ', $validation['errors']));
        $workflow->fill(['name' => $data['name'] ?? $workflow->name, 'description' => $data['description'] ?? $workflow->description, 'status' => $workflow->status === 'active' ? 'draft' : $workflow->status]);
        $workflow->save();
        app(WorkflowDefinitionService::class)->saveVersion($workflow, $data['definition'], $request->user()->id);
        return response()->json(['data' => $workflow->fresh()->load('versions'), 'validation' => $validation]);
    }

    public function duplicateAutomation(Request $request, int $id)
    {
        $this->permission($request, 'automation.create');
        $source = $this->findAutomation($request, $id)->load(['versions' => fn ($query) => $query->latest('version')]);
        $copy = $source->replicate(['id', 'created_at', 'updated_at', 'published_at', 'paused_at', 'archived_at']);
        $copy->fill(['name' => $source->name.' (copy)', 'status' => 'draft', 'version' => 1, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
        $copy->save();
        $copy->versions()->create(['version' => 1, 'definition' => $source->versions->first()?->definition ?: app(WorkflowDefinitionService::class)->definition($source), 'status' => 'draft', 'created_by' => $request->user()->id]);
        return response()->json(['data' => $copy->fresh()->load('versions')], 201);
    }

    public function validateAutomation(Request $request, int $id)
    {
        $this->permission($request, 'automation.view');
        $workflow = $this->findAutomation($request, $id);
        $result = app(WorkflowDefinitionService::class)->validate(app(WorkflowDefinitionService::class)->definition($workflow));
        $workflow->update(['last_validated_at' => now()]);
        return response()->json(['data' => $result]);
    }

    public function changeAutomationStatus(Request $request, int $id, string $status)
    {
        $permission = $status === 'active' ? 'automation.publish' : 'automation.update';
        $this->permission($request, $permission);
        abort_unless(in_array($status, ['active', 'paused', 'archived'], true), 422);
        $workflow = $this->findAutomation($request, $id);
        if ($status === 'active') {
            $result = app(WorkflowDefinitionService::class)->validate(app(WorkflowDefinitionService::class)->definition($workflow));
            abort_if(! $result['valid'], 422, implode(' ', $result['errors']));
            $workflow->versions()->where('version', $workflow->version)->update(['status' => 'published']);
            $workflow->update(['status' => 'active', 'published_at' => $workflow->published_at ?: now(), 'paused_at' => null, 'archived_at' => null]);
        } else {
            $workflow->update(['status' => $status, $status === 'paused' ? 'paused_at' : 'archived_at' => now()]);
        }
        return response()->json(['data' => $workflow->fresh()]);
    }

    public function executeAutomation(Request $request, int $id)
    {
        $this->permission($request, 'marketing.automation.execute');
        $workflow = $this->findAutomation($request, $id);
        abort_if($workflow->status !== 'active', 422, 'Only active workflows can be executed.');
        $key = $request->header('Idempotency-Key') ?: $request->input('idempotency_key');
        abort_unless($key, 422, 'An Idempotency-Key is required.');
        $existing = AutomationExecution::where('idempotency_key', $key)->first();
        if ($existing) {
            return response()->json(['data' => $existing, 'duplicate' => true]);
        }

        $execution = $workflow->executions()->create(['idempotency_key' => $key, 'context' => $request->input('context', []), 'status' => 'pending', 'workflow_version' => $workflow->version]);
        RunAutomationWorkflow::dispatch($execution->id);
        return response()->json(['data' => $execution], 202);
    }

    public function automationRuns(Request $request, int $id)
    {
        $this->permission($request, 'automation.view');
        $workflow = $this->findAutomation($request, $id);
        return response()->json(['data' => $workflow->executions()->with('steps')->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function cancelAutomationRun(Request $request, int $runId)
    {
        $this->permission($request, 'automation.execute');
        $run = AutomationExecution::whereHas('workflow', fn (Builder $query) => $this->scopeAutomationQuery($query, $request))->findOrFail($runId);
        abort_if(in_array($run->status, ['completed', 'failed', 'cancelled'], true), 422, 'This run cannot be cancelled.');
        $run->update(['status' => 'cancelled', 'finished_at' => now()]);
        return response()->json(['data' => $run]);
    }

    public function reports(Request $request)
    {
        return response()->json(['data' => MarketingReport::with(['client', 'campaign'])->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function storeReport(Request $request)
    {
        $this->permission($request, 'marketing.reports.manage');
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'report_type' => ['required', 'string', 'max:100'], 'title' => ['required', 'string', 'max:255'], 'period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start'], 'data_sources' => ['nullable', 'array'], 'snapshot' => ['nullable', 'array']]);

        return response()->json(['data' => MarketingReport::create($data + ['created_by' => $request->user()->id])], 201);
    }

    public function publishReport(Request $request, int $id)
    {
        $this->permission($request, 'marketing.reports.publish');
        $report = MarketingReport::findOrFail($id);
        abort_unless($report->status === 'approved', 422, 'Only approved reports can be published.');
        $report->update(['status' => 'published', 'published_at' => now()]);

        return response()->json(['data' => $report]);
    }

    public function settings(Request $request)
    {
        $this->permission($request, 'marketing.settings.read');

        return response()->json(['data' => MarketingSetting::orderBy('key')->get()]);
    }

    public function updateSetting(Request $request, string $key)
    {
        $this->permission($request, 'marketing.settings.manage');
        $data = $request->validate(['value' => ['required', 'array']]);
        $setting = MarketingSetting::updateOrCreate(['key' => $key], ['value' => $data['value'], 'updated_by' => $request->user()->id]);
        $this->audit($request, 'marketing.setting.updated', MarketingSetting::class, $setting->id, ['key' => $key]);

        return response()->json(['data' => $setting]);
    }

    public function webhook(Request $request, string $provider)
    {
        $signature = (string) $request->header('X-Marketing-Signature');
        $secret = (string) config('services.marketing_webhooks.secret', env('MARKETING_WEBHOOK_SECRET', ''));
        abort_if($secret === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature), 401, 'Invalid provider webhook signature.');
        $data = $request->validate(['event_id' => ['required', 'string', 'max:255'], 'event_type' => ['nullable', 'string', 'max:120'], 'payload' => ['required', 'array']]);
        $event = ProviderWebhookEvent::firstOrCreate(['provider' => $provider, 'event_id' => $data['event_id']], ['event_type' => $data['event_type'] ?? null, 'payload' => $data['payload'], 'status' => 'received']);

        return response()->json(['data' => $event, 'duplicate' => ! $event->wasRecentlyCreated]);
    }

    private function campaignQuery(Request $request): Builder
    {
        $query = MarketingCampaign::query();
        $user = $request->user();
        if (! $user->hasPermission('marketing.view_all')) {
            $query->where(fn (Builder $builder) => $builder->where('campaign_manager_id', $user->id)->orWhereHas('members', fn (Builder $members) => $members->where('user_id', $user->id)));
        }

        return $query->when($request->query('client_id'), fn (Builder $builder, $id) => $builder->where('client_id', (int) $id))->when($request->query('project_id'), fn (Builder $builder, $id) => $builder->where('project_id', (int) $id))->when($request->query('status'), fn (Builder $builder, $status) => $builder->where('status', $status))->when($request->query('campaign_type'), fn (Builder $builder, $type) => $builder->where('campaign_type', $type))->when($request->query('currency'), fn (Builder $builder, $currency) => $builder->where('currency', strtoupper($currency)));
    }

    private function findCampaign(Request $request, int $id): MarketingCampaign
    {
        return $this->campaignQuery($request)->findOrFail($id);
    }

    private function canAccessCampaign(Request $request, MarketingCampaign $campaign): bool
    {
        return $this->campaignQuery($request)->whereKey($campaign->id)->exists();
    }

    private function findAccessibleProject(Request $request, int $id): Project
    {
        if ($request->user()->hasPermission('projects.view_all') || $request->user()->hasPermission('projects.manage')) {
            return Project::findOrFail($id);
        }

        return Project::whereKey($id)->where(fn (Builder $query) => $query->where('project_manager_id', $request->user()->id)->orWhere('owner_id', $request->user()->id)->orWhereHas('members', fn (Builder $members) => $members->where('user_id', $request->user()->id)->where('status', 'active')))->firstOrFail();
    }

    private function applyClientScope(Builder $query, Request $request): void
    {
        if (! $request->user()->hasPermission('marketing.view_all')) {
            $query->where('client_id', $request->user()->client_id ?? -1);
        }
    }

    private function automationQuery(Request $request): Builder
    {
        $query = AutomationWorkflow::query();
        $this->scopeAutomationQuery($query, $request);

        return $query;
    }

    private function scopeAutomationQuery(Builder $query, Request $request): void
    {
        if ($request->user()->hasPermission('marketing.view_all')) {
            if ($request->query('client_id')) {
                $query->where('client_id', (int) $request->query('client_id'));
            }

            return;
        }

        $clientIds = $this->accessibleClientIds($request);
        $query->whereIn('client_id', $clientIds ?: [-1]);
    }

    private function findAutomation(Request $request, int $id): AutomationWorkflow
    {
        return $this->automationQuery($request)->whereKey($id)->firstOrFail();
    }

    private function assertClientAccess(Request $request, int $clientId): void
    {
        if (! $request->user()->hasPermission('marketing.view_all')) {
            abort_unless(in_array($clientId, $this->accessibleClientIds($request), true), 404);
        }
    }

    /** @return array<int, int> */
    private function accessibleClientIds(Request $request): array
    {
        $ids = ClientMembership::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['active', 'verified'])
            ->pluck('client_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $linked = Client::query()->where('user_id', $request->user()->id)->value('id');
        if ($linked !== null) $ids[] = (int) $linked;

        return array_values(array_unique($ids));
    }

    private function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to perform this marketing action.');
    }

    private function activity(MarketingCampaign $campaign, Request $request, string $type, string $description, array $properties = []): void
    {
        CampaignActivity::create(['campaign_id' => $campaign->id, 'actor_id' => $request->user()->id, 'event_type' => $type, 'description' => $description, 'properties' => $properties]);
        $this->audit($request, $type, MarketingCampaign::class, $campaign->id, $properties);
    }

    private function audit(Request $request, string $action, ?string $type = null, ?int $id = null, array $metadata = []): void
    {
        AuditLog::create(['user_id' => $request->user()?->id, 'auditable_type' => $type, 'auditable_id' => $id, 'action' => $action, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => $metadata]);
    }

    private function assertSafeExternalUrl(string $url): void
    {
        $host = parse_url($url, PHP_URL_HOST);
        abort_unless(is_string($host) && ! in_array(strtolower($host), ['localhost', 'localhost.localdomain'], true) && ! str_ends_with(strtolower($host), '.local'), 422, 'Private or local audit targets are not allowed.');
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            abort_if(! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE), 422, 'Private or reserved audit targets are not allowed.');
        }
    }
}
