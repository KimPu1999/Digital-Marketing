<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ComplianceControl;
use App\Models\ComplianceEvidence;
use App\Models\DataInventoryItem;
use App\Models\DisasterRecoveryPlan;
use App\Models\PrivacyRequest;
use App\Models\RecoveryDrill;
use App\Models\SecurityApiCredential;
use App\Models\SecurityRisk;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSecurityGovernanceController extends Controller
{
    public function overview(): mixed
    {
        return response()->json(['data' => [
            'credentials' => ['active' => SecurityApiCredential::whereNull('revoked_at')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(), 'expired' => SecurityApiCredential::whereNull('revoked_at')->whereNotNull('expires_at')->where('expires_at', '<=', now())->count()],
            'privacy_requests' => PrivacyRequest::whereIn('status', ['received', 'in_progress'])->count(),
            'compliance' => ['controls' => ComplianceControl::count(), 'verified' => ComplianceControl::where('status', 'verified')->count(), 'evidence_items' => ComplianceEvidence::count()],
            'open_risks' => SecurityRisk::whereIn('status', ['open', 'mitigating'])->count(),
            'data_inventory_items' => DataInventoryItem::where('status', 'active')->count(),
            'recovery' => ['plans' => DisasterRecoveryPlan::count(), 'next_drill' => RecoveryDrill::where('status', 'planned')->whereNotNull('scheduled_at')->min('scheduled_at')],
        ]]);
    }

    public function credentials(Request $request): mixed
    {
        return response()->json(['data' => SecurityApiCredential::with('user:id,name,email')->latest()->paginate($this->perPage($request))]);
    }

    public function storeCredential(Request $request): mixed
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'scopes' => ['nullable', 'array'], 'scopes.*' => ['string', 'max:80'], 'expires_at' => ['nullable', 'date', 'after:today']]);
        $token = 'nsa_'.Str::random(48);
        $credential = SecurityApiCredential::create($data + ['user_id' => $request->user()->id, 'token_prefix' => substr($token, 0, 12), 'token_hash' => hash('sha256', $token)]);
        app(SecurityAuditService::class)->event($request, 'security.api_credential.created', 'warning', null, ['credential_id' => $credential->id, 'name' => $credential->name]);

        return response()->json(['data' => ['credential' => $credential->load('user:id,name,email'), 'token' => $token, 'message' => 'Copy this token now. It will not be shown again.']], 201);
    }

    public function revokeCredential(Request $request, SecurityApiCredential $credential): mixed
    {
        $credential->update(['revoked_at' => now()]);
        app(SecurityAuditService::class)->event($request, 'security.api_credential.revoked', 'warning', null, ['credential_id' => $credential->id]);
        return response()->json(['data' => $credential->fresh()]);
    }

    public function privacyRequests(Request $request): mixed
    {
        return response()->json(['data' => PrivacyRequest::with('requester:id,name,email')->latest()->paginate($this->perPage($request))]);
    }

    public function storePrivacyRequest(Request $request): mixed
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'type' => ['required', Rule::in(['access', 'export', 'rectification', 'deletion', 'restriction', 'objection'])], 'reason' => ['nullable', 'string'], 'due_at' => ['nullable', 'date']]);
        $requestRecord = PrivacyRequest::create($data + ['requester_id' => $request->user()->id, 'due_at' => $data['due_at'] ?? now()->addDays(30)]);
        app(SecurityAuditService::class)->event($request, 'privacy.request.created', 'info', null, ['privacy_request_id' => $requestRecord->id, 'type' => $requestRecord->type]);
        return response()->json(['data' => $requestRecord->load('requester:id,name,email')], 201);
    }

    public function updatePrivacyRequest(Request $request, PrivacyRequest $privacyRequest): mixed
    {
        $data = $request->validate(['status' => ['required', Rule::in(['received', 'in_progress', 'completed', 'rejected'])], 'reason' => ['nullable', 'string']]);
        $privacyRequest->update($data + ['completed_at' => in_array($data['status'], ['completed', 'rejected'], true) ? now() : null]);
        app(SecurityAuditService::class)->event($request, 'privacy.request.updated', 'info', null, ['privacy_request_id' => $privacyRequest->id, 'status' => $privacyRequest->status]);
        return response()->json(['data' => $privacyRequest->fresh()->load('requester:id,name,email')]);
    }

    public function controls(Request $request): mixed
    {
        return response()->json(['data' => ComplianceControl::withCount('evidence')->latest()->paginate($this->perPage($request))]);
    }

    public function storeControl(Request $request): mixed
    {
        $data = $request->validate(['framework' => ['required', 'string', 'max:80'], 'control_key' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:255'], 'status' => ['sometimes', Rule::in(['not_started', 'in_progress', 'verified', 'exception'])], 'evidence_required' => ['sometimes', 'boolean'], 'notes' => ['nullable', 'string'], 'due_at' => ['nullable', 'date']]);
        return response()->json(['data' => ComplianceControl::create($data + ['owner_id' => $request->user()->id])], 201);
    }

    public function storeEvidence(Request $request, ComplianceControl $control): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'reference_url' => ['nullable', 'url', 'max:1000'], 'checksum' => ['nullable', 'string', 'max:128'], 'status' => ['sometimes', Rule::in(['collected', 'reviewed', 'expired'])]]);
        $evidence = ComplianceEvidence::create($data + ['compliance_control_id' => $control->id, 'uploaded_by' => $request->user()->id, 'collected_at' => now()]);
        if ($control->evidence_required && $control->status !== 'verified') {
            $control->update(['status' => 'in_progress']);
        }
        return response()->json(['data' => $evidence], 201);
    }

    public function risks(Request $request): mixed
    {
        return response()->json(['data' => SecurityRisk::latest()->paginate($this->perPage($request))]);
    }

    public function storeRisk(Request $request): mixed
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'category' => ['required', 'string', 'max:80'], 'likelihood' => ['required', 'integer', 'min:1', 'max:5'], 'impact' => ['required', 'integer', 'min:1', 'max:5'], 'status' => ['sometimes', Rule::in(['open', 'mitigating', 'accepted', 'closed'])], 'mitigation' => ['nullable', 'string'], 'due_at' => ['nullable', 'date']]);
        $data['score'] = $data['likelihood'] * $data['impact'];
        return response()->json(['data' => SecurityRisk::create($data + ['owner_id' => $request->user()->id])], 201);
    }

    public function inventory(Request $request): mixed
    {
        return response()->json(['data' => DataInventoryItem::latest()->paginate($this->perPage($request))]);
    }

    public function storeInventoryItem(Request $request): mixed
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'system' => ['nullable', 'string', 'max:120'], 'data_classification' => ['required', Rule::in(['public', 'internal', 'confidential', 'restricted'])], 'lawful_basis' => ['nullable', 'string', 'max:120'], 'processing_purpose' => ['nullable', 'string'], 'retention_days' => ['nullable', 'integer', 'min:1'], 'status' => ['sometimes', Rule::in(['active', 'review', 'retired'])]]);
        return response()->json(['data' => DataInventoryItem::create($data + ['owner_id' => $request->user()->id])], 201);
    }

    public function recoveryPlans(Request $request): mixed
    {
        return response()->json(['data' => DisasterRecoveryPlan::withCount('drills')->latest()->paginate($this->perPage($request))]);
    }

    public function storeRecoveryPlan(Request $request): mixed
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'scope' => ['nullable', 'string', 'max:255'], 'rto_minutes' => ['nullable', 'integer', 'min:1'], 'rpo_minutes' => ['nullable', 'integer', 'min:1'], 'status' => ['sometimes', Rule::in(['draft', 'approved', 'retired'])], 'runbook' => ['nullable', 'string'], 'next_review_at' => ['nullable', 'date']]);
        return response()->json(['data' => DisasterRecoveryPlan::create($data + ['owner_id' => $request->user()->id])], 201);
    }

    public function storeRecoveryDrill(Request $request, DisasterRecoveryPlan $plan): mixed
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date'], 'status' => ['sometimes', Rule::in(['planned', 'running', 'passed', 'failed'])], 'outcome' => ['nullable', 'string']]);
        return response()->json(['data' => RecoveryDrill::create($data + ['disaster_recovery_plan_id' => $plan->id, 'run_by' => $request->user()->id])], 201);
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 25), 1), 100);
    }
}
