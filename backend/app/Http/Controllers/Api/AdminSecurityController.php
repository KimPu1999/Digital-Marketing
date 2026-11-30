<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MarketingIntegration;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SecurityAlert;
use App\Models\SecurityAssessment;
use App\Models\SecurityBackupRecord;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentActivity;
use App\Models\SecurityLoginHistory;
use App\Models\SecurityMfaMethod;
use App\Models\SecurityMfaRecoveryCode;
use App\Models\SecurityRestoreVerification;
use App\Models\SecuritySession;
use App\Models\SecuritySetting;
use App\Models\SecurityUserInvitation;
use App\Models\SecurityVulnerabilityFinding;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSecurityController extends Controller
{
    public function dashboard(): mixed
    {
        $adminQuery = User::query()->where('status', 'active')->whereHas('roles', fn ($query) => $query->where('slug', '!=', 'customer'));
        $customerQuery = User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'customer'));
        $latestBackup = SecurityBackupRecord::query()->latest('completed_at')->first();
        $latestRestore = SecurityRestoreVerification::query()->latest('verified_at')->first();

        return response()->json(['data' => [
            'metrics' => [
                'users' => User::count(),
                'active_administrators' => (clone $adminQuery)->count(),
                'active_customers' => (clone $customerQuery)->where('status', 'active')->count(),
                'verified_users' => User::whereNotNull('email_verified_at')->count(),
                'unverified_users' => User::whereNull('email_verified_at')->count(),
                'mfa_enabled' => SecurityMfaMethod::whereNotNull('confirmed_at')->distinct('user_id')->count('user_id'),
                'active_sessions' => SecuritySession::whereNull('revoked_at')->count(),
                'failed_logins_24h' => SecurityLoginHistory::where('outcome', 'failure')->where('occurred_at', '>=', now()->subDay())->count(),
                'suspicious_events_24h' => SecurityEvent::whereIn('severity', ['high', 'critical'])->where('occurred_at', '>=', now()->subDay())->count(),
                'blocked_unauthorized_24h' => SecurityLoginHistory::where('outcome', 'denied')->where('occurred_at', '>=', now()->subDay())->count(),
                'open_alerts' => SecurityAlert::where('status', 'open')->count(),
                'open_incidents' => SecurityIncident::whereIn('status', ['open', 'investigating', 'contained'])->count(),
                'open_vulnerabilities' => SecurityVulnerabilityFinding::whereIn('status', ['open', 'in_progress'])->count(),
            ],
            'latest_backup' => $latestBackup?->only(['id', 'provider', 'status', 'completed_at', 'verified_at', 'failure_message']),
            'latest_restore_verification' => $latestRestore?->only(['id', 'status', 'verified_at', 'notes']),
            'integration_credentials' => $this->integrationHealth(),
            'score' => null,
        ]]);
    }

    public function users(Request $request): mixed
    {
        $users = User::with('roles')->latest()->paginate($this->perPage($request));
        $users->getCollection()->transform(fn (User $user) => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'status' => $user->status,
            'email_verified' => $user->hasVerifiedEmail(), 'last_login_at' => $user->last_login_at,
            'roles' => $user->roles->pluck('slug')->values(),
            'mfa_enabled' => SecurityMfaMethod::where('user_id', $user->id)->whereNotNull('confirmed_at')->exists(),
        ]);

        return response()->json(['data' => $users]);
    }

    public function roles(): mixed
    {
        return response()->json(['data' => Role::with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
            'id' => $role->id, 'name' => $role->name, 'slug' => $role->slug, 'permissions' => $role->permissions->pluck('slug')->values(),
        ])]);
    }

    public function permissions(): mixed
    {
        return response()->json(['data' => Permission::orderBy('slug')->get(['id', 'name', 'slug'])]);
    }

    public function permissionMatrix(): mixed
    {
        return response()->json(['data' => Role::with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
            'role' => ['id' => $role->id, 'name' => $role->name, 'slug' => $role->slug],
            'permissions' => $role->permissions->pluck('slug')->values(),
        ])]);
    }

    public function events(Request $request): mixed
    {
        $query = SecurityEvent::with(['actor:id,name,email', 'user:id,name,email'])->latest('occurred_at');
        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity'));
        }
        if ($request->filled('event_type')) {
            $query->where('event_type', 'like', '%'.$request->string('event_type').'%');
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function loginHistory(Request $request): mixed
    {
        $query = SecurityLoginHistory::with('user:id,name,email')->latest('occurred_at');
        if ($request->filled('outcome')) {
            $query->where('outcome', $request->string('outcome'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function alerts(Request $request): mixed
    {
        return response()->json(['data' => SecurityAlert::with(['assignee:id,name,email', 'resolver:id,name,email'])->latest()->paginate($this->perPage($request))]);
    }

    public function resolveAlert(Request $request, SecurityAlert $alert): mixed
    {
        $alert->update(['status' => 'resolved', 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);
        app(SecurityAuditService::class)->event($request, 'security.alert.resolved', 'info', null, ['alert_id' => $alert->id]);

        return response()->json(['data' => $alert->fresh()]);
    }

    public function incidents(Request $request): mixed
    {
        return response()->json(['data' => SecurityIncident::with('owner:id,name,email')->withCount('activities')->latest('detected_at')->paginate($this->perPage($request))]);
    }

    public function storeIncident(Request $request): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])], 'description' => ['nullable', 'string'], 'status' => ['sometimes', Rule::in(['open', 'investigating', 'contained', 'resolved'])]]);
        $incident = SecurityIncident::create($data + ['detected_at' => now(), 'owner_id' => $request->user()->id]);
        SecurityIncidentActivity::create(['security_incident_id' => $incident->id, 'actor_id' => $request->user()->id, 'activity_type' => 'created', 'body' => 'Incident created.']);
        app(SecurityAuditService::class)->event($request, 'security.incident.created', $incident->severity, null, ['incident_id' => $incident->id]);

        return response()->json(['data' => $incident->load('owner:id,name,email')], 201);
    }

    public function updateIncident(Request $request, SecurityIncident $incident): mixed
    {
        $data = $request->validate(['title' => ['sometimes', 'string', 'max:255'], 'severity' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])], 'description' => ['nullable', 'string'], 'status' => ['sometimes', Rule::in(['open', 'investigating', 'contained', 'resolved'])]]);
        if (($data['status'] ?? null) === 'resolved') {
            $data['resolved_at'] = now();
        }
        $incident->update($data);
        SecurityIncidentActivity::create(['security_incident_id' => $incident->id, 'actor_id' => $request->user()->id, 'activity_type' => 'updated', 'body' => 'Incident updated.', 'metadata' => ['changed' => array_keys($data)]]);

        return response()->json(['data' => $incident->fresh()->load('owner:id,name,email')]);
    }

    public function invitations(Request $request): mixed
    {
        return response()->json(['data' => SecurityUserInvitation::with(['inviter:id,name,email', 'role:id,name,slug'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeInvitation(Request $request): mixed
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'unique:users,email'], 'name' => ['nullable', 'string', 'max:255'], 'role_id' => ['required', 'integer', 'exists:roles,id']]);
        $rawToken = Str::random(64);
        $invitation = SecurityUserInvitation::create($data + ['email' => Str::lower(trim($data['email'])), 'invited_by' => $request->user()->id, 'token_hash' => hash('sha256', $rawToken), 'expires_at' => now()->addDays(3)]);
        app(SecurityAuditService::class)->event($request, 'security.invitation.created', 'info', null, ['invitation_id' => $invitation->id, 'email' => $invitation->email, 'role_id' => $invitation->role_id]);

        return response()->json(['data' => $invitation->load('role:id,name,slug'), 'message' => 'Invitation created. Configure transactional mail delivery to send the one-time invitation link.'], 201);
    }

    public function revokeInvitation(Request $request, SecurityUserInvitation $invitation): mixed
    {
        $invitation->update(['revoked_at' => now()]);
        app(SecurityAuditService::class)->event($request, 'security.invitation.revoked', 'info', null, ['invitation_id' => $invitation->id]);

        return response()->json(['data' => $invitation->fresh()]);
    }

    public function sessions(Request $request): mixed
    {
        $query = SecuritySession::with('user:id,name,email')->latest('last_activity');
        if ($request->user()->hasPermission('security.sessions.manage')) {
            return response()->json(['data' => $query->paginate($this->perPage($request))]);
        }

        return response()->json(['data' => $query->where('user_id', $request->user()->id)->paginate($this->perPage($request))]);
    }

    public function revokeSession(Request $request, SecuritySession $session): mixed
    {
        abort_unless($session->user_id === $request->user()->id || $request->user()->hasPermission('security.sessions.manage'), 403);
        $session->update(['revoked_at' => now()]);
        app(SecurityAuditService::class)->event($request, 'security.session.revoked', 'warning', $session->user, ['session_id' => $session->id]);

        return response()->json(['data' => $session->fresh()]);
    }

    public function assessments(Request $request): mixed
    {
        return response()->json(['data' => SecurityAssessment::latest()->paginate($this->perPage($request))]);
    }

    public function storeAssessment(Request $request): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'scope' => ['nullable', 'string', 'max:255'], 'status' => ['sometimes', Rule::in(['planned', 'in_progress', 'complete'])], 'summary' => ['nullable', 'string'], 'score' => ['nullable', 'integer', 'min:0', 'max:100'], 'next_due_at' => ['nullable', 'date']]);

        return response()->json(['data' => SecurityAssessment::create($data + ['assessed_at' => ($data['status'] ?? 'planned') === 'complete' ? now() : null])], 201);
    }

    public function findings(Request $request): mixed
    {
        return response()->json(['data' => SecurityVulnerabilityFinding::latest('detected_at')->paginate($this->perPage($request))]);
    }

    public function storeFinding(Request $request): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])], 'status' => ['sometimes', Rule::in(['open', 'in_progress', 'resolved', 'accepted'])], 'package_or_area' => ['nullable', 'string', 'max:255'], 'remediation' => ['nullable', 'string']]);

        return response()->json(['data' => SecurityVulnerabilityFinding::create($data + ['detected_at' => now()])], 201);
    }

    public function backups(Request $request): mixed
    {
        return response()->json(['data' => SecurityBackupRecord::latest()->paginate($this->perPage($request))]);
    }

    public function restoreVerifications(Request $request): mixed
    {
        return response()->json(['data' => SecurityRestoreVerification::with('backup')->latest()->paginate($this->perPage($request))]);
    }

    public function storeRestoreVerification(Request $request): mixed
    {
        $data = $request->validate(['security_backup_record_id' => ['nullable', 'integer', 'exists:security_backup_records,id'], 'status' => ['required', Rule::in(['planned', 'passed', 'failed'])], 'notes' => ['nullable', 'string']]);
        $verification = SecurityRestoreVerification::create($data + ['verified_by' => $request->user()->id, 'verified_at' => in_array($data['status'], ['passed', 'failed'], true) ? now() : null]);

        return response()->json(['data' => $verification->load('backup')], 201);
    }

    public function settings(Request $request): mixed
    {
        $settings = SecuritySetting::orderBy('key')->get()->map(fn (SecuritySetting $setting) => [
            'id' => $setting->id, 'key' => $setting->key, 'value' => $setting->is_sensitive ? null : $setting->value,
            'is_sensitive' => $setting->is_sensitive, 'updated_at' => $setting->updated_at,
        ]);

        return response()->json(['data' => $settings]);
    }

    public function updateSetting(Request $request, string $key): mixed
    {
        $data = $request->validate(['value' => ['nullable', 'array'], 'is_sensitive' => ['sometimes', 'boolean']]);
        $setting = SecuritySetting::updateOrCreate(['key' => $key], $data + ['updated_by' => $request->user()->id]);
        app(SecurityAuditService::class)->event($request, 'security.setting.updated', 'warning', null, ['key' => $key]);

        return response()->json(['data' => ['key' => $setting->key, 'value' => $setting->is_sensitive ? null : $setting->value, 'is_sensitive' => $setting->is_sensitive]]);
    }

    public function accountSecurity(Request $request): mixed
    {
        $user = $request->user();

        return response()->json(['data' => [
            'password_changed_at' => $user->password_changed_at,
            'email_verified' => $user->hasVerifiedEmail(),
            'mfa' => $this->mfaStatus($user),
            'sessions' => SecuritySession::where('user_id', $user->id)->whereNull('revoked_at')->latest('last_activity')->get(['id', 'ip_address', 'user_agent', 'device_name', 'last_activity', 'created_at']),
            'passkeys' => ['available' => false, 'reason' => 'WebAuthn provider is not configured in this environment.'],
        ]]);
    }

    public function setupMfa(Request $request): mixed
    {
        $user = $request->user();
        $secret = $this->base32Secret();
        $method = SecurityMfaMethod::updateOrCreate(['user_id' => $user->id, 'type' => 'totp'], ['label' => 'Authenticator app', 'secret_encrypted' => $secret, 'confirmed_at' => null]);
        app(SecurityAuditService::class)->event($request, 'security.mfa.setup_started', 'info', $user);

        return response()->json(['data' => ['type' => 'totp', 'label' => $method->label, 'secret' => $secret, 'otpauth_uri' => 'otpauth://totp/'.rawurlencode((string) config('app.name')).':'.rawurlencode($user->email).'?secret='.$secret.'&issuer='.rawurlencode((string) config('app.name'))]]);
    }

    public function confirmMfa(Request $request): mixed
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $method = SecurityMfaMethod::where('user_id', $request->user()->id)->where('type', 'totp')->firstOrFail();
        abort_unless($this->validTotp((string) $method->secret_encrypted, $data['code']), 422, 'The authenticator code is invalid or expired.');
        $method->update(['confirmed_at' => now()]);
        SecurityMfaRecoveryCode::where('user_id', $request->user()->id)->delete();
        $codes = collect(range(1, 10))->map(function (): string {
            $code = strtoupper(Str::random(4).'-'.Str::random(4));
            SecurityMfaRecoveryCode::create(['user_id' => request()->user()->id, 'code_hash' => hash('sha256', $code.'|'.config('app.key'))]);

            return $code;
        })->values();
        app(SecurityAuditService::class)->event($request, 'security.mfa.enabled', 'info', $request->user(), ['recovery_codes' => '[REDACTED]']);

        return response()->json(['data' => ['enabled' => true, 'recovery_codes' => $codes, 'message' => 'Save these recovery codes now. They will not be shown again.']]);
    }

    public function disableMfa(Request $request): mixed
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:web']]);
        unset($data);
        SecurityMfaMethod::where('user_id', $request->user()->id)->delete();
        SecurityMfaRecoveryCode::where('user_id', $request->user()->id)->delete();
        app(SecurityAuditService::class)->event($request, 'security.mfa.disabled', 'warning', $request->user());

        return response()->json(['data' => ['enabled' => false]]);
    }

    private function mfaStatus(User $user): array
    {
        $method = SecurityMfaMethod::where('user_id', $user->id)->where('type', 'totp')->first();

        return ['enabled' => (bool) $method?->confirmed_at, 'type' => $method?->type, 'confirmed_at' => $method?->confirmed_at, 'recovery_codes_remaining' => SecurityMfaRecoveryCode::where('user_id', $user->id)->whereNull('used_at')->count()];
    }

    private function integrationHealth(): array
    {
        $total = MarketingIntegration::count();

        return ['configured' => $total, 'connected' => MarketingIntegration::where('status', 'connected')->count(), 'attention_required' => MarketingIntegration::whereIn('status', ['connection_required', 'error', 'token_expired'])->count()];
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 25), 1), 100);
    }

    private function base32Secret(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(random_bytes(20)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $secret = '';
        foreach (str_split($bits, 5) as $chunk) {
            $secret .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        }

        return $secret;
    }

    private function validTotp(string $secret, string $code): bool
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?: '');
        $bits = '';
        foreach (str_split($secret) as $character) {
            $bits .= str_pad(decbin(strpos($alphabet, $character)), 5, '0', STR_PAD_LEFT);
        }
        $binary = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr(bindec($chunk));
            }
        }
        $counter = intdiv(time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $counterBytes = pack('N*', 0, $counter + $offset);
            $hash = hash_hmac('sha1', $counterBytes, $binary, true);
            $index = ord($hash[19]) & 0x0F;
            $number = ((ord($hash[$index]) & 0x7F) << 24) | ((ord($hash[$index + 1]) & 0xFF) << 16) | ((ord($hash[$index + 2]) & 0xFF) << 8) | (ord($hash[$index + 3]) & 0xFF);
            if (hash_equals(str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }

        return false;
    }
}
