<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessRegistrationResource;
use App\Http\Resources\PackageResource;
use App\Models\BusinessRegistration;
use App\Models\Package;
use App\Services\BusinessRegistrationService;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BusinessRegistrationController extends Controller
{
    public function __construct(private readonly BusinessRegistrationService $registrations) {}

    public function plans(Request $request)
    {
        $plans = Package::query()
            ->where('status', 'published')
            ->where('is_visible', true)
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->with(['features', 'financePrices'])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return PackageResource::collection($plans);
    }

    public function store(Request $request)
    {
        $data = $this->businessData($request, true);
        $registration = $this->registrations->saveBusinessProfile($request->user(), $data);
        app(SecurityAuditService::class)->event($request, 'business_registration.started', 'info', $request->user(), ['registration_id' => $registration->id, 'reference' => $registration->reference]);

        return (new BusinessRegistrationResource($registration->load('user', 'package')))->response()->setStatusCode(201);
    }

    public function status(Request $request)
    {
        $registration = $this->registrations->draftFor($request->user());

        return response()->json([
            'data' => $registration ? new BusinessRegistrationResource($registration->load('user', 'package')) : null,
            'account' => ['email_verified' => (bool) $request->user()->hasVerifiedEmail()],
        ]);
    }

    public function update(Request $request, int $id)
    {
        $registration = $this->owned($request, $id);
        abort_unless(in_array($registration->status, ['draft', 'requested_information'], true), 422, 'This registration is no longer editable.');
        $data = $this->businessData($request, false);
        $registration->fill($data);
        $registration->save();
        $this->registrations->recordVersion($registration, $request->user());
        app(SecurityAuditService::class)->event($request, 'business_registration.updated', 'info', $request->user(), ['registration_id' => $registration->id, 'reference' => $registration->reference, 'version' => $registration->version]);

        return new BusinessRegistrationResource($registration->fresh(['user', 'package']));
    }

    public function selectPlan(Request $request, int $id)
    {
        $registration = $this->owned($request, $id);
        abort_unless(in_array($registration->status, ['draft', 'requested_information'], true), 422, 'This registration is no longer editable.');
        $data = $request->validate([
            'package_id' => ['required', 'integer'],
            'currency' => ['nullable', 'string', 'size:3'],
            'billing_frequency' => ['nullable', 'string', 'in:monthly,quarterly,annual,yearly,one_time'],
        ]);
        $package = Package::query()
            ->whereKey($data['package_id'])
            ->where('status', 'published')
            ->where('is_visible', true)
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->firstOrFail();
        $currency = Str::upper($data['currency'] ?? $package->currency ?? 'USD');
        $billingFrequency = $data['billing_frequency'] ?? $package->billing_frequency ?? 'monthly';
        $registration = $this->registrations->selectPlan($registration, $request->user(), $package, $currency, $billingFrequency);
        app(SecurityAuditService::class)->event($request, 'business_registration.plan_selected', 'info', $request->user(), ['registration_id' => $registration->id, 'reference' => $registration->reference, 'package_id' => $package->id, 'currency' => $currency, 'billing_frequency' => $billingFrequency]);

        return new BusinessRegistrationResource($registration->load('user', 'package'));
    }

    public function submit(Request $request, int $id)
    {
        $registration = $this->owned($request, $id);
        $registration = $this->registrations->submit($registration, $request->user());
        app(SecurityAuditService::class)->event($request, 'business_registration.submitted', 'info', $request->user(), ['registration_id' => $registration->id, 'reference' => $registration->reference, 'version' => $registration->version]);

        return new BusinessRegistrationResource($registration->load('user', 'package'));
    }

    private function owned(Request $request, int $id): BusinessRegistration
    {
        return BusinessRegistration::query()->where('user_id', $request->user()->id)->whereKey($id)->firstOrFail();
    }

    private function businessData(Request $request, bool $required): array
    {
        return $request->validate([
            'business_name' => [$required ? 'required' : 'sometimes', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'in:business,agency,sole_proprietor,nonprofit'],
            'industry' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'url', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'address' => ['nullable', 'string', 'max:2000'],
            'business_phone' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
