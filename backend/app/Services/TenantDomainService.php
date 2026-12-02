<?php

namespace App\Services;

use App\Models\Client;
use App\Models\DomainLifecycleEvent;
use App\Models\DomainVerificationChallenge;
use App\Models\TenantDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantDomainService
{
    private const RESERVED = ['admin', 'api', 'auth', 'www', 'mail', 'support', 'status', 'assets', 'static', 'cdn', 'localhost'];

    public function normalize(string $hostname): string
    {
        $hostname = trim(strtolower($hostname));
        if (str_contains($hostname, '://') || str_contains($hostname, '/') || str_contains($hostname, '?') || str_contains($hostname, '#') || str_contains($hostname, ':') || filter_var($hostname, FILTER_VALIDATE_IP)) abort(422, 'A hostname without a scheme, path, port, or IP address is required.');
        $hostname = rtrim($hostname, '.');
        if (function_exists('idn_to_ascii')) $hostname = idn_to_ascii($hostname, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $hostname;
        if (strlen($hostname) > 253 || ! preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $hostname)) abort(422, 'Enter a valid public hostname.');
        if (in_array(explode('.', $hostname)[0], self::RESERVED, true)) abort(422, 'This hostname uses a reserved infrastructure name.');
        return $hostname;
    }

    public function createCustomDomain(Client $tenant, string $hostname, ?int $actorId): array
    {
        $normalized = $this->normalize($hostname);
        return DB::transaction(function () use ($tenant, $normalized, $actorId): array {
            if (TenantDomain::where('domain', $normalized)->lockForUpdate()->exists()) abort(422, 'This hostname is already registered.');
            $token = Str::random(48);
            $domain = TenantDomain::create(['client_id' => $tenant->id, 'domain' => $normalized, 'normalized_domain' => $normalized, 'domain_type' => 'custom', 'status' => 'verification_required', 'ownership_status' => 'pending', 'routing_status' => 'pending', 'certificate_status' => 'not_configured', 'configuration_version' => 1, 'verification_token_hash' => hash('sha256', $token)]);
            DomainVerificationChallenge::create(['tenant_domain_id' => $domain->id, 'challenge_hash' => hash('sha256', $token), 'record_name' => '_saas-verification.'.$normalized, 'record_type' => 'TXT', 'expires_at' => now()->addHours(24)]);
            $this->event($domain, 'domain.added', null, $domain->status, $actorId, ['hostname' => $normalized]);
            return ['domain' => $domain->fresh(), 'verification_token' => $token, 'dns' => ['type' => 'TXT', 'name' => '_saas-verification.'.$normalized, 'value' => $token, 'expires_at' => now()->addHours(24)->toIso8601String()], 'routing' => ['status' => 'pending', 'message' => 'Routing target is deployment-configured and has not been fabricated.']];
        });
    }

    public function verifyToken(TenantDomain $domain, string $token, ?int $actorId): TenantDomain
    {
        return DB::transaction(function () use ($domain, $token, $actorId): TenantDomain {
            $challenge = DomainVerificationChallenge::query()->where('tenant_domain_id', $domain->id)->whereNull('verified_at')->latest()->lockForUpdate()->first();
            abort_unless($challenge && $challenge->expires_at->isFuture() && $challenge->attempts < 5, 422, 'The domain verification challenge is expired or unavailable.');
            $challenge->increment('attempts');
            abort_unless(hash_equals($challenge->challenge_hash, hash('sha256', $token)), 422, 'The domain verification token is invalid.');
            $challenge->update(['verified_at' => now()]);
            $domain->update(['status' => 'verified', 'ownership_status' => 'verified', 'verified_at' => now(), 'verification_token_hash' => null, 'configuration_version' => $domain->configuration_version + 1]);
            $this->event($domain, 'domain.ownership_verified', 'verification_required', 'verified', $actorId, ['challenge_id' => $challenge->id]);
            return $domain->fresh();
        });
    }

    public function disconnect(TenantDomain $domain, ?int $actorId, string $reason): TenantDomain
    {
        return DB::transaction(function () use ($domain, $actorId, $reason): TenantDomain {
            $from = $domain->status;
            $domain->update(['status' => 'disconnected', 'routing_status' => 'disabled', 'is_primary' => false, 'disconnected_at' => now(), 'configuration_version' => $domain->configuration_version + 1]);
            $this->event($domain, 'domain.disconnected', $from, 'disconnected', $actorId, ['reason' => $reason]);
            return $domain->fresh();
        });
    }

    public function overview(): array
    {
        $query = TenantDomain::query();
        return ['kpis' => ['registered_domains' => (clone $query)->count(), 'platform_subdomains' => (clone $query)->where('domain_type', 'platform_subdomain')->count(), 'custom_domains' => (clone $query)->where('domain_type', 'custom')->count(), 'ownership_verified' => (clone $query)->where('ownership_status', 'verified')->count(), 'routing_ready' => (clone $query)->where('routing_status', 'ready')->count(), 'active_https' => (clone $query)->where('status', 'active')->where('certificate_status', 'active')->count(), 'pending_verification' => (clone $query)->where('ownership_status', 'pending')->count(), 'failed_verification' => (clone $query)->where('status', 'failed')->count()], 'measurement_source' => 'tenant_domains and domain_lifecycle_events'];
    }

    private function event(TenantDomain $domain, string $type, ?string $from, ?string $to, ?int $actorId, array $evidence = []): void
    {
        DomainLifecycleEvent::create(['tenant_domain_id' => $domain->id, 'actor_id' => $actorId, 'event_type' => $type, 'from_status' => $from, 'to_status' => $to, 'configuration_version' => $domain->configuration_version, 'evidence' => $evidence, 'occurred_at' => now()]);
    }
}
