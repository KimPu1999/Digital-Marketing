<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsQualityIssue;
use App\Models\AnalyticsSource;
use App\Models\AuditLog;
use App\Models\BiDashboard;
use App\Models\BiDashboardWidget;
use App\Models\BiDashboardVersion;
use App\Models\BiReportDefinition;
use App\Models\BiReportRun;
use App\Models\KpiDefinition;
use App\Models\KpiTarget;
use App\Services\BusinessIntelligenceService;
use App\Models\AttributionModel;
use App\Models\ConversionEvent;
use App\Services\Analytics\AttributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminBusinessIntelligenceController extends Controller
{
    public function __construct(private readonly BusinessIntelligenceService $bi) {}

    public function dashboard(Request $request)
    {
        return response()->json(['data' => $this->bi->dashboard($request)]);
    }

    public function section(Request $request, string $section)
    {
        abort_unless(in_array($section, ['business', 'website', 'customers', 'leads', 'sales', 'funnels', 'projects', 'tasks', 'team', 'marketing', 'seo', 'social-media', 'advertising', 'email', 'finance', 'subscriptions', 'support'], true), 404);

        return response()->json(['data' => $this->bi->section($section, $request)]);
    }

    public function kpis(Request $request)
    {
        $this->syncDefinitions();
        $definitions = KpiDefinition::query()->where('is_active', true)->with('targets')->orderBy('name')->get();

        return response()->json(['data' => ['definitions' => $definitions, 'registry' => $this->bi->metricRegistry()]]);
    }

    public function storeTarget(Request $request)
    {
        $data = $request->validate(['kpi_key' => ['required', 'string'], 'target_value' => ['required', 'numeric'], 'period_type' => ['required', 'in:monthly,quarterly,annual'], 'period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start'], 'department' => ['nullable', 'string', 'max:120'], 'responsible_user_id' => ['nullable', 'exists:users,id']]);
        $this->syncDefinitions();
        $definition = KpiDefinition::where('key', $data['kpi_key'])->firstOrFail();
        $target = KpiTarget::create(['kpi_definition_id' => $definition->id, 'target_value' => $data['target_value'], 'period_type' => $data['period_type'], 'period_start' => $data['period_start'], 'period_end' => $data['period_end'], 'department' => $data['department'] ?? null, 'responsible_user_id' => $data['responsible_user_id'] ?? null, 'status' => 'active']);
        $this->audit($request, 'analytics.kpi_target.created', $target, ['kpi_key' => $definition->key]);

        return response()->json(['data' => $target->load('kpiDefinition')], 201);
    }

    public function dashboards(Request $request)
    {
        $query = BiDashboard::query()->with('widgets')->whereNull('archived_at')->where(function ($q) use ($request): void {
            $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared');
        })->latest();

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeDashboard(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'], 'visibility' => ['required', 'in:private,shared'], 'is_default' => ['sometimes', 'boolean'], 'template_id' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', 'string', 'max:80'], 'workspace' => ['nullable', 'string', 'max:120'], 'tags' => ['nullable', 'array', 'max:20'], 'tags.*' => ['string', 'max:40']]);
        $dashboard = DB::transaction(function () use ($request, $data): BiDashboard {
            if (($data['is_default'] ?? false) === true) {
                BiDashboard::where('owner_id', $request->user()->id)->update(['is_default' => false]);
            }

            return BiDashboard::create($data + ['owner_id' => $request->user()->id, 'status' => 'draft', 'version' => 1]);
        });
        $this->audit($request, 'analytics.dashboard.created', $dashboard);

        return response()->json(['data' => $dashboard->load('widgets')], 201);
    }

    public function showDashboard(Request $request, int $id)
    {
        return response()->json(['data' => $this->dashboardForUser($request, $id)->load('widgets')]);
    }

    public function updateDashboard(Request $request, int $id)
    {
        $dashboard = $this->dashboardForUser($request, $id, true);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'], 'visibility' => ['sometimes', 'in:private,shared'], 'is_default' => ['sometimes', 'boolean'], 'is_favorite' => ['sometimes', 'boolean'], 'category' => ['nullable', 'string', 'max:80'], 'workspace' => ['nullable', 'string', 'max:120'], 'tags' => ['nullable', 'array', 'max:20'], 'tags.*' => ['string', 'max:40'], 'archived_at' => ['nullable', 'date']]);
        if (($data['is_default'] ?? false) === true) {
            BiDashboard::where('owner_id', $request->user()->id)->where('id', '!=', $dashboard->id)->update(['is_default' => false]);
        }
        $dashboard->update($data);
        $this->audit($request, 'analytics.dashboard.updated', $dashboard);

        return response()->json(['data' => $dashboard->fresh('widgets')]);
    }

    public function duplicateDashboard(Request $request, int $id)
    {
        $source = $this->dashboardForUser($request, $id);
        $copy = DB::transaction(function () use ($request, $source): BiDashboard {
            $copy = $source->replicate(['is_default', 'is_favorite', 'status', 'published_at', 'version']);
            $copy->name = $source->name.' copy'; $copy->owner_id = $request->user()->id; $copy->visibility = 'private'; $copy->status = 'draft'; $copy->version = 1; $copy->save();
            foreach ($source->widgets as $widget) $copy->widgets()->create($widget->only(['widget_type', 'title', 'metric_key', 'dimension', 'filters', 'layout', 'sort_order']));
            return $copy;
        });
        $this->audit($request, 'analytics.dashboard.duplicated', $copy, ['source_id' => $source->id]);
        return response()->json(['data' => $copy->load('widgets')], 201);
    }

    public function updateLayout(Request $request, int $id)
    {
        $dashboard = $this->dashboardForUser($request, $id, true);
        $data = $request->validate(['version' => ['nullable', 'integer', 'min:1'], 'widgets' => ['required', 'array', 'max:100'], 'widgets.*.id' => ['required', 'integer'], 'widgets.*.layout' => ['required', 'array'], 'widgets.*.layout.x' => ['required', 'integer', 'min:0', 'max:11'], 'widgets.*.layout.y' => ['required', 'integer', 'min:0', 'max:999'], 'widgets.*.layout.w' => ['required', 'integer', 'min:1', 'max:12'], 'widgets.*.layout.h' => ['required', 'integer', 'min:1', 'max:30']]);
        abort_if(isset($data['version']) && $data['version'] !== $dashboard->version, 409, 'This dashboard changed since it was opened. Reload before saving layout changes.');
        $widgets = $dashboard->widgets()->get()->keyBy('id');
        foreach ($data['widgets'] as $item) { abort_unless(isset($widgets[$item['id']]), 422, 'The layout contains an invalid widget.'); $layout = $item['layout']; abort_if($layout['x'] + $layout['w'] > 12, 422, 'A widget exceeds the desktop grid.'); $widgets[$item['id']]->update(['layout' => $layout]); }
        $dashboard->increment('version');
        return response()->json(['data' => $dashboard->fresh('widgets')]);
    }

    public function publishDashboard(Request $request, int $id)
    {
        $dashboard = $this->dashboardForUser($request, $id, true);
        abort_if($dashboard->widgets()->count() === 0, 422, 'Add at least one widget before publishing this dashboard.');
        $dashboard->update(['status' => 'published', 'published_at' => now()]);
        BiDashboardVersion::create(['dashboard_id' => $dashboard->id, 'version' => $dashboard->version, 'status' => 'published', 'configuration' => ['widgets' => $dashboard->widgets()->get()->toArray()], 'created_by' => $request->user()->id, 'published_at' => now()]);
        $this->audit($request, 'analytics.dashboard.published', $dashboard);
        return response()->json(['data' => $dashboard->fresh('widgets')]);
    }

    public function versions(Request $request, int $id)
    { return response()->json(['data' => BiDashboardVersion::where('dashboard_id', $this->dashboardForUser($request, $id)->id)->latest('version')->paginate($this->perPage($request))]); }

    public function restoreDashboard(Request $request, int $id)
    {
        $dashboard = BiDashboard::whereKey($id)->where('owner_id', $request->user()->id)->firstOrFail();
        $dashboard->update(['archived_at' => null, 'status' => $dashboard->status ?: 'draft']);
        return response()->json(['data' => $dashboard->fresh('widgets')]);
    }

    public function storeWidget(Request $request, int $id)
    {
        $dashboard = $this->dashboardForUser($request, $id, true);
        $data = $request->validate(['widget_type' => ['required', 'in:kpi,line,area,bar,donut,table,funnel,comparison,text'], 'title' => ['required', 'string', 'max:160'], 'metric_key' => ['required', 'string'], 'dimension' => ['nullable', 'string', 'max:80'], 'filters' => ['nullable', 'array'], 'layout' => ['nullable', 'array'], 'sort_order' => ['nullable', 'integer', 'min:0']]);
        abort_unless(array_key_exists($data['metric_key'], $this->bi->metricRegistry()), 422, 'The selected metric is not in the approved KPI registry.');
        $widget = $dashboard->widgets()->create($data + ['sort_order' => $data['sort_order'] ?? 0]);
        $this->audit($request, 'analytics.dashboard_widget.created', $widget);

        return response()->json(['data' => $widget], 201);
    }

    public function updateWidget(Request $request, int $id)
    {
        $widget = BiDashboardWidget::query()->whereHas('dashboard', fn ($q) => $q->where('owner_id', $request->user()->id))->findOrFail($id);
        $data = $request->validate(['widget_type' => ['sometimes', 'in:kpi,line,area,bar,donut,table,funnel,comparison,text'], 'title' => ['sometimes', 'string', 'max:160'], 'metric_key' => ['sometimes', 'string'], 'dimension' => ['nullable', 'string', 'max:80'], 'filters' => ['nullable', 'array'], 'layout' => ['nullable', 'array'], 'sort_order' => ['nullable', 'integer', 'min:0']]);
        if (isset($data['metric_key'])) {
            abort_unless(array_key_exists($data['metric_key'], $this->bi->metricRegistry()), 422, 'The selected metric is not in the approved KPI registry.');
        }
        $widget->update($data);
        $this->audit($request, 'analytics.dashboard_widget.updated', $widget);

        return response()->json(['data' => $widget->fresh()]);
    }

    public function destroyWidget(Request $request, int $id)
    {
        $widget = BiDashboardWidget::query()->whereHas('dashboard', fn ($q) => $q->where('owner_id', $request->user()->id))->findOrFail($id);
        $widget->delete();
        $this->audit($request, 'analytics.dashboard_widget.deleted', $widget);

        return response()->json(['message' => 'Dashboard widget removed.']);
    }

    public function reports(Request $request)
    {
        $query = BiReportDefinition::query()->whereNull('archived_at')->where(function ($q) use ($request): void {
            $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared');
        })->withCount('runs')->latest();

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeReport(Request $request)
    {
        $data = $this->reportData($request);
        $report = BiReportDefinition::create($data + ['owner_id' => $request->user()->id, 'version' => 1, 'status' => 'draft']);
        $this->audit($request, 'analytics.report.created', $report);

        return response()->json(['data' => $report], 201);
    }

    public function showReport(Request $request, int $id)
    {
        return response()->json(['data' => $this->reportForUser($request, $id)->load('runs')]);
    }

    public function updateReport(Request $request, int $id)
    {
        $report = $this->reportForUser($request, $id, true);
        $data = $this->reportData($request, true);
        $report->update($data + ['version' => $report->version + 1]);
        $this->audit($request, 'analytics.report.updated', $report);

        return response()->json(['data' => $report->fresh()]);
    }

    public function previewReport(Request $request, int $id)
    {
        $report = $this->reportForUser($request, $id);

        return response()->json(['data' => $this->bi->reportPreview($report->configuration, $this->reportRequest($request, $report->configuration))]);
    }

    public function generateReport(Request $request, int $id)
    {
        $report = $this->reportForUser($request, $id);
        $run = BiReportRun::create(['report_definition_id' => $report->id, 'requested_by' => $request->user()->id, 'status' => 'processing', 'format' => $request->string('format', 'json')->toString(), 'started_at' => now()]);
        try {
            $result = $this->bi->reportPreview($report->configuration, $this->reportRequest($request, $report->configuration));
            $run->update(['status' => 'completed', 'result' => $result, 'completed_at' => now(), 'expires_at' => now()->addDays(7)]);
        } catch (\Throwable $exception) {
            $run->update(['status' => 'failed', 'error_message' => Str::limit($exception->getMessage(), 1000), 'completed_at' => now()]);
            throw $exception;
        }
        $this->audit($request, 'analytics.report.generated', $run, ['report_id' => $report->id]);

        return response()->json(['data' => $run->fresh()]);
    }

    public function reportRuns(Request $request)
    {
        return response()->json(['data' => BiReportRun::where('requested_by', $request->user()->id)->with('reportDefinition:id,name')->latest()->paginate($this->perPage($request))]);
    }

    public function exportReport(Request $request, int $id)
    {
        $report = $this->reportForUser($request, $id);
        $format = $request->string('format', 'csv')->toString();
        abort_unless($format === 'csv', 422, 'Only CSV export is currently enabled for this local installation.');
        $preview = $this->bi->reportPreview($report->configuration, $this->reportRequest($request, $report->configuration));
        $rows = [['metric', 'value', 'previous', 'change_percent', 'available']];
        foreach ($preview['kpis'] as $key => $metric) {
            $rows[] = [$key, $this->csvValue($metric['value']), $this->csvValue($metric['previous']), $metric['change'] ?? '', $metric['available'] ? 'yes' : 'no'];
        }
        $this->audit($request, 'analytics.report.exported', $report, ['format' => $format]);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            } fclose($handle);
        }, Str::slug($report->name).'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sources(Request $request)
    {
        foreach ([['key' => 'crm', 'name' => 'Internal CRM', 'source_type' => 'internal'], ['key' => 'projects', 'name' => 'Internal Projects', 'source_type' => 'internal'], ['key' => 'finance', 'name' => 'Internal Finance', 'source_type' => 'internal'], ['key' => 'marketing', 'name' => 'Marketing Workspace', 'source_type' => 'internal'], ['key' => 'support', 'name' => 'Client Support', 'source_type' => 'internal']] as $source) {
            AnalyticsSource::firstOrCreate(['key' => $source['key']], $source + ['status' => 'active']);
        }
        $sources = AnalyticsSource::query()->latest('name')->get();
        $integrations = DB::table('marketing_integrations')->select(['provider', 'status', 'last_synced_at', 'connection_error'])->orderBy('provider')->get();

        return response()->json(['data' => ['sources' => $sources, 'marketing_integrations' => $integrations]]);
    }

    public function quality(Request $request)
    {
        return response()->json(['data' => ['issues' => AnalyticsQualityIssue::latest('detected_at')->paginate($this->perPage($request)), 'open_count' => AnalyticsQualityIssue::where('status', 'open')->count(), 'checks' => ['internal_records' => 'available', 'external_integrations' => DB::table('marketing_integrations')->where('status', 'connected')->count()]]]);
    }

    public function createTrackingKey(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'authorized_domains' => ['nullable', 'array', 'max:20'], 'authorized_domains.*' => ['string', 'max:255']]);
        $source = AnalyticsSource::create(['key' => 'website-'.str()->lower(str()->random(10)), 'name' => $data['name'], 'source_type' => 'website', 'status' => 'active', 'client_id' => $data['client_id'] ?? null, 'public_tracking_id' => 'trk_'.str()->lower(str()->random(24)), 'authorized_domains' => $data['authorized_domains'] ?? null]);
        $this->audit($request, 'analytics.tracking_key.created', $source);
        return response()->json(['data' => $source], 201);
    }

    public function attributionModels(Request $request)
    {
        $query = AttributionModel::where('is_active', true)->when($request->filled('client_id'), fn ($q) => $q->where(function ($inner) use ($request) { $inner->whereNull('client_id')->orWhere('client_id', $request->integer('client_id')); }));
        return response()->json(['data' => $query->latest()->paginate($this->perPage($request))]);
    }

    public function storeAttributionModel(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'model_type' => ['required', 'in:first_touch,last_touch,last_non_direct,linear,position_based,time_decay'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'configuration' => ['nullable', 'array']]);
        if ($data['model_type'] === 'position_based') { $first = (float) ($data['configuration']['first_weight'] ?? .4); $last = (float) ($data['configuration']['last_weight'] ?? .4); abort_if($first < 0 || $last < 0 || $first + $last > 1, 422, 'Position weights must total no more than 100%.'); }
        return response()->json(['data' => AttributionModel::create($data + ['created_by' => $request->user()->id])], 201);
    }

    public function calculateAttribution(Request $request, AttributionService $attribution)
    {
        $data = $request->validate(['conversion_event_id' => ['required', 'integer', 'exists:conversion_events,id'], 'attribution_model_id' => ['required', 'integer', 'exists:attribution_models,id']]);
        $conversion = ConversionEvent::findOrFail($data['conversion_event_id']); $model = AttributionModel::findOrFail($data['attribution_model_id']);
        return response()->json(['data' => $attribution->calculate($conversion, $model)]);
    }

    public function templates()
    {
        $registry = array_keys($this->bi->metricRegistry());

        return response()->json(['data' => collect([['key' => 'executive', 'name' => 'Executive Overview', 'metrics' => $registry], ['key' => 'sales', 'name' => 'Sales Manager', 'metrics' => ['active_clients', 'new_clients', 'qualified_leads', 'won_opportunities', 'lead_conversion_rate']], ['key' => 'finance', 'name' => 'Finance Manager', 'metrics' => ['invoiced_sales', 'confirmed_payments', 'outstanding_receivables', 'cash_expenses']], ['key' => 'client-performance', 'name' => 'Client Performance', 'metrics' => ['active_projects', 'active_campaigns', 'marketing_spend']]])->values()]);
    }

    private function syncDefinitions(): void
    {
        foreach ($this->bi->metricRegistry() as $key => $definition) {
            KpiDefinition::updateOrCreate(['key' => $key], $definition + ['is_active' => true]);
        }
    }

    private function dashboardForUser(Request $request, int $id, bool $ownerOnly = false): BiDashboard
    {
        $query = BiDashboard::query()->whereKey($id)->whereNull('archived_at');
        if ($ownerOnly) {
            $query->where('owner_id', $request->user()->id);
        } else {
            $query->where(fn ($q) => $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared'));
        }

        return $query->firstOrFail();
    }

    private function reportForUser(Request $request, int $id, bool $ownerOnly = false): BiReportDefinition
    {
        $query = BiReportDefinition::query()->whereKey($id)->whereNull('archived_at');
        if ($ownerOnly) {
            $query->where('owner_id', $request->user()->id);
        } else {
            $query->where(fn ($q) => $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared'));
        }

        return $query->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function reportData(Request $request, bool $partial = false): array
    {
        $rules = ['name' => [$partial ? 'sometimes' : 'required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:3000'], 'visibility' => ['sometimes', 'in:private,shared'], 'configuration' => [$partial ? 'sometimes' : 'required', 'array'], 'configuration.metrics' => ['required_with:configuration', 'array', 'min:1'], 'configuration.metrics.*' => ['string'], 'configuration.dimensions' => ['nullable', 'array'], 'configuration.filters' => ['nullable', 'array'], 'configuration.chart_type' => ['nullable', 'in:table,line,bar,area,donut,funnel,kpi']];
        $data = $request->validate($rules);
        if (isset($data['configuration']['metrics'])) {
            abort_if(array_diff($data['configuration']['metrics'], array_keys($this->bi->metricRegistry())), 422, 'The report contains unsupported metrics.');
        }

        return $data;
    }

    private function reportRequest(Request $request, array $configuration): Request
    {
        $filters = is_array($configuration['filters'] ?? null) ? $configuration['filters'] : [];
        foreach (['from', 'to', 'currency', 'client_id'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->input($key);
            }
        }

        return Request::create($request->url(), 'GET', $filters);
    }

    private function csvValue(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)->map(fn ($amount, $currency) => $currency.' '.$amount)->implode(' | ');
        }

        return $value === null ? '' : (string) $value;
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 1), 100);
    }

    private function audit(Request $request, string $action, object $resource, array $metadata = []): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => $resource::class, 'auditable_id' => $resource->getKey(), 'action' => $action, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => $metadata]);
    }
}
