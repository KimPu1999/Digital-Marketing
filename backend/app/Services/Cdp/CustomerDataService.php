<?php

namespace App\Services\Cdp;

use App\Models\CdpDataSource;
use App\Models\CustomerConsent;
use App\Models\CustomerEvent;
use App\Models\CustomerIdentifier;
use App\Models\CustomerProfile;
use Illuminate\Support\Str;
use RuntimeException;

final class CustomerDataService
{
    public function ingest(array $data): CustomerEvent
    {
        if (($data['consent_status'] ?? 'unknown') === 'declined') throw new RuntimeException('The customer declined collection for this event.');
        $source = CdpDataSource::where('id', $data['cdp_data_source_id'] ?? null)->where('status', 'active')->first();
        if (! $source) throw new RuntimeException('The data source is not active.');
        if ($source->allowed_event_types && ! in_array($data['event_name'], $source->allowed_event_types, true)) throw new RuntimeException('This event type is not enabled for the data source.');
        $event = CustomerEvent::where('source', $data['source'])->where('event_id', $data['event_id'])->first();
        if ($event) return $event;
        $profile = $this->resolveProfile($data, $source->client_id);
        $event = CustomerEvent::create(['client_id' => $source->client_id, 'customer_profile_id' => $profile?->id, 'cdp_data_source_id' => $source->id, 'event_id' => $data['event_id'], 'event_name' => $data['event_name'], 'source' => $data['source'], 'consent_status' => $data['consent_status'] ?? 'unknown', 'occurred_at' => $data['occurred_at'] ?? now(), 'properties' => $data['properties'] ?? null, 'processed_at' => now()]);
        if ($profile) $profile->update(['last_seen_at' => $event->occurred_at]);
        return $event;
    }

    public function resolveProfile(array $data, ?int $clientId): ?CustomerProfile
    {
        $identifiers = [];
        if (! empty($data['email'])) $identifiers['email'] = $this->normalizeEmail($data['email']);
        if (! empty($data['phone'])) $identifiers['phone'] = $this->normalizePhone($data['phone']);
        $profile = null;
        foreach ($identifiers as $type => $value) {
            $profile = CustomerProfile::where('client_id', $clientId)->whereHas('identifiers', fn ($query) => $query->where('identifier_type', $type)->where('normalized_value', $value))->first();
            if ($profile) break;
        }
        if (! $profile && $identifiers !== []) {
            $profile = CustomerProfile::create(['client_id' => $clientId, 'full_name' => $data['full_name'] ?? null, 'email' => $identifiers['email'] ?? null, 'phone' => $identifiers['phone'] ?? null, 'attributes' => $data['attributes'] ?? [], 'provenance' => ['created' => $data['source'] ?? 'unknown'], 'first_seen_at' => now(), 'last_seen_at' => now()]);
        }
        if (! $profile) return null;
        foreach ($identifiers as $type => $value) $profile->identifiers()->firstOrCreate(['identifier_type' => $type, 'normalized_value' => $value], ['source' => $data['source'] ?? null, 'is_verified' => (bool) ($data[$type.'_verified'] ?? false), 'verified_at' => ! empty($data[$type.'_verified']) ? now() : null]);
        return $profile;
    }

    public function setConsent(CustomerProfile $profile, array $data): CustomerConsent
    {
        $status = $data['status'];
        return $profile->consents()->updateOrCreate(['channel' => $data['channel'], 'purpose' => $data['purpose'] ?? 'marketing'], ['status' => $status, 'source' => $data['source'] ?? 'preference_center', 'consented_at' => $status === 'granted' ? now() : null, 'withdrawn_at' => $status === 'withdrawn' ? now() : null]);
    }

    public function canMessage(CustomerProfile $profile, string $channel, string $purpose = 'marketing'): bool
    {
        return $profile->consents()->where('channel', $channel)->where('purpose', $purpose)->where('status', 'granted')->exists();
    }

    private function normalizeEmail(string $email): string { return Str::lower(trim($email)); }
    private function normalizePhone(string $phone): string { return preg_replace('/[^0-9+]/', '', trim($phone)) ?: ''; }
}
