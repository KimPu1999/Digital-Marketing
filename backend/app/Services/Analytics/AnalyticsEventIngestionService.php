<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSource;
use App\Models\CustomerTouchpoint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsEventIngestionService
{
    private const EVENTS = ['page_view', 'session_start', 'engaged_session', 'button_click', 'form_started', 'form_submitted', 'lead_created', 'signup_completed', 'product_view', 'add_to_cart', 'begin_checkout', 'purchase', 'file_download', 'video_engagement', 'custom_event'];

    public function ingest(Request $request): AnalyticsEvent
    {
        $data = $request->validate([
            'tracking_id' => ['required', 'string', 'max:120'], 'event_id' => ['required', 'string', 'max:120'],
            'event_name' => ['required', 'in:'.implode(',', self::EVENTS)], 'visitor_id' => ['nullable', 'string', 'max:120'],
            'session_id' => ['nullable', 'string', 'max:120'], 'occurred_at' => ['nullable', 'date'], 'page_url' => ['nullable', 'url:http,https', 'max:2000'],
            'referrer' => ['nullable', 'url:http,https', 'max:2000'], 'utm' => ['nullable', 'array'], 'device_category' => ['nullable', 'in:desktop,tablet,mobile,unknown'],
            'country' => ['nullable', 'string', 'size:2'], 'consent_status' => ['required', 'in:accepted,declined,unknown'], 'properties' => ['nullable', 'array', 'max:30'],
        ]);
        abort_if($data['consent_status'] === 'declined', 422, 'Analytics consent is required for event collection.');
        $source = AnalyticsSource::where('public_tracking_id', $data['tracking_id'])->where('status', 'active')->firstOrFail();
        $host = parse_url((string) ($data['page_url'] ?? ''), PHP_URL_HOST);
        if ($host && $source->authorized_domains && ! in_array($host, $source->authorized_domains, true)) abort(403, 'This domain is not authorized for analytics collection.');
        $utm = is_array($data['utm'] ?? null) ? $data['utm'] : [];
        return DB::transaction(function () use ($data, $source, $utm) {
            $event = AnalyticsEvent::firstOrCreate(['analytics_source_id' => $source->id, 'event_id' => $data['event_id']], [
                'client_id' => $source->client_id ?? null, 'event_name' => $data['event_name'], 'visitor_id' => $data['visitor_id'] ?? null, 'session_id' => $data['session_id'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(), 'page_url' => $data['page_url'] ?? null, 'referrer' => $data['referrer'] ?? null,
                'utm_source' => $utm['source'] ?? null, 'utm_medium' => $utm['medium'] ?? null, 'utm_campaign' => $utm['campaign'] ?? null, 'utm_content' => $utm['content'] ?? null, 'utm_term' => $utm['term'] ?? null, 'utm_id' => $utm['id'] ?? null,
                'device_category' => $data['device_category'] ?? 'unknown', 'country' => isset($data['country']) ? strtoupper($data['country']) : null, 'consent_status' => $data['consent_status'], 'properties' => $data['properties'] ?? null,
            ]);
            if ($event->wasRecentlyCreated && ($data['utm']['source'] ?? null || $data['referrer'] ?? null)) {
                CustomerTouchpoint::create(['client_id' => $source->client_id ?? null, 'analytics_event_id' => $event->id, 'visitor_id' => $event->visitor_id, 'session_id' => $event->session_id, 'channel' => $this->channel($event->utm_medium, $event->utm_source, $event->referrer), 'source' => $event->utm_source ?: $event->referrer, 'campaign' => $event->utm_campaign, 'occurred_at' => $event->occurred_at, 'metadata' => ['event_name' => $event->event_name]]);
            }
            return $event;
        });
    }

    private function channel(?string $medium, ?string $source, ?string $referrer): string
    {
        $medium = strtolower((string) $medium); $source = strtolower((string) $source);
        if (in_array($medium, ['cpc', 'ppc', 'paid_search'], true)) return 'paid_search';
        if (in_array($medium, ['paid_social', 'social_paid'], true)) return 'paid_social';
        if ($medium === 'email') return 'email';
        if ($medium === 'affiliate') return 'affiliate';
        if ($medium === 'organic') return 'organic_search';
        if (str_contains($source, 'facebook') || str_contains($source, 'instagram') || str_contains($source, 'linkedin') || str_contains($source, 'tiktok')) return 'organic_social';
        return $referrer ? 'referral' : 'direct';
    }
}
