<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessRegistrationResource;
use App\Services\BusinessRegistrationService;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function __construct(private readonly BusinessRegistrationService $registrations) {}

    public function index(Request $request)
    {
        $registration = $this->registrations->draftFor($request->user());

        return response()->json(['data' => [
            'registration' => $registration ? new BusinessRegistrationResource($registration->load('user', 'package')) : null,
            'tasks' => $this->taskList($request, $registration),
            'provisioning' => ['status' => $registration?->status === 'approved' ? 'pending' : 'not_started', 'message' => $registration?->status === 'approved' ? 'Provisioning has not started yet.' : 'Submit a registration for platform review.'],
        ]]);
    }

    public function tasks(Request $request)
    {
        return response()->json(['data' => $this->taskList($request, $this->registrations->draftFor($request->user()))]);
    }

    public function workspaces(Request $request)
    {
        $registration = $this->registrations->draftFor($request->user());

        return response()->json(['data' => ['status' => $registration?->status === 'approved' ? 'pending' : 'locked', 'items' => [], 'message' => 'Workspace access becomes available after registration approval and provisioning.']]);
    }

    public function provisioningStatus(Request $request)
    {
        $registration = $this->registrations->draftFor($request->user());

        return response()->json(['data' => ['registration_id' => $registration?->id, 'status' => $registration?->status === 'approved' ? 'pending' : 'not_started', 'steps' => []]]);
    }

    public function completeTask(Request $request, string $task)
    {
        abort(422, 'This onboarding task is completed from its authoritative registration workflow.');
    }

    private function taskList(Request $request, $registration): array
    {
        $verified = $request->user()->hasVerifiedEmail();
        $status = $registration?->status;

        return [
            ['key' => 'business_profile', 'label' => 'Business profile', 'required' => true, 'status' => $registration && filled($registration->business_name) ? 'complete' : 'pending'],
            ['key' => 'email_verification', 'label' => 'Email verification', 'required' => true, 'status' => $verified ? 'complete' : 'pending'],
            ['key' => 'subscription_selection', 'label' => 'Subscription selection', 'required' => true, 'status' => $registration?->package_id ? 'complete' : 'pending'],
            ['key' => 'registration_submission', 'label' => 'Registration submission', 'required' => true, 'status' => in_array($status, ['submitted', 'under_review', 'approved'], true) ? 'complete' : 'pending'],
            ['key' => 'platform_review', 'label' => 'Platform review', 'required' => true, 'status' => $status === 'approved' ? 'complete' : ($status === 'submitted' || $status === 'under_review' ? 'in_progress' : 'locked')],
            ['key' => 'workspace_provisioning', 'label' => 'Workspace provisioning', 'required' => true, 'status' => $status === 'approved' ? 'in_progress' : 'locked'],
        ];
    }
}
